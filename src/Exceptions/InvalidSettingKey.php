<?php

declare(strict_types=1);

namespace Satheez\LaravelSettings\Exceptions;

use InvalidArgumentException;

final class InvalidSettingKey extends InvalidArgumentException
{
    public static function notString(): self
    {
        return new self('Setting keys must be strings.');
    }

    public static function empty(): self
    {
        return new self('Setting keys must not be empty.');
    }

    public static function tooLong(int $maximumLength): self
    {
        return new self("Setting keys must not exceed {$maximumLength} characters.");
    }
}
