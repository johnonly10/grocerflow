<?php

namespace App\Models\Website;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['section_key', 'title', 'content', 'is_published'])]
class WebsiteSection extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }

    public static function published(string $key): ?self
    {
        return self::where('section_key', $key)->where('is_published', true)->first();
    }
}
