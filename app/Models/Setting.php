<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    public const CACHE_KEY = 'settings.all';

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }

    /**
     * مثال التخزين المؤقت في القالب: الإعدادات العادية تُقرأ مرة
     * وتُحفظ في الكاش ويُلغى عند أي حفظ. الأسرار لا تدخل الكاش
     * أبدًا وتُقرأ من قاعدة البيانات مباشرة كل مرة.
     */
    public static function allCached(): array
    {
        return Cache::rememberForever(
            self::CACHE_KEY,
            fn () => static::query()->get()
                ->reject(fn ($row) => str_contains($row->key, 'secret'))
                ->mapWithKeys(fn ($row) => [$row->key => $row->value])->all(),
        );
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        if (str_contains($key, 'secret')) {
            return static::where('key', $key)->value('value') ?? $default;
        }

        return static::allCached()[$key] ?? $default;
    }

    public static function set(string $key, ?string $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }
}
