<?php

declare(strict_types=1);

namespace Satheez\LaravelSettings\Codecs;

use Throwable;
use Illuminate\Contracts\Encryption\Encrypter;
use Satheez\LaravelSettings\Support\JsonValueValidator;
use Satheez\LaravelSettings\Exceptions\CorruptSettingPayload;

final readonly class LegacyPayloadDecoder
{
    public function __construct(
        private JsonValueValidator $validator,
        private Encrypter $encrypter,
    ) {}

    public function decode(string $payload): mixed
    {
        try {
            $value = $this->unserialize($payload);

            if (is_string($value) && $this->looksEncrypted($value)) {
                $value = $this->encrypter->decrypt($value);
            }

            $this->validator->validate($value);

            return $value;
        } catch (Throwable $exception) {
            if ($exception instanceof CorruptSettingPayload) {
                throw $exception;
            }

            throw CorruptSettingPayload::malformed($exception);
        }
    }

    private function unserialize(string $payload): mixed
    {
        $error = null;

        set_error_handler(static function (int $severity, string $message) use (&$error): bool {
            $error = $message;

            return true;
        });

        try {
            $value = unserialize($payload, ['allowed_classes' => false]);
        } finally {
            restore_error_handler();
        }

        if ($error !== null || ($value === false && $payload !== 'b:0;')) {
            throw CorruptSettingPayload::malformed();
        }

        return $value;
    }

    private function looksEncrypted(string $value): bool
    {
        $decoded = base64_decode($value, true);

        if ($decoded === false) {
            return false;
        }

        $payload = json_decode($decoded, true);

        return is_array($payload)
            && isset($payload['iv'], $payload['value'], $payload['mac'])
            && is_string($payload['iv'])
            && is_string($payload['value'])
            && is_string($payload['mac']);
    }
}
