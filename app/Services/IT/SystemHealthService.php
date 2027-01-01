<?php

namespace App\Services\IT;

use App\Models\Support\SystemHealthLog;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use Throwable;

class SystemHealthService
{
    /** @return array<string, array{label: string, status: string, detail: string}> */
    public function checks(): array
    {
        return [
            'database' => $this->check('Database', function () {
                $start = microtime(true);
                DB::select('SELECT 1');

                return 'Responded in '.round((microtime(true) - $start) * 1000, 1).' ms';
            }),
            'cache' => $this->check('Cache', function () {
                $key = 'health-check-'.Str::random(8);
                Cache::put($key, 'ok', 10);

                return Cache::pull($key) === 'ok' ? 'Read and write succeeded' : throw new \RuntimeException('Value was not stored');
            }),
            'storage' => $this->check('Storage', fn () => is_writable(storage_path())
                ? Number::fileSize(disk_free_space(storage_path())).' free'
                : throw new \RuntimeException('Storage is not writable')),
            'queue' => $this->check('Queue', function () {
                $failed = DB::table('failed_jobs')->count();

                return $failed === 0 ? DB::table('jobs')->count().' waiting, none failed' : throw new \RuntimeException("{$failed} failed jobs");
            }),
        ];
    }

    /** Save the current results, and drop results older than 30 days. */
    public function record(): void
    {
        foreach ($this->checks() as $component => $check) {
            SystemHealthLog::create(['component' => $component, 'status' => $check['status'], 'details' => ['message' => $check['detail']], 'checked_at' => now()]);
        }

        SystemHealthLog::where('checked_at', '<', now()->subDays(30))->delete();
    }

    /** @return array<string, string> */
    public function environment(): array
    {
        return [
            'Application' => config('app.name').' ('.app()->environment().')',
            'Laravel' => app()->version(),
            'PHP' => PHP_VERSION,
            'Timezone' => config('app.timezone'),
            'Debug mode' => config('app.debug') ? 'On' : 'Off',
        ];
    }

    /** @return array{label: string, status: string, detail: string} */
    private function check(string $label, callable $probe): array
    {
        try {
            return ['label' => $label, 'status' => 'healthy', 'detail' => $probe()];
        } catch (Throwable $exception) {
            // Driver messages can contain hosts and user names, so only our own messages reach the page.
            $isOwnMessage = $exception::class === \RuntimeException::class;
            if (! $isOwnMessage) {
                report($exception);
            }

            return ['label' => $label, 'status' => 'failing', 'detail' => $isOwnMessage ? $exception->getMessage() : 'Check failed. See the application log.'];
        }
    }
}
