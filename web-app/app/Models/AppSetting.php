<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppSetting extends Model
{
    protected $fillable = ['key', 'value'];

    public static function getBool(string $key, bool $default = false): bool
    {
        $row = static::where('key', $key)->first();
        if (! $row) {
            return $default;
        }
        return filter_var($row->value, FILTER_VALIDATE_BOOLEAN);
    }

    public static function setVal(string $key, string $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }
}
