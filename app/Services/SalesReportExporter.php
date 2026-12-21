<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use RuntimeException;
use ZipArchive;

class SalesReportExporter
{
    private const STYLE_TITLE = 1;

    private const STYLE_COMPANY = 2;

    private const STYLE_MUTED = 3;

    private const STYLE_SECTION = 4;

    private const STYLE_TABLE_HEADER = 5;

    private const STYLE_TABLE_TEXT = 6;

    private const STYLE_TABLE_DATE = 7;

    private const STYLE_TABLE_INT = 8;

    private const STYLE_TABLE_CURRENCY = 9;

    private const STYLE_TOTAL_LABEL = 13;

    private const STYLE_TOTAL_INT = 14;

    private const STYLE_TOTAL_CURRENCY = 15;

    /** @var array<int, string> */
    private array $rows = [];

    /** @var array<int, string> */
    private array $merges = [];

    private int $row = 1;

    /**
     * @param  array{orders: int, items: int, subtotal: float, discount: float, shipping: float, tax: float, total: float, paid_revenue: float, average_order: float, cancelled: int}  $summary
     * @param  Collection<int, object>  $daily
     * @param  Collection<int, object>  $topProducts
     */
    public function xlsx(string $company, Carbon $from, Carbon $to, array $summary, Collection $daily, Collection $topProducts): string
    {
        $this->rows = [];
        $this->merges = [];
        $this->row = 1;

        $this->addMergedTextRow('A', 'G', $company, self::STYLE_COMPANY, 22);
        $this->addMergedTextRow('A', 'G', 'Sales Report', self::STYLE_TITLE, 26);
        $this->addMergedTextRow(
            'A',
            'G',
            $from->format('m/d/Y').' - '.$to->format('m/d/Y'),
            self::STYLE_COMPANY,
            20,
        );
        $this->addBlankRow();
        $this->addSectionRow('Summary');

        $summaryRows = [
            ['Orders', $summary['orders'], 'int', false],
            ['Items Sold', $summary['items'], 'int', false],
            ['Subtotal', $summary['subtotal'], 'currency', false],
            ['Discounts', $summary['discount'], 'currency', false],
            ['Shipping', $summary['shipping'], 'currency', false],
            ['Tax', $summary['tax'], 'currency', false],
            ['Net Sales', $summary['total'], 'currency', true],
            ['Paid Revenue', $summary['paid_revenue'], 'currency', true],
            ['Average Order Value', $summary['average_order'], 'currency', false],
            ['Cancelled Orders', $summary['cancelled'], 'int', false],
        ];

        foreach ($summaryRows as [$label, $value, $type, $bold]) {
            $valueStyle = match (true) {
                $type === 'currency' && $bold => self::STYLE_TOTAL_CURRENCY,
                $type === 'currency' => 12,
                $bold => self::STYLE_TOTAL_INT,
                default => 11,
            };
            $valueCell = $type === 'currency'
                ? $this->numberCell('B'.$this->row, (float) $value, $valueStyle)
                : $this->numberCell('B'.$this->row, (int) $value, $valueStyle);

            $this->addRow([$this->textCell('A'.$this->row, $label, 10), $valueCell]);
        }

        $this->addBlankRow();
        $this->addSectionRow('Daily Breakdown');

        if ($daily->isEmpty()) {
            $this->addMergedTextRow('A', 'G', 'No orders found in this date range.', self::STYLE_MUTED, 18);
        } else {
            $headers = ['Date', 'Orders', 'Subtotal', 'Discount', 'Shipping', 'Tax', 'Total'];
            $this->addRow(array_map(
                fn (string $heading, int $index): string => $this->textCell($this->columnLetter($index + 1).$this->row, $heading, self::STYLE_TABLE_HEADER),
                $headers,
                array_keys($headers),
            ));

            foreach ($daily as $row) {
                $this->addRow([
                    $this->dateCell('A'.$this->row, Carbon::parse($row->day), self::STYLE_TABLE_DATE),
                    $this->numberCell('B'.$this->row, (int) $row->orders_count, self::STYLE_TABLE_INT),
                    $this->numberCell('C'.$this->row, (float) $row->subtotal, self::STYLE_TABLE_CURRENCY),
                    $this->numberCell('D'.$this->row, (float) $row->discount, self::STYLE_TABLE_CURRENCY),
                    $this->numberCell('E'.$this->row, (float) $row->shipping, self::STYLE_TABLE_CURRENCY),
                    $this->numberCell('F'.$this->row, (float) $row->tax, self::STYLE_TABLE_CURRENCY),
                    $this->numberCell('G'.$this->row, (float) $row->total, self::STYLE_TABLE_CURRENCY),
                ]);
            }

            $this->addRow([
                $this->textCell('A'.$this->row, 'Daily Total', self::STYLE_TOTAL_LABEL),
                $this->numberCell('B'.$this->row, (int) $daily->sum('orders_count'), self::STYLE_TOTAL_INT),
                $this->numberCell('C'.$this->row, (float) $daily->sum('subtotal'), self::STYLE_TOTAL_CURRENCY),
                $this->numberCell('D'.$this->row, (float) $daily->sum('discount'), self::STYLE_TOTAL_CURRENCY),
                $this->numberCell('E'.$this->row, (float) $daily->sum('shipping'), self::STYLE_TOTAL_CURRENCY),
                $this->numberCell('F'.$this->row, (float) $daily->sum('tax'), self::STYLE_TOTAL_CURRENCY),
                $this->numberCell('G'.$this->row, (float) $daily->sum('total'), self::STYLE_TOTAL_CURRENCY),
            ]);
        }

        $this->addBlankRow();
        $this->addSectionRow('Top Products');

        if ($topProducts->isEmpty()) {
            $this->addMergedTextRow('A', 'G', 'No products sold in this date range.', self::STYLE_MUTED, 18);
        } else {
            $this->addTopProductRow('Product', 'Units Sold', 'Revenue', true);

            foreach ($topProducts as $product) {
                $this->addTopProductRow(
                    (string) $product->product_name,
                    (int) $product->units_sold,
                    (float) $product->revenue,
                    false,
                );
            }
        }

        return $this->buildXlsx($company, $from, $to);
    }

