<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\LogViewerService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class LogController extends Controller
{
    public function __invoke(Request $request, LogViewerService $logs): Response
    {
        $files = $logs->files();
        $date = $request->query('date', array_key_first($files));
        $level = $request->query('level', 'all');

        abort_unless($date === null || (is_string($date) && isset($files[$date])), 404);
        abort_unless(in_array($level, ['all', ...LogViewerService::LEVELS], true), 404);

        return response()->view('admin.settings.logs', [
            'dates' => array_keys($files),
            'date' => $date,
            'levels' => LogViewerService::LEVELS,
            'level' => $level,
            'entries' => $date === null ? [] : $logs->entries($files[$date], $level),
            'entryLimit' => LogViewerService::ENTRY_LIMIT,
        ])->header('Cache-Control', 'private, no-store');
    }
}
