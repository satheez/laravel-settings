<?php

declare(strict_types=1);

namespace Satheez\LaravelSettings;

use Satheez\LaravelSettings\Contracts\Settings;
use Satheez\LaravelSettings\Cache\SettingsCache;
use Satheez\LaravelSettings\Codecs\PayloadCodec;
use Satheez\LaravelSettings\Codecs\LegacyPayloadDecoder;
use Satheez\LaravelSettings\Support\SettingKeyValidator;
use Satheez\LaravelSettings\Exceptions\InvalidSettingKey;
use Satheez\LaravelSettings\Storage\DatabaseSettingsStore;

final readonly class LaravelSettings implements Settings
{
    public function __construct(
        private DatabaseSettingsStore $store,
        private SettingsCache $cache,
        private PayloadCodec $codec,
        private LegacyPayloadDecoder $legacyDecoder,
        private SettingKeyValidator $keyValidator,
    ) {}

    public function get(string $key, mixed $default = null): mixed
    {
        $this->keyValidator->validate($key);

        $payload = $this->cache->remember(
            $key,
            fn (): ?string => $this->store->find($key),
        );

        return $payload === null ? $default : $this->decode($payload);
    }

    public function set(string $key, mixed $value): void
    {
        $this->setMany([$key => $value]);
    }

    public function setMany(array $values): void
    {
        if ($values === []) {
            return;
        }

        $payloads = [];

        foreach ($values as $key => $value) {
            if (! is_string($key)) {
                throw InvalidSettingKey::notString();
            }

            $this->keyValidator->validate($key);
            $payloads[$key] = $this->codec->encode($value);
        }

        $this->store->transaction(fn () => $this->store->upsert($payloads));

        foreach ($payloads as $key => $payload) {
            $this->cache->put($key, $payload);
        }
    }

    public function has(string $key): bool
    {
        $this->keyValidator->validate($key);

        return $this->cache->remember(
            $key,
            fn (): ?string => $this->store->find($key),
        ) !== null;
    }

    public function forget(string $key): bool
    {
        $this->keyValidator->validate($key);

        $deleted = $this->store->transaction(fn (): bool => $this->store->delete($key));
        $this->cache->forget($key);

        return $deleted;
    }

    public function all(): array
    {
        $settings = [];

        foreach ($this->store->all() as $key => $payload) {
            $settings[$key] = $this->decode($payload);
        }

        return $settings;
    }

    /**
     * @param  string|array<string, mixed>  $parameter
     */
    public function settings(string|array $parameter): mixed
    {
        if (is_string($parameter)) {
            return $this->get($parameter);
        }

        $this->setMany($parameter);

        return true;
    }

    private function decode(string $payload): mixed
    {
        return $this->codec->isVersioned($payload)
            ? $this->codec->decode($payload)
            : $this->legacyDecoder->decode($payload);
    }
}
