<?php

declare(strict_types=1);

namespace Satheez\LaravelSettings\Support;

use JsonException;
use Satheez\LaravelSettings\Exceptions\UnsupportedSettingValue;

final class JsonValueValidator
{
    /**
     * @throws UnsupportedSettingValue
     */
    public function validate(mixed $value): void
    {
        if (is_null($value) || is_bool($value) || is_int($value)) {
            return;
        }

        if (is_float($value)) {
            if (is_finite($value)) {
                return;
            }

            throw UnsupportedSettingValue::forType('non-finite float');
        }

        if (is_string($value)) {
            try {
                json_encode($value, JSON_THROW_ON_ERROR);
            } catch (JsonException) {
                throw UnsupportedSettingValue::forType('invalid UTF-8 string');
            }

            return;
        }

        if (is_array($value)) {
            foreach ($value as $item) {
                $this->validate($item);
            }

            return;
        }

        throw UnsupportedSettingValue::forType(get_debug_type($value));
    }
}
