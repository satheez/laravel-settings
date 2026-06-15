<?php

declare(strict_types=1);

namespace Satheez\LaravelSettings\Codecs;

use Throwable;
use JsonException;
use Illuminate\Contracts\Encryption\StringEncrypter;
use Satheez\LaravelSettings\Support\JsonValueValidator;
use Satheez\LaravelSettings\Exceptions\CorruptSettingPayload;
use Satheez\LaravelSettings\Exceptions\UnsupportedPayloadVersion;

final readonly class PayloadCodec
{
    private const VERSION = 2;

    public function __construct(
        private JsonValueValidator $validator,
        private StringEncrypter $encrypter,
        private bool $encryptNewValues,
    ) {}

    public function encode(mixed $value): string
    {
        $this->validator->validate($value);

        $payload = json_encode($value, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION);

        if ($this->encryptNewValues) {
            $payload = $this->encrypter->encryptString($payload);
        }

        return json_encode([
            'version' => self::VERSION,
            'encrypted' => $this->encryptNewValues,
            'payload' => $payload,
        ], JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION);
    }

    public function decode(string $payload): mixed
    {
        try {
            $envelope = json_decode($payload, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw CorruptSettingPayload::malformed($exception);
        }

        if (! is_array($envelope) || ! array_key_exists('version', $envelope)) {
            throw CorruptSettingPayload::malformed();
        }

        if ($envelope['version'] !== self::VERSION) {
            throw UnsupportedPayloadVersion::forVersion($envelope['version']);
        }

        if (
            ! array_key_exists('encrypted', $envelope)
            || ! is_bool($envelope['encrypted'])
            || ! array_key_exists('payload', $envelope)
            || ! is_string($envelope['payload'])
        ) {
            throw CorruptSettingPayload::malformed();
        }

        try {
            $valuePayload = $envelope['encrypted']
                ? $this->encrypter->decryptString($envelope['payload'])
                : $envelope['payload'];

            $value = json_decode($valuePayload, true, flags: JSON_THROW_ON_ERROR);
            $this->validator->validate($value);

            return $value;
        } catch (Throwable $exception) {
            throw CorruptSettingPayload::malformed($exception);
        }
    }

    public function isVersioned(string $payload): bool
    {
        try {
            $envelope = json_decode($payload, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return false;
        }

        return is_array($envelope) && array_key_exists('version', $envelope);
    }
}
