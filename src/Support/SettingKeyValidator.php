<?php

declare(strict_types=1);

namespace Satheez\LaravelSettings\Support;

use Satheez\LaravelSettings\Exceptions\InvalidSettingKey;

final class SettingKeyValidator
{
    private const MAXIMUM_LENGTH = 255;

    public function validate(string $key): void
    {
        if ($key === '') {
            throw InvalidSettingKey::empty();
        }

        if (mb_strlen($key) > self::MAXIMUM_LENGTH) {
            throw InvalidSettingKey::tooLong(self::MAXIMUM_LENGTH);
        }
    }
}
