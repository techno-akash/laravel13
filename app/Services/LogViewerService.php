<?php

namespace App\Services;

use Illuminate\Support\Str;

class LogViewerService
{
    public const LEVELS = ['emergency', 'alert', 'critical', 'error', 'warning', 'notice', 'info', 'debug'];

    public const ENTRY_LIMIT = 100;

    private const TAIL_BYTES = 524288;

    /** @return array<string, string> */
    public function files(): array
    {
        $directory = storage_path('logs');
        $files = [];

        foreach (glob($directory.'/laravel-????-??-??.log') ?: [] as $path) {
            if (is_file($path) && ! is_link($path) && preg_match('/\Alaravel-(\d{4}-\d{2}-\d{2})\.log\z/', basename($path), $parts)) {
                $files[$parts[1]] = $path;
            }
        }

        krsort($files);
        $legacy = $directory.'/laravel.log';

        if (is_file($legacy) && ! is_link($legacy)) {
            $files['legacy'] = $legacy;
        }

        return $files;
    }

    /** @return list<array{time: string, level: string, message: string}> */
    public function entries(string $path, string $level, string $search = ''): array
    {
        $content = $this->tail($path);
        preg_match_all(
            '/^\[(?<time>\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\][ \t]+[^\r\n]+?\.(?<level>EMERGENCY|ALERT|CRITICAL|ERROR|WARNING|NOTICE|INFO|DEBUG):[ \t]*(?<message>[^\r\n]*)/m',
            $content,
            $matches,
            PREG_SET_ORDER,
        );

        $entries = [];
        foreach (array_reverse($matches) as $match) {
            $severity = strtolower($match['level']);
            if ($level !== 'all' && $level !== $severity) {
                continue;
            }

            $message = $this->summarize($match['message']);
            if ($search !== '' && mb_stripos($message, $search) === false) {
                continue;
            }

            $entries[] = [
                'time' => $match['time'],
                'level' => $severity,
                'message' => $message,
            ];

            if (count($entries) === self::ENTRY_LIMIT) {
                break;
            }
        }

        return $entries;
    }

    private function tail(string $path): string
    {
        if (is_link($path) || ! is_file($path)) {
            return '';
        }

        $handle = @fopen($path, 'rb');
        if ($handle === false) {
            return '';
        }

        try {
            $size = fstat($handle)['size'] ?? 0;
            $offset = max(0, $size - self::TAIL_BYTES);
            $content = stream_get_contents($handle, self::TAIL_BYTES, $offset) ?: '';

            return $offset > 0 ? Str::after($content, "\n") : $content;
        } finally {
            fclose($handle);
        }
    }

    private function summarize(string $message): string
    {
        $message = preg_split('/[ \t]+(?=\{"|\(Connection:|\[stacktrace\])/', $message, 2)[0] ?? '';
        $message = preg_replace([
            '~\b(?:Bearer|Basic)\s+[A-Za-z0-9+/_.=-]+~i',
            '~\b(?:password|passwd|secret|[\w-]*token|api[_-]?key|authorization|cookie)["\x27]?[ \t]*[:=][ \t]*(?:"[^"]*"|\x27[^\x27]*\x27|[^\s,;&}]+)~i',
            '~(https?://)[^/@\s]+@~i',
        ], ['[redacted authorization]', '[redacted credential]', '$1[redacted]@'], $message) ?? '';

        return Str::limit(trim($message), 600);
    }
}
