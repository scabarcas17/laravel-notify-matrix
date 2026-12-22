# Laravel Notify Matrix

[![CI](https://github.com/scabarcas17/laravel-notify-matrix/actions/workflows/ci.yml/badge.svg)](https://github.com/scabarcas17/laravel-notify-matrix/actions/workflows/ci.yml)
[![Latest Version on Packagist](https://img.shields.io/packagist/v/scabarcas/laravel-notify-matrix.svg)](https://packagist.org/packages/scabarcas/laravel-notify-matrix)
[![Total Downloads](https://img.shields.io/packagist/dt/scabarcas/laravel-notify-matrix.svg)](https://packagist.org/packages/scabarcas/laravel-notify-matrix)
[![PHP Version](https://img.shields.io/packagist/php-v/scabarcas/laravel-notify-matrix.svg)](https://packagist.org/packages/scabarcas/laravel-notify-matrix)
[![License](https://img.shields.io/packagist/l/scabarcas/laravel-notify-matrix.svg)](https://github.com/scabarcas17/laravel-notify-matrix/blob/main/LICENSE)

Manage per-user notification preferences in Laravel. Each user can opt in or out of channels for each notification group.

## Installation

```bash
composer require scabarcas/laravel-notify-matrix
```

```bash
php artisan vendor:publish --tag=notify-matrix-config
php artisan vendor:publish --tag=notify-matrix-migrations
```

If your users have UUID or ULID keys, set the type of the column in `config/notify-matrix.php` before you migrate:

```php
'model_morph_key_type' => 'uuid', // or 'ulid'
```

```bash
php artisan migrate
```

## Quick start

Add the trait to the user model (or any notifiable):

```php
use Illuminate\Foundation\Auth\User as Authenticatable;
use Scabarcas\LaravelNotifyMatrix\Concerns\HasNotificationPreferences;

class User extends Authenticatable
{
    use HasNotificationPreferences;
}
```

Tag each notification with the group it belongs to:

```php
use Illuminate\Notifications\Notification;
use Scabarcas\LaravelNotifyMatrix\Attributes\NotificationGroup;

#[NotificationGroup('orders')]
class OrderShipped extends Notification
{
    public function via($notifiable): array
    {
        return ['mail', 'database'];
    }
}
```

Read and write preferences from the model:

```php
$user->wants('orders', 'mail');                // true | false
$user->wants(OrderShipped::class, 'mail');     // resolves the group via the attribute
$user->setPreference('orders', 'mail', false);
$user->enable('orders', 'mail');
$user->disable('orders', 'mail');
$user->getPreferences();
$user->getPreferencesForGroup('orders');
$user->clearPreferences('orders');
```

With the trait on the notifiable and the attribute on the notification, the dispatch listener stops the channels the user turned off. Forced channels ignore the user's preference.

## Configuration

```php
return [
    'table' => 'notification_preferences',

    // Type of the notifiable_id column. Supported: null, "int", "uuid", "ulid".
    'model_morph_key_type' => null,

    // Applied when no preference exists for a channel within a group.
    // Each group may override this below. Supported: "enabled", "disabled".
    'default_policy' => 'enabled',

    'groups' => [
        'marketing' => [
            'default_policy' => 'disabled',
        ],

        'security' => [
            'default_policy' => 'enabled',
            'forced'         => ['mail'],
        ],
    ],

    'class_map' => [
        // Map notifications that cannot be annotated directly.
        // \Vendor\Pkg\Notifications\InvoicePaid::class => 'billing',
    ],

    'cache' => [
        'enabled' => true,
        'ttl'     => 300,
        'store'   => null,
    ],
];
```

### Key type

`model_morph_key_type` must match the primary key of the models that use the trait. They all share the column, so they need the same type of key. With `null` the column follows the default of your application: an integer, unless you call `Schema::morphUsingUuids()` or `Schema::morphUsingUlids()`.

Only the migration reads this value. If you already ran it with the wrong type, roll it back and migrate again, or change the column in a new migration.

### Default policy

`default_policy` decides what happens while the user has not chosen anything for a channel:

| Value | Until the user chooses |
|---|---|
| `enabled` | The channel is on. The user can turn it off (opt-out). |
| `disabled` | The channel is off. The user has to turn it on (opt-in). |

Use `disabled` for groups that need consent first, such as marketing. Any other value throws an `InvalidDefaultPolicyException`.

### Forced channels

Channels listed under `groups.<group>.forced` are delivered even when the user has opted out. Common use cases are security alerts and account verification messages.

### Class map

Third-party notification classes that cannot be annotated with `#[NotificationGroup]` can be mapped to a group through the `class_map` entry. Annotated classes always take precedence over the map.

### Cache

The stored preferences of each notifiable are cached for `cache.ttl` seconds, so a dispatch only queries the table for the recipients that are not in the cache yet.

- Changes made through the trait or the `NotificationPreference` model clear the entry at once, or when the transaction commits if one is open. Queries that skip the model, such as `$user->preferences()->update([...])`, do not clear it and take up to `cache.ttl` seconds to show.
- Your web servers and queue workers have to share the store. Redis and Memcached work; `file` only does on a single server.
- The `database` driver, the default in a new Laravel application, is never used, because reading the cache table costs the query it would save. Set `cache.store` to another store to benefit from the cache.

## How it works

The package registers a listener for `Illuminate\Notifications\Events\NotificationSending` that runs before each channel dispatch. It can only stop a channel; otherwise it leaves the decision to the other listeners of your application:

1. If the notifiable does not use `HasNotificationPreferences`, the listener does not interfere.
2. If the notification has neither a `#[NotificationGroup]` attribute nor a `class_map` entry, the listener does not interfere.
3. If the channel is listed as forced for the group, the user's preference is ignored.
4. If the user has a stored preference for the channel, that value decides.
5. Otherwise, the group default policy decides (or the global default if the group has none).

## Testing

```bash
composer install
composer test
composer analyse
composer format
```

## Author

**Sebastian Cabarcas Berrio** · <sebastianberrio45@hotmail.com> · [@scabarcas17](https://github.com/scabarcas17)

## License

MIT © Sebastian Cabarcas Berrio
