<?php

namespace App\Http\Controllers\IT;

use App\Http\Controllers\Controller;
use App\Models\Support\BackupRecord;
use App\Services\IT\BackupService;
use App\Services\Shared\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BackupController extends Controller
{
    public function index(): View
    {
        return view('pages.it.backups', ['backups' => BackupRecord::with('initiator')->latest('id')->paginate(20)]);
    }

    /** shortcut: runs inside the request, so a dump longer than five minutes fails; use the scheduled command for a large database. */
    public function store(Request $request, BackupService $backups): RedirectResponse
    {
        set_time_limit(310);
        $record = $backups->run($request->user());

        return redirect()->route('it.backups.index')->with($record->status === 'completed' ? ['success' => 'Backup completed.'] : ['error' => $record->failure_reason]);
    }

    public function download(BackupRecord $backup, AuditLogger $audit): StreamedResponse
    {
        abort_unless($backup->status === 'completed' && Storage::disk('local')->exists($backup->storage_path), 404);
        $audit->record('backup.downloaded', 'system', $backup);

        return Storage::disk('local')->download($backup->storage_path, $backup->file_name);
    }
}
