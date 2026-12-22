<?php

declare(strict_types=1);

namespace Scabarcas\LaravelNotifyMatrix;

use Closure;
use Illuminate\Cache\DatabaseStore;
use Illuminate\Contracts\Cache\Factory;
use Illuminate\Contracts\Cache\Repository as Store;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Scabarcas\LaravelNotifyMatrix\Models\NotificationPreference;
use Stringable;

/**
 * Caches the stored preferences of each notifiable, one entry per notifiable.
 */
final class PreferenceCache
{
    public function __construct(
        private readonly Factory $cache,
        private readonly Config $config,
    ) {
    }

    /**
     * @param Closure(): Collection<int, NotificationPreference> $load
     *
     * @return Collection<int, NotificationPreference>
     */
    public function remember(Model $notifiable, Closure $load): Collection
    {
        $store = $this->store();

        // Rows read inside a transaction can still be rolled back.
        if ($store === null || $this->connection()->transactionLevel() > 0) {
            return $load();
        }

        // Plain arrays: an application can forbid unserializing objects.
        $rows = $store->remember(
            $this->key($notifiable->getMorphClass(), $notifiable->getKey()),
            $this->ttl(),
            static fn (): array => $load()
                ->map(static fn (NotificationPreference $preference): array => $preference->getRawOriginal())
                ->all(),
        );

        return NotificationPreference::hydrate($rows);
    }

    public function forget(string $notifiableType, mixed $notifiableId): void
    {
        $store = $this->store();

        if ($store === null) {
            return;
        }

        $key = $this->key($notifiableType, $notifiableId);
        $connection = $this->connection();

        // Until the commit, the entry holds what every other process should see.
        if ($connection->transactionLevel() > 0) {
            $connection->afterCommit(static fn (): bool => $store->forget($key));

            return;
        }

        $store->forget($key);
    }

    private function store(): ?Store
    {
        if (!$this->config->get('notify-matrix.cache.enabled', true)) {
            return null;
        }

        $name = $this->config->get('notify-matrix.cache.store');
        $store = $this->cache->store(is_string($name) ? $name : null);

        // Looking up the cache table costs the query it would save.
        return $store->getStore() instanceof DatabaseStore ? null : $store;
    }

    private function ttl(): int
    {
        $ttl = $this->config->get('notify-matrix.cache.ttl', 300);

        return is_numeric($ttl) ? (int) $ttl : 300;
    }

    /**
     * The database name keeps apart the notifiables of applications that use
     * one database per tenant, where the same id exists in several of them.
     */
    private function key(string $notifiableType, mixed $notifiableId): string
    {
        return sprintf(
            'notify-matrix:preferences:%s:%s:%s',
            $this->connection()->getDatabaseName(),
            $notifiableType,
            is_scalar($notifiableId) || $notifiableId instanceof Stringable ? (string) $notifiableId : '',
        );
    }

    private function connection(): Connection
    {
        return (new NotificationPreference())->getConnection();
    }
}
