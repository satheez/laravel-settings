<?php

declare(strict_types=1);

namespace Satheez\LaravelSettings\Migration;

final readonly class MigrationResult
{
    public function __construct(
        public int $migrated,
        public bool $dryRun,
    ) {}
}
