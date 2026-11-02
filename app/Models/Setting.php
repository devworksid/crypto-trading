<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    public static function allValues(): array
    {
        return cache()->remember('settings:all', 3600, fn () => static::pluck('value', 'key')->toArray());
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return cache()->remember("setting:{$key}", 3600, function () use ($key, $default) {
            $setting = static::where('key', $key)->first();

            return $setting?->value ?? $default;
        });
    }

    public static function set(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        cache()->forget("setting:{$key}");
        cache()->forget('settings:all');
    }

    public static function getMany(array $keys): array
    {
        $result = [];
        foreach ($keys as $key) {
            $result[$key] = static::get($key);
        }

        return $result;
    }
}
