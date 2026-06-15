<?php

declare(strict_types=1);

namespace Satheez\LaravelSettings\Facades;

use Illuminate\Support\Facades\Facade;
use Satheez\LaravelSettings\Contracts\Settings as SettingsContract;

/**
 * @method static mixed get(string $key, mixed $default = null)
 * @method static void set(string $key, mixed $value)
 * @method static void setMany(array<string, mixed> $values)
 * @method static bool has(string $key)
 * @method static bool forget(string $key)
 * @method static array<string, mixed> all()
 */
class Settings extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return SettingsContract::class;
    }
}
