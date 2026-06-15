<?php

declare(strict_types=1);

namespace Satheez\LaravelSettings\Migration;

use Throwable;
use Satheez\LaravelSettings\Cache\SettingsCache;
use Satheez\LaravelSettings\Codecs\PayloadCodec;
use Satheez\LaravelSettings\Codecs\LegacyPayloadDecoder;
use Satheez\LaravelSettings\Storage\DatabaseSettingsStore;
use Satheez\LaravelSettings\Exceptions\LegacyMigrationFailed;

final readonly class LegacySettingsMigrator
{
    public function __construct(
        private DatabaseSettingsStore $store,
        private SettingsCache $cache,
        private PayloadCodec $codec,
        private LegacyPayloadDecoder $legacyDecoder,
    ) {}

    public function migrate(int $chunk, bool $dryRun): MigrationResult
    {
        $migratedKeys = [];

        $this->store->transaction(function () use ($chunk, $dryRun, &$migratedKeys): void {
            $this->store->eachById(
                $chunk,
                function (int $id, string $key, string $payload) use ($dryRun, &$migratedKeys): void {
                    try {
                        if ($this->codec->isVersioned($payload)) {
                            $this->codec->decode($payload);

                            return;
                        }

                        $value = $this->legacyDecoder->decode($payload);
                        $versionTwoPayload = $this->codec->encode($value);
                    } catch (Throwable $exception) {
                        throw LegacyMigrationFailed::forKey($key, $exception);
                    }

                    $migratedKeys[] = $key;

                    if (! $dryRun) {
                        $this->store->updatePayload($id, $versionTwoPayload);
                    }
                },
            );
        });

        if (! $dryRun) {
            foreach ($migratedKeys as $key) {
                $this->cache->forget($key);
            }
        }

        return new MigrationResult(count($migratedKeys), $dryRun);
    }
}
