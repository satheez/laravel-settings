<?php

declare(strict_types=1);

namespace Satheez\LaravelSettings\Exceptions;

use RuntimeException;

final class UnsupportedPayloadVersion extends RuntimeException
{
    public static function forVersion(mixed $version): self
    {
        return new self(sprintf(
            'Unsupported settings payload version: %s.',
            is_scalar($version) ? (string) $version : get_debug_type($version),
        ));
    }
}
