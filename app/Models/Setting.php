<?php

namespace App\Models;

use Database\Factories\SettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

#[Fillable(['key', 'value'])]
class Setting extends Model
{
    /** @use HasFactory<SettingFactory> */
    use HasFactory;

    public const TwoFactorRequiredRoles = 'two_factor_required_roles';

    /**
     * Drop the cached copy whenever a setting row is written or removed.
     */
    protected static function booted(): void
    {
        static::saved(fn (Setting $setting) => Cache::forget("settings.{$setting->key}"));
        static::deleted(fn (Setting $setting) => Cache::forget("settings.{$setting->key}"));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'value' => 'json',
        ];
    }

    /**
     * Read a setting, cached forever until it is next written.
     */
    public static function getValue(string $key, mixed $default = null): mixed
    {
        $row = Cache::rememberForever("settings.{$key}", function () use ($key): array {
            $setting = static::query()->where('key', $key)->first();

            return ['exists' => $setting !== null, 'value' => $setting?->value];
        });

        return $row['exists'] ? $row['value'] : $default;
    }

    /**
     * Persist a setting; the saved hook drops its cached copy.
     */
    public static function setValue(string $key, mixed $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }
}
