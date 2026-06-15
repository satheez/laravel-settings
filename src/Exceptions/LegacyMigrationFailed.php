<?php

declare(strict_types=1);

namespace Satheez\LaravelSettings\Exceptions;

use Throwable;
use RuntimeException;

final class LegacyMigrationFailed extends RuntimeException
{
    public static function forKey(string $key, Throwable $previous): self
    {
        return new self(
            "Failed to migrate setting [{$key}]: {$previous->getMessage()}",
            previous: $previous,
        );
    }
}
