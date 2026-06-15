<?php

declare(strict_types=1);

use Illuminate\Encryption\Encrypter;
use Satheez\LaravelSettings\Codecs\PayloadCodec;
use Satheez\LaravelSettings\Support\JsonValueValidator;
use Satheez\LaravelSettings\Exceptions\CorruptSettingPayload;
use Satheez\LaravelSettings\Exceptions\UnsupportedPayloadVersion;

function payloadCodec(bool $encrypt, ?Encrypter $encrypter = null): PayloadCodec
{
    return new PayloadCodec(
        validator: new JsonValueValidator,
        encrypter: $encrypter ?? new Encrypter(str_repeat('a', 32), 'AES-256-CBC'),
        encryptNewValues: $encrypt,
    );
}

it('round-trips unencrypted JSON-safe values', function (mixed $value): void {
    $payload = payloadCodec(false)->encode($value);

    expect(json_decode($payload, true, flags: JSON_THROW_ON_ERROR))
        ->toMatchArray(['version' => 2, 'encrypted' => false])
        ->and(payloadCodec(true)->decode($payload))
        ->toBe($value);
})->with([
    'null' => [null],
    'false' => [false],
    'integer zero' => [0],
    'float zero' => [0.0],
    'empty string' => [''],
    'empty array' => [[]],
    'nested array' => [['service' => ['enabled' => true, 'ratio' => 1.0]]],
]);

it('round-trips encrypted values using the payload metadata', function (): void {
    $encrypter = new Encrypter(str_repeat('b', 32), 'AES-256-CBC');
    $payload = payloadCodec(true, $encrypter)->encode(['secret' => 'value']);
    $envelope = json_decode($payload, true, flags: JSON_THROW_ON_ERROR);

    expect($envelope)
        ->toMatchArray(['version' => 2, 'encrypted' => true])
        ->and($envelope['payload'])->not->toContain('secret')
        ->and(payloadCodec(false, $encrypter)->decode($payload))
        ->toBe(['secret' => 'value']);
});

it('rejects malformed and unsupported payloads', function (string $payload, string $exception): void {
    expect(fn (): mixed => payloadCodec(false)->decode($payload))
        ->toThrow($exception);
})->with([
    'invalid JSON' => ['not-json', CorruptSettingPayload::class],
    'missing fields' => ['{"version":2}', CorruptSettingPayload::class],
    'unsupported version' => ['{"version":3,"encrypted":false,"payload":"null"}', UnsupportedPayloadVersion::class],
]);

it('wraps decryption failures as corrupt payload errors', function (): void {
    $payload = payloadCodec(true, new Encrypter(str_repeat('c', 32), 'AES-256-CBC'))
        ->encode('secret');

    expect(fn (): mixed => payloadCodec(false, new Encrypter(str_repeat('d', 32), 'AES-256-CBC'))->decode($payload))
        ->toThrow(CorruptSettingPayload::class);
});
