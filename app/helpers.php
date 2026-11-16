<?php

use App\Services\Settings;

if (! function_exists('settings')) {
    /** Read a store setting, or get the Settings service when called without a key. */
    function settings(?string $key = null, mixed $default = null): mixed
    {
        $settings = app(Settings::class);

        return $key === null ? $settings : $settings->get($key, $default);
    }
}

if (! function_exists('money')) {
    function money(float|int|string|null $amount): string
    {
        $amount = (float) $amount;

        return ($amount < 0 ? '-' : '').'$'.number_format(abs($amount), 2);
    }
}
