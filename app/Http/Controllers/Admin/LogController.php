<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\LogViewerService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;

class LogController extends Controller
{
    public function __invoke(Request $request, LogViewerService $logs): Response
    {
        $files = $logs->files();
        $date = $request->query('date', array_key_first($files));
        $level = $request->query('level', 'all');

        abort_unless($date === null || (is_string($date) && isset($files[$date])), 404);
        abort_unless(in_array($level, ['all', ...LogViewerService::LEVELS], true), 404);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'sort' => ['nullable', Rule::in(['oldest'])],
        ]);
        $entries = $date === null ? [] : $logs->entries($files[$date], $level, $filters['q'] ?? '');
        if (($filters['sort'] ?? null) === 'oldest') {
            $entries = array_reverse($entries);
        }

        $perPage = 15;
        $page = min(LengthAwarePaginator::resolveCurrentPage(), max(1, (int) ceil(count($entries) / $perPage)));
        $paginatedEntries = new LengthAwarePaginator(
            array_slice($entries, ($page - 1) * $perPage, $perPage),
            count($entries),
            $perPage,
            $page,
            ['path' => $request->url()],
        );
        $paginatedEntries->appends(['date' => $date, 'level' => $level, ...$filters]);
        if ($level !== 'all' || $request->filled('date')) {
            $filters += ['date' => $date, 'level' => $level];
        }

        return response()->view('admin.settings.logs', [
            'dates' => array_keys($files),
            'date' => $date,
            'levels' => LogViewerService::LEVELS,
            'level' => $level,
            'entries' => $paginatedEntries,
            'filters' => $filters,
            'entryLimit' => LogViewerService::ENTRY_LIMIT,
        ])->header('Cache-Control', 'private, no-store');
    }
}
