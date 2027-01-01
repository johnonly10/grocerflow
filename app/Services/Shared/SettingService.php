<?php

namespace App\Services\Shared;

use App\Models\Shared\SystemSetting;
use Illuminate\Support\Facades\DB;

class SettingService
{
    public const DEFAULTS = [
        'store_name' => 'GrocerFlow',
        'store_address' => '',
        'store_phone' => '',
        'store_tax_number' => '',
        'tax_rate' => '0',
        'special_discount_rate' => '5',
        'special_discount_weekly_limit' => '125',
        'receipt_footer' => '',
    ];

    public function __construct(private AuditLogger $audit) {}

    /** @return array<string, string> */
    public function all(): array
    {
        return [...self::DEFAULTS, ...SystemSetting::whereIn('key', array_keys(self::DEFAULTS))->pluck('value', 'key')->map(fn ($value) => (string) $value)->all()];
    }

    /** @param array<string, string|null> $values */
    public function save(array $values): void
    {
        DB::transaction(function () use ($values) {
            $old = $this->all();

            foreach ($values as $key => $value) {
                SystemSetting::updateOrCreate(['key' => $key], ['value' => (string) $value]);
            }

            $this->audit->record('settings.updated', 'settings', null, $old, $this->all());
        });
    }
}
