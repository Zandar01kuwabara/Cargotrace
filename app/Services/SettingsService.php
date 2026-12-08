<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

/** Small key/value store (DB-backed, cached) for admin-configurable parameters. */
class SettingsService
{
    private const CACHE_KEY = 'cargotrace.settings';

    /** @return array<string, string|null> */
    private function all(): array
    {
        return Cache::remember(self::CACHE_KEY, 3600, fn () => Setting::pluck('value', 'key')->all());
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $all = $this->all();

        return array_key_exists($key, $all) && $all[$key] !== null ? $all[$key] : $default;
    }

    public function set(string $key, mixed $value): void
    {
        Setting::updateOrCreate(['key' => $key], ['value' => (string) $value]);
        Cache::forget(self::CACHE_KEY);
    }

    /** @return array{low_max_hours: float, medium_max_hours: float} */
    public function delayThresholds(): array
    {
        return [
            'low_max_hours' => (float) $this->get('delay.low_max_hours', config('cargotrace.delay.low_max_hours')),
            'medium_max_hours' => (float) $this->get('delay.medium_max_hours', config('cargotrace.delay.medium_max_hours')),
        ];
    }
}
