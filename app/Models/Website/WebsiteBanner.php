<?php

namespace App\Models\Website;

use App\Models\Website\Concerns\HasDisplayPeriod;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['title', 'image_path', 'link_url', 'sort_order', 'is_active', 'starts_at', 'ends_at'])]
class WebsiteBanner extends Model
{
    use HasDisplayPeriod;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }
}
