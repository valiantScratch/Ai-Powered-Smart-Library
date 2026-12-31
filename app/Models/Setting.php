<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Key-value application settings editable from the admin panel.
 * Access via Setting::get()/set() rather than querying directly.
 */
class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    public static function get(string $key, ?string $default = null): ?string
    {
        return static::where('key', $key)->value('value') ?? $default;
    }

    public static function set(string $key, ?string $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }
}
