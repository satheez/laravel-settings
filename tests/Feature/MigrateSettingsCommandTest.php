<?php

declare(strict_types=1);

use Laravel\Prompts\Prompt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Satheez\LaravelSettings\Contracts\Settings;

function insertLegacySetting(string $key, string $payload): void
{
    DB::table('settings')->insert([
        'key' => $key,
        'value' => $payload,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

it('reports legacy rows during a dry run without rewriting them', function (): void {
    insertLegacySetting('legacy.one', serialize(false));
    insertLegacySetting('legacy.two', serialize(['enabled' => true]));
    app(Settings::class)->set('current', true);

    $before = DB::table('settings')->orderBy('key')->pluck('value', 'key')->all();

    $this->artisan('laravel-settings:migrate', ['--dry-run' => true, '--force' => true])
        ->expectsOutputToContain('2 legacy settings would be migrated.')
        ->assertSuccessful();

    expect(DB::table('settings')->orderBy('key')->pluck('value', 'key')->all())
        ->toBe($before);
});

it('migrates legacy rows and is idempotent', function (): void {
    insertLegacySetting('legacy.one', serialize(false));
    insertLegacySetting('legacy.two', serialize(['enabled' => true]));
    app(Settings::class)->set('current', true);

    $this->artisan('laravel-settings:migrate', ['--force' => true, '--chunk' => 1])
        ->expectsOutputToContain('Migrated 2 legacy settings.')
        ->assertSuccessful();

    foreach (DB::table('settings')->pluck('value') as $payload) {
        expect(json_decode($payload, true, flags: JSON_THROW_ON_ERROR))
            ->toMatchArray(['version' => 2]);
    }

    $this->artisan('laravel-settings:migrate', ['--force' => true])
        ->expectsOutputToContain('Migrated 0 legacy settings.')
        ->assertSuccessful();
});

it('rolls back every rewrite when one legacy row cannot be converted', function (): void {
    insertLegacySetting('legacy.valid', serialize('value'));
    insertLegacySetting('legacy.invalid', 'not-serialized');

    $before = DB::table('settings')->orderBy('key')->pluck('value', 'key')->all();

    $this->artisan('laravel-settings:migrate', ['--force' => true])
        ->expectsOutputToContain('Failed to migrate setting [legacy.invalid]')
        ->assertFailed();

    expect(DB::table('settings')->orderBy('key')->pluck('value', 'key')->all())
        ->toBe($before);
});

it('fails when an existing versioned payload is malformed', function (): void {
    insertLegacySetting('legacy.valid', serialize('value'));
    insertLegacySetting('versioned.invalid', json_encode([
        'version' => 2,
    ], JSON_THROW_ON_ERROR));

    $before = DB::table('settings')->orderBy('key')->pluck('value', 'key')->all();

    $this->artisan('laravel-settings:migrate', ['--force' => true])
        ->expectsOutputToContain('Failed to migrate setting [versioned.invalid]')
        ->assertFailed();

    expect(DB::table('settings')->orderBy('key')->pluck('value', 'key')->all())
        ->toBe($before);
});

it('rejects invalid chunk sizes', function (mixed $chunk): void {
    $this->artisan('laravel-settings:migrate', ['--force' => true, '--chunk' => $chunk])
        ->expectsOutputToContain('The --chunk option must be a positive integer.')
        ->assertFailed();
})->with([
    'zero' => [0],
    'negative' => [-1],
    'text' => ['many'],
]);

it('requires confirmation in production unless forced', function (): void {
    app()->instance('env', 'production');

    // Laravel only turns this on in the testing environment, and expectsConfirmation() needs it.
    Prompt::fallbackWhen(true);

    $this->artisan('laravel-settings:migrate')
        ->expectsConfirmation('Are you sure you want to run this command?', 'no')
        ->assertFailed();
});

it('invalidates cached legacy rows after a successful migration', function (): void {
    insertLegacySetting('legacy.cached', serialize('value'));
    expect(app(Settings::class)->get('legacy.cached'))->toBe('value');

    $cacheKey = 'laravel-settings::'.hash('sha256', 'legacy.cached');
    expect(Cache::has($cacheKey))->toBeTrue();

    $this->artisan('laravel-settings:migrate', ['--force' => true])
        ->assertSuccessful();

    expect(Cache::has($cacheKey))->toBeFalse();
});
