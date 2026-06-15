<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;

it('creates and removes the settings table', function (): void {
    Schema::drop('settings');
    $migration = require __DIR__.'/../../database/migrations/create_settings_table.php.stub';

    $migration->up();
    expect(Schema::hasColumns('settings', ['id', 'key', 'value', 'created_at', 'updated_at']))
        ->toBeTrue();

    $migration->down();
    expect(Schema::hasTable('settings'))->toBeFalse();
});

it('uses the configured table and connection', function (): void {
    config()->set('database.connections.migration_testing', [
        'driver' => 'sqlite',
        'database' => ':memory:',
        'prefix' => '',
    ]);
    config()->set('laravel-settings.connection', 'migration_testing');
    config()->set('laravel-settings.table', 'application_settings');

    $migration = require __DIR__.'/../../database/migrations/create_settings_table.php.stub';

    $migration->up();

    expect(Schema::connection('migration_testing')->hasTable('application_settings'))
        ->toBeTrue()
        ->and(Schema::connection('testing')->hasTable('application_settings'))
        ->toBeFalse();

    $migration->down();

    expect(Schema::connection('migration_testing')->hasTable('application_settings'))
        ->toBeFalse();
});
