<?php

declare(strict_types=1);

namespace Satheez\LaravelSettings\Storage;

use Closure;
use UnexpectedValueException;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\DatabaseManager;

final readonly class DatabaseSettingsStore
{
    public function __construct(
        private DatabaseManager $database,
        private ?string $connection,
        private string $table,
    ) {}

    public function find(string $key): ?string
    {
        $value = $this->query()->where('key', $key)->value('value');

        if ($value === null) {
            $exists = $this->query()->where('key', $key)->exists();

            if (! $exists) {
                return null;
            }
        }

        if (! is_string($value)) {
            throw new UnexpectedValueException('The settings table contains an invalid payload.');
        }

        return $value;
    }

    /**
     * @return array<string, string>
     */
    public function all(): array
    {
        $values = [];
        $rows = $this->query()
            ->orderBy('key')
            ->get(['key', 'value']);

        foreach ($rows as $row) {
            if (! is_string($row->key) || ! is_string($row->value)) {
                throw new UnexpectedValueException('The settings table contains an invalid key or payload.');
            }

            $values[$row->key] = $row->value;
        }

        return $values;
    }

    /**
     * @param  array<string, string>  $payloads
     */
    public function upsert(array $payloads): void
    {
        if ($payloads === []) {
            return;
        }

        $now = now();
        $rows = [];

        foreach ($payloads as $key => $payload) {
            $rows[] = [
                'key' => $key,
                'value' => $payload,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        $this->query()->upsert($rows, ['key'], ['value', 'updated_at']);
    }

    public function delete(string $key): bool
    {
        return $this->query()->where('key', $key)->delete() > 0;
    }

    /**
     * @param  Closure(int, string, string): void  $callback
     */
    public function eachById(int $chunk, Closure $callback): void
    {
        $lastId = 0;

        do {
            $rows = $this->query()
                ->select(['id', 'key', 'value'])
                ->where('id', '>', $lastId)
                ->orderBy('id')
                ->limit($chunk)
                ->get();

            foreach ($rows as $row) {
                if (! is_int($row->id) || ! is_string($row->key) || ! is_string($row->value)) {
                    throw new UnexpectedValueException('The settings table contains an invalid row.');
                }

                $id = $row->id;
                $callback($id, $row->key, $row->value);
                $lastId = $id;
            }
        } while ($rows->count() === $chunk);
    }

    public function updatePayload(int $id, string $payload): void
    {
        $this->query()->where('id', $id)->update([
            'value' => $payload,
            'updated_at' => now(),
        ]);
    }

    /**
     * @template TReturn
     *
     * @param  Closure(): TReturn  $callback
     * @return TReturn
     */
    public function transaction(Closure $callback): mixed
    {
        return $this->database->connection($this->connection)->transaction($callback);
    }

    private function query(): Builder
    {
        return $this->database->connection($this->connection)->table($this->table);
    }
}
