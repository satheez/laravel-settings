<?php

declare(strict_types=1);

namespace Satheez\LaravelSettings\Commands;

use Throwable;
use Illuminate\Console\Command;
use Illuminate\Console\ConfirmableTrait;
use Satheez\LaravelSettings\Migration\LegacySettingsMigrator;

final class MigrateSettingsCommand extends Command
{
    use ConfirmableTrait;

    protected $signature = 'laravel-settings:migrate
        {--dry-run : Validate and count legacy rows without rewriting them}
        {--force : Run without confirmation in production}
        {--chunk= : Number of rows to read per batch}';

    protected $description = 'Migrate legacy settings payloads to the version 2 format';

    public function handle(LegacySettingsMigrator $migrator): int
    {
        if (! $this->confirmToProceed('Legacy settings will be rewritten to the version 2 payload format.')) {
            return self::FAILURE;
        }

        $chunk = $this->chunk();

        if ($chunk === null) {
            $this->components->error('The --chunk option must be a positive integer.');

            return self::FAILURE;
        }

        $dryRun = $this->option('dry-run') === true;

        try {
            $result = $migrator->migrate($chunk, $dryRun);
        } catch (Throwable $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $message = $dryRun
            ? "{$result->migrated} legacy settings would be migrated."
            : "Migrated {$result->migrated} legacy settings.";

        $this->components->info($message);

        return self::SUCCESS;
    }

    private function chunk(): ?int
    {
        $option = $this->option('chunk');
        $value = $option === null
            ? config('laravel-settings.migration.chunk', 500)
            : $option;

        if (is_int($value)) {
            return $value >= 1 ? $value : null;
        }

        if (is_string($value) && ctype_digit($value) && (int) $value >= 1) {
            return (int) $value;
        }

        return null;
    }
}
