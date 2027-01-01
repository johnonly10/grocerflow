<?php

use App\Enums\Role;
use App\Models\Support\BackupRecord;
use App\Models\Support\MaintenanceRecord;
use App\Models\Support\SystemHealthLog;
use App\Services\IT\BackupService;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => $this->it = userWithRole(Role::It));

it('schedules and completes maintenance', function () {
    $this->actingAs($this->it)->post(route('it.maintenance.store'), ['maintenance_type' => 'Update', 'description' => 'Patch the till', 'scheduled_at' => now()->addDay()->format('Y-m-d\TH:i')])->assertSessionHasNoErrors();
    $record = MaintenanceRecord::sole();
    $this->patch(route('it.maintenance.complete', $record), ['result_notes' => 'Done'])->assertSessionHasNoErrors();

    expect($record->fresh()->status)->toBe('completed');
});

it('backs up without putting the password on the command line', function () {
    Storage::fake('local');
    Process::fake(function ($process) {
        $path = str_replace('--result-file=', '', collect($process->command)->first(fn ($part) => str_starts_with($part, '--result-file=')));
        file_put_contents($path, '-- dump');

        return Process::result();
    });
    $key = 'database.connections.'.config('database.default');
    $original = config($key);
    config([$key => [...config('database.connections.mysql'), 'password' => 'top-secret']]);
    $record = app(BackupService::class)->run($this->it);
    config([$key => $original]);

    expect($record->status)->toBe('completed')->and($record->checksum)->toBe(hash('sha256', '-- dump'));
    Process::assertRan(fn ($process) => ! str_contains(implode(' ', $process->command), 'top-secret') && $process->environment['MYSQL_PWD'] === 'top-secret');

    $this->actingAs($this->it)->get(route('it.backups.download', $record))->assertRedirect(route('password.confirm'));
    $this->withSession(['auth.password_confirmed_at' => time()])->get(route('it.backups.download', $record))->assertOk()->assertDownload($record->file_name);
    $this->actingAs(userWithRole(Role::Admin))->get(route('it.backups.download', $record))->assertForbidden();
});

it('records a failed backup', function () {
    $record = app(BackupService::class)->run();

    expect($record->status)->toBe('failed')->and(BackupRecord::sole()->failure_reason)->not->toBeNull();
})->skip(fn () => config('database.default') !== 'sqlite', 'SQLite has no dump program to fail.');

it('shows failed sign-ins without the password', function () {
    $this->post(route('login'), ['email' => 'thief@example.com', 'password' => 'guess-123']);
    $this->assertDatabaseHas('audit_logs', ['action' => 'auth.failed']);

    $this->actingAs($this->it)->get(route('it.security.index'))->assertOk()->assertSee('thief@example.com')->assertDontSee('guess-123');
});

it('saves health results and drops old ones', function () {
    SystemHealthLog::create(['component' => 'old', 'status' => 'failing', 'checked_at' => now()->subDays(31)]);
    $this->artisan('grocerflow:health')->assertSuccessful();

    expect(SystemHealthLog::where('component', 'old')->exists())->toBeFalse()->and(SystemHealthLog::count())->toBeGreaterThan(0);
});
