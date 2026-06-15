<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Satheez\LaravelSettings\Contracts\Settings;

it('uses a configured table name', function (): void {
    Schema::create('application_settings', static function (Blueprint $table): void {
        $table->id();
        $table->string('key')->unique();
        $table->text('value');
        $table->timestamps();
    });

    config()->set('laravel-settings.table', 'application_settings');

    app(Settings::class)->set('custom.table', true);

    expect(DB::table('application_settings')->where('key', 'custom.table')->exists())->toBeTrue()
        ->and(DB::table('settings')->count())->toBe(0);
});

it('uses a configured database connection', function (): void {
    config()->set('database.connections.alternate', [
        'driver' => 'sqlite',
        'database' => ':memory:',
        'prefix' => '',
    ]);

    Schema::connection('alternate')->create('settings', static function (Blueprint $table): void {
        $table->id();
        $table->string('key')->unique();
        $table->text('value');
        $table->timestamps();
    });

    config()->set('laravel-settings.connection', 'alternate');

    app(Settings::class)->set('custom.connection', true);

    expect(DB::connection('alternate')->table('settings')->count())->toBe(1)
        ->and(DB::connection('testing')->table('settings')->count())->toBe(0);
});

it('can store unencrypted version two payloads', function (): void {
    config()->set('laravel-settings.encryption.enabled', false);

    app(Settings::class)->set('public.value', ['enabled' => true]);

    $envelope = json_decode(
        DB::table('settings')->where('key', 'public.value')->value('value'),
        true,
        flags: JSON_THROW_ON_ERROR,
    );

    expect($envelope)
        ->toMatchArray(['version' => 2, 'encrypted' => false])
        ->and(app(Settings::class)->get('public.value'))
        ->toBe(['enabled' => true]);
});

it('can disable caching', function (): void {
    config()->set('laravel-settings.cache.enabled', false);
    $settings = app(Settings::class);

    expect($settings->get('external', 'fallback'))->toBe('fallback');

    DB::table('settings')->insert([
        'key' => 'external',
        'value' => serialize('database'),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    expect($settings->get('external'))->toBe('database');
});
