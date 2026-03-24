<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class AppSetting extends Model
{
    /** @var list<string> */
    protected $fillable = ['key', 'value'];

    public static function getValue(string $key, ?string $default = null): ?string
    {
        /** @var string|null */
        $value = self::query()->where('key', $key)->value('value');

        return $value ?? $default;
    }

    public static function setValue(string $key, string $value): void
    {
        self::query()->updateOrInsert(['key' => $key], ['value' => $value]);
    }
}
