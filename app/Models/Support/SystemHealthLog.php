<?php

namespace App\Models\Support;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['component', 'status', 'metric_value', 'metric_unit', 'details', 'checked_at'])]
class SystemHealthLog extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['details' => 'array', 'checked_at' => 'datetime', 'metric_value' => 'float'];
    }
}