    private function addSectionRow(string $label): void
    {
        $this->merges[] = 'A'.$this->row.':G'.$this->row;
        $this->addRow([$this->textCell('A'.$this->row, $label, self::STYLE_SECTION)], 20);
    }

    private function addBlankRow(): void
    {
        $this->rows[$this->row] = '<row r="'.$this->row.'"/>';
        $this->row++;
    }

    /**
     * @param  array<int, string>  $cells
     */
    private function addRow(array $cells, ?float $height = null): void
    {
        $attributes = ' r="'.$this->row.'"'.($height !== null ? ' ht="'.$height.'" customHeight="1"' : '');
        $this->rows[$this->row] = '<row'.$attributes.'>'.implode('', $cells).'</row>';
        $this->row++;
    }

    private function addMergedTextRow(string $firstColumn, string $lastColumn, string $value, int $style, ?float $height = null): void
    {
        $this->merges[] = $firstColumn.$this->row.':'.$lastColumn.$this->row;
        $this->addRow([$this->textCell($firstColumn.$this->row, $value, $style)], $height);
    }

    private function addTopProductRow(string $product, int|string $units, float|string $revenue, bool $isHeader): void
    {
        $this->merges[] = 'A'.$this->row.':C'.$this->row;

        if ($isHeader) {
            $this->addRow([
                $this->textCell('A'.$this->row, $product, self::STYLE_TABLE_HEADER),
                $this->textCell('D'.$this->row, (string) $units, self::STYLE_TABLE_HEADER),
                $this->textCell('E'.$this->row, (string) $revenue, self::STYLE_TABLE_HEADER),
            ], 20);

            return;
        }

        $this->addRow([
            $this->textCell('A'.$this->row, $product, self::STYLE_TABLE_TEXT),
            $this->numberCell('D'.$this->row, (int) $units, self::STYLE_TABLE_INT),
            $this->numberCell('E'.$this->row, (float) $revenue, self::STYLE_TABLE_CURRENCY),
        ]);
    }

