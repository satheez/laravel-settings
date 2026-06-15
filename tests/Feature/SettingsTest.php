<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Satheez\LaravelSettings\LaravelSettings;
use Satheez\LaravelSettings\Contracts\Settings;
use Satheez\LaravelSettings\Exceptions\InvalidSettingKey;
use Satheez\LaravelSettings\Exceptions\UnsupportedSettingValue;
use Satheez\LaravelSettings\Exceptions\UnsupportedPayloadVersion;

function settingsManager(): Settings
{
    return app(Settings::class);
}

it('stores and retrieves every supported falsy value', function (mixed $value): void {
    settingsManager()->set('feature.value', $value);

    expect(settingsManager()->has('feature.value'))->toBeTrue()
        ->and(settingsManager()->get('feature.value', 'fallback'))->toBe($value);

    $stored = DB::table('settings')->where('key', 'feature.value')->value('value');

    expect(json_decode($stored, true, flags: JSON_THROW_ON_ERROR))
        ->toMatchArray(['version' => 2, 'encrypted' => true]);
})->with([
    'null' => [null],
    'false' => [false],
    'integer zero' => [0],
    'float zero' => [0.0],
    'empty string' => [''],
    'empty array' => [[]],
]);

it('returns a default only when the key does not exist', function (): void {
    expect(settingsManager()->get('missing', 'fallback'))->toBe('fallback')
        ->and(settingsManager()->has('missing'))->toBeFalse();
});

it('sets many values atomically and returns all settings sorted by key', function (): void {
    settingsManager()->setMany([
        'z-last' => 3,
        'a-first' => 1,
        'm-middle' => ['enabled' => true],
    ]);

    expect(settingsManager()->all())->toBe([
        'a-first' => 1,
        'm-middle' => ['enabled' => true],
        'z-last' => 3,
    ]);
});

it('validates an entire bulk write before changing the database', function (): void {
    settingsManager()->set('existing', 'before');

    expect(fn () => settingsManager()->setMany([
        'existing' => 'after',
        'invalid' => new stdClass,
    ]))->toThrow(UnsupportedSettingValue::class)
        ->and(settingsManager()->get('existing'))->toBe('before')
        ->and(DB::table('settings')->count())->toBe(1);
});

it('rejects empty and oversized keys', function (string $key): void {
    expect(fn () => settingsManager()->set($key, 'value'))
        ->toThrow(InvalidSettingKey::class);
})->with([
    'empty' => [''],
    'oversized' => [str_repeat('a', 256)],
]);

it('rejects non-string keys in bulk writes', function (): void {
    expect(fn () => settingsManager()->setMany([1 => 'value']))
        ->toThrow(InvalidSettingKey::class);
});

it('forgets existing settings and reports whether a row was removed', function (): void {
    settingsManager()->set('temporary', true);

    expect(settingsManager()->forget('temporary'))->toBeTrue()
        ->and(settingsManager()->forget('temporary'))->toBeFalse()
        ->and(settingsManager()->has('temporary'))->toBeFalse();
});

it('caches stored payloads and refreshes the cache after writes', function (): void {
    settingsManager()->set('cached', 'first');
    expect(settingsManager()->get('cached'))->toBe('first');

    DB::table('settings')->where('key', 'cached')->update(['value' => serialize('external')]);

    expect(settingsManager()->get('cached'))->toBe('first');

    settingsManager()->set('cached', 'second');

    expect(settingsManager()->get('cached'))->toBe('second');
});

it('caches missing keys', function (): void {
    expect(settingsManager()->get('missing', 'fallback'))->toBe('fallback');

    DB::table('settings')->insert([
        'key' => 'missing',
        'value' => serialize('external'),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    expect(settingsManager()->get('missing', 'fallback'))->toBe('fallback');
});

it('reads legacy plain and encrypted rows without rewriting them', function (): void {
    $encrypted = app('encrypter')->encrypt(['token' => 'secret']);

    DB::table('settings')->insert([
        [
            'key' => 'legacy.plain',
            'value' => serialize(false),
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'key' => 'legacy.encrypted',
            'value' => serialize($encrypted),
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);

    expect(settingsManager()->get('legacy.plain'))->toBeFalse()
        ->and(settingsManager()->get('legacy.encrypted'))->toBe(['token' => 'secret'])
        ->and(DB::table('settings')->where('key', 'legacy.plain')->value('value'))
        ->toBe(serialize(false));
});

it('rejects unsupported versioned payloads', function (): void {
    DB::table('settings')->insert([
        'key' => 'future.version',
        'value' => json_encode([
            'version' => 3,
            'encrypted' => false,
            'payload' => 'true',
        ], JSON_THROW_ON_ERROR),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    expect(fn () => settingsManager()->get('future.version'))
        ->toThrow(UnsupportedPayloadVersion::class);
});

it('keeps the legacy manager method as a compatibility wrapper', function (): void {
    $settings = app(LaravelSettings::class);

    expect($settings->settings(['legacy.method' => true]))->toBeTrue()
        ->and($settings->settings('legacy.method'))->toBeTrue();

    $settings->setMany([]);

    expect($settings->all())->toBe(['legacy.method' => true]);
});

it('fails loudly when a stored payload is null', function (): void {
    Schema::drop('settings');
    Schema::create('settings', static function (Blueprint $table): void {
        $table->id();
        $table->string('key')->unique();
        $table->text('value')->nullable();
        $table->timestamps();
    });

    DB::table('settings')->insert([
        'key' => 'invalid.null',
        'value' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    expect(fn () => settingsManager()->get('invalid.null'))
        ->toThrow(UnexpectedValueException::class);
});
