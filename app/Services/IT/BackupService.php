<?php

namespace App\Services\IT;

use App\Models\Support\BackupRecord;
use App\Models\User;
use App\Services\Shared\AuditLogger;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/** Dumps the MySQL database to private storage. */
class BackupService
{
    private const KEEP = 14;

    public function __construct(private AuditLogger $audit) {}

    public function run(?User $user = null): BackupRecord
    {
        $name = 'grocerflow-'.now()->format('Ymd-His').'.sql';
        $record = BackupRecord::create(['initiated_by' => $user?->id, 'disk' => 'local', 'file_name' => $name, 'storage_path' => "backups/{$name}", 'status' => 'running', 'started_at' => now()]);

        try {
            $this->dump(Storage::disk('local')->path($record->storage_path));
            $record->update([
                'status' => 'completed',
                'file_size' => Storage::disk('local')->size($record->storage_path),
                'checksum' => hash_file('sha256', Storage::disk('local')->path($record->storage_path)),
                'completed_at' => now(),
            ]);
            $this->deleteOldFiles();
        } catch (Throwable $exception) {
            report($exception);
            Storage::disk('local')->delete($record->storage_path);
            $record->update(['status' => 'failed', 'completed_at' => now(), 'failure_reason' => 'The backup program failed. See the application log.']);
        }

        $this->audit->record("backup.{$record->status}", 'system', $record);

        return $record;
    }

    private function dump(string $path): void
    {
        $connection = config('database.connections.'.config('database.default'));

        if ($connection['driver'] !== 'mysql') {
            throw new RuntimeException('Backups need a MySQL database.');
        }

        Storage::disk('local')->makeDirectory('backups');
        // The password goes through the environment, so it never shows in the process list.
        Process::timeout(300)->env(['MYSQL_PWD' => $connection['password']])->run([
            config('services.mysqldump.path'), '--host='.$connection['host'], '--port='.$connection['port'], '--user='.$connection['username'],
            '--single-transaction', '--routines', '--no-tablespaces', '--result-file='.$path, $connection['database'],
        ])->throw();
    }

    private function deleteOldFiles(): void
    {
        foreach (BackupRecord::where('status', 'completed')->latest('id')->skip(self::KEEP)->take(100)->get() as $old) {
            Storage::disk('local')->delete($old->storage_path);
            $old->update(['status' => 'deleted']);
        }
    }
}
