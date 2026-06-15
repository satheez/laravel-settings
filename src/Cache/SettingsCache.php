<?php

declare(strict_types=1);

namespace Satheez\LaravelSettings\Cache;

use Closure;
use Illuminate\Contracts\Cache\Factory;
use Illuminate\Contracts\Cache\Repository;

final readonly class SettingsCache
{
    private Repository $repository;

    public function __construct(
        Factory $cache,
        private bool $enabled,
        ?string $store,
        private string $prefix,
        private int $ttl,
    ) {
        $this->repository = $cache->store($store);
    }

    /**
     * @param  Closure(): ?string  $loader
     */
    public function remember(string $key, Closure $loader): ?string
    {
        if (! $this->enabled) {
            return $loader();
        }

        /** @var array{found: bool, payload: string|null} $cached */
        $cached = $this->repository->remember(
            $this->key($key),
            $this->ttl,
            static function () use ($loader): array {
                $payload = $loader();

                return [
                    'found' => $payload !== null,
                    'payload' => $payload,
                ];
            },
        );

        return $cached['found'] ? $cached['payload'] : null;
    }

    public function put(string $key, string $payload): void
    {
        if (! $this->enabled) {
            return;
        }

        $this->repository->put($this->key($key), [
            'found' => true,
            'payload' => $payload,
        ], $this->ttl);
    }

    public function forget(string $key): void
    {
        if ($this->enabled) {
            $this->repository->forget($this->key($key));
        }
    }

    private function key(string $key): string
    {
        return rtrim($this->prefix, ':').'::'.hash('sha256', $key);
    }
}
