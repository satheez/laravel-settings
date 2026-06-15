<?php

declare(strict_types=1);

use Satheez\LaravelSettings\Contracts\Settings;

if (! function_exists('settings')) {
    /**
     * @param  string|array<string, mixed>  $parameter
     *
     * @deprecated Inject {@see Settings} or use the Settings facade.
     */
    function settings(string|array $parameter): mixed
    {
        $settings = app(Settings::class);

        if (is_string($parameter)) {
            return $settings->get($parameter);
        }

        $settings->setMany($parameter);

        return true;
    }
}

if (! function_exists('settings_get')) {
    /**
     * @deprecated Inject {@see Settings} or use the Settings facade.
     */
    function settings_get(string $key, mixed $default = null): mixed
    {
        return app(Settings::class)->get($key, $default);
    }
}

if (! function_exists('settings_set')) {
    /**
     * @deprecated Inject {@see Settings} or use the Settings facade.
     */
    function settings_set(string $key, mixed $value): void
    {
        app(Settings::class)->set($key, $value);
    }
}
