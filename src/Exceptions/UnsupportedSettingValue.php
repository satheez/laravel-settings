<?php

declare(strict_types=1);

namespace Satheez\LaravelSettings\Exceptions;

use InvalidArgumentException;

final class UnsupportedSettingValue extends InvalidArgumentException
{
    public static function forType(string $type): self
    {
        return new self("Settings only support JSON-safe values; received {$type}.");
    }
}
