<?php

declare(strict_types=1);

namespace Satheez\LaravelSettings\Contracts;

interface Settings
{
    public function get(string $key, mixed $default = null): mixed;

    public function set(string $key, mixed $value): void;

    /**
     * @param  array<string, mixed>  $values
     */
    public function setMany(array $values): void;

    public function has(string $key): bool;

    public function forget(string $key): bool;

    /**
     * @return array<string, mixed>
     */
    public function all(): array;
}