    private function textCell(string $reference, string $value, int $style): string
    {
        $escaped = htmlspecialchars($value, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return '<c r="'.$reference.'" s="'.$style.'" t="inlineStr"><is><t xml:space="preserve">'.$escaped.'</t></is></c>';
    }

    private function numberCell(string $reference, int|float $value, int $style): string
    {
        $formatted = is_int($value)
            ? (string) $value
            : rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');

        if ($formatted === '' || $formatted === '-0') {
            $formatted = '0';
        }

        return '<c r="'.$reference.'" s="'.$style.'"><v>'.$formatted.'</v></c>';
    }

    private function dateCell(string $reference, Carbon $date, int $style): string
    {
        $serial = (int) abs(Carbon::parse($date->toDateString())->diffInDays(Carbon::create(1899, 12, 30)));

        return '<c r="'.$reference.'" s="'.$style.'"><v>'.$serial.'</v></c>';
    }

    private function columnLetter(int $column): string
    {
        return $column <= 26
            ? chr(64 + $column)
            : chr(64 + intdiv($column - 1, 26)).chr(65 + (($column - 1) % 26));
    }

    private function buildXlsx(string $company, Carbon $from, Carbon $to): string
    {
        $worksheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>'
            .'<sheetViews><sheetView showGridLines="0" tabSelected="1" workbookViewId="0"/></sheetViews>'
            .'<sheetFormatPr defaultRowHeight="18"/>'
            .'<cols>'
            .'<col min="1" max="1" width="24" customWidth="1"/>'
            .'<col min="2" max="2" width="16" customWidth="1"/>'
            .'<col min="3" max="3" width="17" customWidth="1"/>'
            .'<col min="4" max="4" width="17" customWidth="1"/>'
            .'<col min="5" max="5" width="16" customWidth="1"/>'
            .'<col min="6" max="6" width="14" customWidth="1"/>'
            .'<col min="7" max="7" width="17" customWidth="1"/>'
            .'</cols>'
            .'<sheetData>'.implode('', $this->rows).'</sheetData>'
            .($this->merges === [] ? '' : '<mergeCells count="'.count($this->merges).'">'.implode('', array_map(fn (string $merge): string => '<mergeCell ref="'.$merge.'"/>', $this->merges)).'</mergeCells>')
            .'<pageMargins left="0.4" right="0.4" top="0.5" bottom="0.5" header="0.25" footer="0.25"/>'
            .'<pageSetup paperSize="9" orientation="landscape" fitToWidth="1" fitToHeight="0"/>'
            .'</worksheet>';

        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'<Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/>'
            .'<Override PartName="/docProps/app.xml" ContentType="application/vnd.openxmlformats-officedocument.extended-properties+xml"/>'
            .'</Types>';

        $rootRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/>'
            .'<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/extended-properties" Target="docProps/app.xml"/>'
            .'</Relationships>';

        $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="Sales Report" sheetId="1" r:id="rId1"/></sheets>'
            .'</workbook>';

        $workbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>';

        $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="2"><numFmt numFmtId="164" formatCode="&quot;$&quot;#,##0.00"/><numFmt numFmtId="165" formatCode="mm/dd/yyyy"/></numFmts>'
            .'<fonts count="6">'
            .'<font><sz val="11"/><color rgb="FF111827"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="16"/><color rgb="FF111827"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="12"/><color rgb="FF111827"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><color rgb="FF111827"/><name val="Calibri"/></font>'
            .'<font><sz val="10"/><color rgb="FF6B7280"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="4">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF111827"/><bgColor indexed="64"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFF3F4F6"/><bgColor indexed="64"/></patternFill></fill>'
            .'</fills>'
            .'<borders count="2">'
            .'<border><left/><right/><top/><bottom/><diagonal/></border>'
            .'<border><left style="thin"><color rgb="FFD1D5DB"/></left><right style="thin"><color rgb="FFD1D5DB"/></right><top style="thin"><color rgb="FFD1D5DB"/></top><bottom style="thin"><color rgb="FFD1D5DB"/></bottom><diagonal/></border>'
            .'</borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="16">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="5" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="4" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="3" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            .'<xf numFmtId="165" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            .'<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="4" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            .'<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="4" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="4" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            .'<xf numFmtId="164" fontId="4" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            .'</cellXfs>'
            .'</styleSheet>';

        $created = now()->utc()->format('Y-m-d\TH:i:s\Z');
        $core = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:dcterms="http://purl.org/dc/terms/" xmlns:dcmitype="http://purl.org/dc/dcmitype/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">'
            .'<dc:title>Sales Report</dc:title>'
            .'<dc:creator>'.htmlspecialchars($company, ENT_XML1 | ENT_QUOTES, 'UTF-8').'</dc:creator>'
            .'<dc:subject>Sales Report '.$from->format('Y-m-d').' to '.$to->format('Y-m-d').'</dc:subject>'
            .'<dcterms:created xsi:type="dcterms:W3CDTF">'.$created.'</dcterms:created>'
            .'<dcterms:modified xsi:type="dcterms:W3CDTF">'.$created.'</dcterms:modified>'
            .'</cp:coreProperties>';

        $app = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/extended-properties" xmlns:vt="http://schemas.openxmlformats.org/officeDocument/2006/docPropsVTypes">'
            .'<Application>'.$company.' Sales Report</Application>'
            .'</Properties>';

        $tempFile = tempnam(sys_get_temp_dir(), 'sales-report-xlsx-');

        if ($tempFile === false) {
            throw new RuntimeException('Unable to create a temporary spreadsheet file.');
        }

        $zip = new ZipArchive;

        if ($zip->open($tempFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($tempFile);

            throw new RuntimeException('Unable to create the spreadsheet archive.');
        }

        $zip->addFromString('[Content_Types].xml', $contentTypes);
        $zip->addFromString('_rels/.rels', $rootRels);
        $zip->addFromString('docProps/core.xml', $core);
        $zip->addFromString('docProps/app.xml', $app);
        $zip->addFromString('xl/workbook.xml', $workbook);
        $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRels);
        $zip->addFromString('xl/styles.xml', $styles);
        $zip->addFromString('xl/worksheets/sheet1.xml', $worksheet);
        $zip->close();

        $contents = file_get_contents($tempFile);
        @unlink($tempFile);

        if ($contents === false) {
            throw new RuntimeException('Unable to read the generated spreadsheet.');
        }

        return $contents;
    }
}
