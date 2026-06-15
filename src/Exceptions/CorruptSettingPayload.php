<?php

declare(strict_types=1);

namespace Satheez\LaravelSettings\Exceptions;

use Throwable;
use RuntimeException;

final class CorruptSettingPayload extends RuntimeException
{
    public static function malformed(?Throwable $previous = null): self
    {
        return new self('The stored setting payload is malformed or cannot be decrypted.', previous: $previous);
    }
}
