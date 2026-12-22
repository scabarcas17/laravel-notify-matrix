<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Database Table
    |--------------------------------------------------------------------------
    |
    | The table that stores notification preferences for each notifiable.
    |
    */

    'table' => 'notification_preferences',

    /*
    |--------------------------------------------------------------------------
    | Notifiable Key Type
    |--------------------------------------------------------------------------
    |
    | The type of the notifiable_id column. It must match the primary key of
    | the models that use the trait, so set it before running the migration.
    | With null it follows the default of the application: "int", unless you
    | call Schema::morphUsingUuids() or Schema::morphUsingUlids().
    |
    | Supported: null, "int", "uuid", "ulid"
    |
    */

    'model_morph_key_type' => null,

    /*
    |--------------------------------------------------------------------------
    | Default Policy
    |--------------------------------------------------------------------------
    |
    | Applied when no preference row exists for a given channel inside a
    | group. Individual groups may override this value below.
    |
    | "enabled" sends until the user turns the channel off. "disabled" waits
    | until the user turns it on, which is what you want when you need their
    | consent first.
    |
    | Supported: "enabled", "disabled"
    |
    */

    'default_policy' => 'enabled',

    /*
    |--------------------------------------------------------------------------
    | Groups
    |--------------------------------------------------------------------------
    |
    | Define the notification groups used in the application. Each group may
    | declare its own default_policy (overrides the global one above) and a
    | list of channels that cannot be opted out of.
    |
    */

    'groups' => [

        // 'marketing' => [
        //     'default_policy' => 'disabled',
        // ],
        //
        // 'security' => [
        //     'default_policy' => 'enabled',
        //     'forced'         => ['mail'],
        // ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Notification Class Map
    |--------------------------------------------------------------------------
    |
    | Maps notification classes to a group when the class cannot be
    | annotated directly (for example, classes shipped by third-party
    | packages). Classes that declare the #[NotificationGroup] attribute
    | take precedence over entries in this map.
    |
    */

    'class_map' => [

        // \App\Notifications\OrderShipped::class => 'orders',

    ],

    /*
    |--------------------------------------------------------------------------
    | Preference Cache
    |--------------------------------------------------------------------------
    |
    | The stored preferences of each notifiable are cached to avoid hitting
    | the database on every dispatch. Set "store" to null to use the
    | application's default cache store. The "database" cache driver is
    | never used: reading the cache table costs the query it would save.
    |
    */

    'cache' => [
        'enabled' => true,
        'ttl'     => 300,
        'store'   => null,
    ],

];
