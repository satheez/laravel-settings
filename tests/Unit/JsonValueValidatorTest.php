<?php

declare(strict_types=1);

use Satheez\LaravelSettings\Support\JsonValueValidator;
use Satheez\LaravelSettings\Exceptions\UnsupportedSettingValue;

it('accepts JSON-safe values', function (mixed $value): void {
    (new JsonValueValidator)->validate($value);

    expect(true)->toBeTrue();
})->with([
    'null' => [null],
    'false' => [false],
    'zero' => [0],
    'float' => [1.5],
    'empty string' => [''],
    'nested array' => [['enabled' => true, 'limits' => [0, 5]]],
]);

it('rejects values that JSON cannot safely represent', function (mixed $value): void {
    expect(fn (): mixed => (new JsonValueValidator)->validate($value))
        ->toThrow(UnsupportedSettingValue::class);
})->with([
    'object' => [new stdClass],
    'resource' => [function () {
        $resource = fopen('php://memory', 'r');

        return $resource;
    }],
    'non-finite float' => [INF],
    'invalid UTF-8' => ["\xB1\x31"],
]);
