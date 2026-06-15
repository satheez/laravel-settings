<?php

declare(strict_types=1);

use Illuminate\Encryption\Encrypter;
use Satheez\LaravelSettings\Support\JsonValueValidator;
use Satheez\LaravelSettings\Codecs\LegacyPayloadDecoder;
use Satheez\LaravelSettings\Exceptions\CorruptSettingPayload;

function legacyDecoder(?Encrypter $encrypter = null): LegacyPayloadDecoder
{
    return new LegacyPayloadDecoder(
        validator: new JsonValueValidator,
        encrypter: $encrypter ?? new Encrypter(str_repeat('e', 32), 'AES-256-CBC'),
    );
}

it('decodes legacy serialized JSON-safe values', function (mixed $value): void {
    expect(legacyDecoder()->decode(serialize($value)))->toBe($value);
})->with([
    'null' => [null],
    'false' => [false],
    'zero' => [0],
    'empty string' => [''],
    'array' => [['enabled' => true]],
]);

it('decodes values encrypted by the v1 package', function (): void {
    $encrypter = new Encrypter(str_repeat('f', 32), 'AES-256-CBC');
    $legacyPayload = serialize($encrypter->encrypt(['token' => 'secret']));

    expect(legacyDecoder($encrypter)->decode($legacyPayload))
        ->toBe(['token' => 'secret']);
});

it('rejects corrupt legacy payloads', function (string $payload): void {
    expect(fn (): mixed => legacyDecoder()->decode($payload))
        ->toThrow(CorruptSettingPayload::class);
})->with([
    'invalid serialization' => ['not-serialized'],
    'object value' => [serialize(new stdClass)],
]);

it('rejects legacy encrypted values when the application key changed', function (): void {
    $payload = serialize(
        (new Encrypter(str_repeat('g', 32), 'AES-256-CBC'))->encrypt('secret'),
    );

    expect(fn (): mixed => legacyDecoder(
        new Encrypter(str_repeat('h', 32), 'AES-256-CBC'),
    )->decode($payload))->toThrow(CorruptSettingPayload::class);
});
