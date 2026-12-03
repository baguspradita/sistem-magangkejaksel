<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'key',
    'label',
    'value',
    'asset_path',
    'group',
])]
class SiteSetting extends Model
{
    use HasFactory;

    public static function get(string $key, ?string $default = null): ?string
    {
        $setting = static::where('key', $key)->first();

        return $setting ? ($setting->value ?? $setting->asset_path) : $default;
    }
}
