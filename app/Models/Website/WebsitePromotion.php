<?php

namespace App\Models\Website;

use App\Models\Website\Concerns\HasDisplayPeriod;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['title', 'description', 'image_path', 'is_active', 'starts_at', 'ends_at'])]
class WebsitePromotion extends Model
{
    use HasDisplayPeriod;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }
}
