<?php

declare(strict_types=1);

use Illuminate\Cache\Events\KeyForgotten;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Scabarcas\LaravelNotifyMatrix\Tests\Stubs\Admin;
use Scabarcas\LaravelNotifyMatrix\Tests\Stubs\User;

function preferenceReads(Closure $callback): int
{
    DB::flushQueryLog();
    DB::enableQueryLog();

    $callback();

    DB::disableQueryLog();

    return collect(DB::getQueryLog())
        ->filter(fn (array $entry): bool => str_starts_with($entry['query'], 'select')
            && str_contains($entry['query'], 'notification_preferences'))
        ->count();
}

beforeEach(function (): void {
    $this->user = User::query()->create(['email' => 'test@example.test']);
});

it('reads the preferences of a notifiable once for every group and channel', function (): void {
    $this->user->disable('orders', 'mail');

    $reads = preferenceReads(function (): void {
        expect($this->user->wants('orders', 'mail'))->toBeFalse()
            ->and($this->user->wants('orders', 'database'))->toBeTrue()
            ->and($this->user->wants('marketing', 'mail'))->toBeTrue()
            ->and(User::query()->find($this->user->id)->wants('orders', 'mail'))->toBeFalse();
    });

    expect($reads)->toBe(1);
});

it('sees a change made through the trait at once', function (): void {
    expect($this->user->wants('orders', 'mail'))->toBeTrue();

    $this->user->disable('orders', 'mail');
    expect($this->user->wants('orders', 'mail'))->toBeFalse();

    $this->user->clearPreferences('orders');
    expect($this->user->wants('orders', 'mail'))->toBeTrue();
});

it('sees a change made through the trait when model events are silenced', function (): void {
    expect($this->user->wants('orders', 'mail'))->toBeTrue();

    Event::fake();
    $this->user->disable('orders', 'mail');

    expect($this->user->wants('orders', 'mail'))->toBeFalse();
});

it('sees a change made on the preference model at once', function (): void {
    expect($this->user->wants('orders', 'mail'))->toBeTrue();

    $preference = $this->user->preferences()->create(['group' => 'orders', 'channel' => 'mail', 'enabled' => false]);
    expect($this->user->wants('orders', 'mail'))->toBeFalse();

    $preference->update(['enabled' => true]);
    expect($this->user->wants('orders', 'mail'))->toBeTrue();

    $preference->update(['enabled' => false]);
    expect($this->user->wants('orders', 'mail'))->toBeFalse();

    $preference->delete();
    expect($this->user->wants('orders', 'mail'))->toBeTrue();
});

it('lets a preference loaded without its notifiable be saved and deleted', function (): void {
    $this->user->enable('orders', 'mail');
    $preference = $this->user->preferences()->first(['id', 'enabled']);

    $preference->update(['enabled' => false]);
    $preference->delete();

    expect($this->user->preferences()->count())->toBe(0);
});

it('keeps the notifiables of a type apart', function (): void {
    $other = User::query()->create(['email' => 'other@example.test']);

    $this->user->disable('orders', 'mail');

    expect($this->user->wants('orders', 'mail'))->toBeFalse()
        ->and($other->wants('orders', 'mail'))->toBeTrue();
});

it('keeps notifiables of different types apart when they share an id', function (): void {
    $admin = Admin::query()->find($this->user->id);

    $admin->disable('orders', 'mail');

    expect($admin->wants('orders', 'mail'))->toBeFalse()
        ->and($this->user->wants('orders', 'mail'))->toBeTrue();
});

it('keeps databases apart, for applications with one per tenant', function (): void {
    $check = fn (): bool => $this->user->wants('orders', 'mail');
    expect(preferenceReads($check))->toBe(1);

    DB::connection()->setDatabaseName('another_tenant');

    expect(preferenceReads($check))->toBe(1);
});

it('works when the application does not let the cache unserialize objects', function (): void {
    config()->set('cache.serializable_classes', false);
    config()->set('cache.stores.array.serialize', true);

    $this->user->disable('orders', 'mail');

    $reads = preferenceReads(function (): void {
        expect($this->user->wants('orders', 'mail'))->toBeFalse()
            ->and($this->user->wants('orders', 'mail'))->toBeFalse();
    });

    expect($reads)->toBe(1);
});

it('reads the table again once the entry expires', function (): void {
    config()->set('notify-matrix.cache.ttl', 60);
    $this->user->enable('orders', 'mail');
    expect($this->user->wants('orders', 'mail'))->toBeTrue();

    DB::table('notification_preferences')->update(['enabled' => false]);

    $this->travel(59)->seconds();
    expect($this->user->wants('orders', 'mail'))->toBeTrue();

    $this->travel(2)->seconds();
    expect($this->user->wants('orders', 'mail'))->toBeFalse();
});

it('keeps the entries in the configured store', function (): void {
    config()->set('cache.stores.preferences', ['driver' => 'array']);
    config()->set('notify-matrix.cache.store', 'preferences');
    $check = fn (): bool => $this->user->wants('orders', 'mail');

    expect(preferenceReads($check))->toBe(1);

    Cache::store()->clear();
    expect(preferenceReads($check))->toBe(0);

    Cache::store('preferences')->clear();
    expect(preferenceReads($check))->toBe(1);
});

it('reads the table on every check when the cache is off', function (): void {
    config()->set('notify-matrix.cache.enabled', false);

    $reads = preferenceReads(function (): void {
        $this->user->wants('orders', 'mail');
        $this->user->wants('orders', 'mail');
    });

    expect($reads)->toBe(2);
});

it('does not use the database cache driver, which costs the same query', function (): void {
    config()->set('notify-matrix.cache.store', 'database');

    $reads = preferenceReads(function (): void {
        $this->user->wants('orders', 'mail');
        $this->user->wants('orders', 'mail');
    });

    expect($reads)->toBe(2);
});

it('does not cache a change that is rolled back', function (): void {
    expect($this->user->wants('orders', 'mail'))->toBeTrue();

    DB::beginTransaction();
    $this->user->disable('orders', 'mail');
    expect($this->user->wants('orders', 'mail'))->toBeFalse();
    DB::rollBack();

    expect($this->user->wants('orders', 'mail'))->toBeTrue();
});

it('drops the entry when the transaction commits, not before', function (): void {
    expect($this->user->wants('orders', 'mail'))->toBeTrue();

    $dropped = 0;
    Event::listen(KeyForgotten::class, function () use (&$dropped): void {
        $dropped++;
    });

    DB::beginTransaction();
    $this->user->disable('orders', 'mail');
    expect($dropped)->toBe(0);

    DB::commit();
    expect($dropped)->toBe(1)
        ->and($this->user->wants('orders', 'mail'))->toBeFalse();
});
