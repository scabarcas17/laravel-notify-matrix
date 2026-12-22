<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The CREATE TABLE the migration would run on MySQL, without a server. SQLite
 * stores any value in any column, so a wrong key type goes unnoticed there.
 */
function createTableOnMySql(): string
{
    $migration = require __DIR__ . '/../../database/migrations/create_notification_preferences_table.php';

    return DB::usingConnection('mysql', fn (): array => DB::pretend(fn () => $migration->up()))[0]['query'];
}

afterEach(function (): void {
    Schema::defaultMorphKeyType('int');
});

it('creates the notifiable column with the configured key type', function (?string $type, string $column): void {
    config()->set('notify-matrix.model_morph_key_type', $type);

    expect(createTableOnMySql())->toContain("`notifiable_id` {$column} not null");
})->with([
    'not configured' => [null, 'bigint unsigned'],
    'int'            => ['int', 'bigint unsigned'],
    'uuid'           => ['uuid', 'char(36)'],
    'ulid'           => ['ulid', 'char(26)'],
]);

it('keeps the unique index within the 3072 bytes MySQL allows', function (string $type): void {
    config()->set('notify-matrix.model_morph_key_type', $type);
    $table = createTableOnMySql();

    $bytes = collect(['notifiable_type', 'notifiable_id', 'group', 'channel'])
        ->sum(fn (string $column): int => preg_match("/`{$column}` (?:var)?char\((\d+)\)/", $table, $length)
            ? (int) $length[1] * 4
            : 8);

    expect($bytes)->toBeLessThanOrEqual(3072);
})->with(['int', 'uuid', 'ulid']);

it('follows the default key type of the application when none is configured', function (): void {
    config()->set('notify-matrix.model_morph_key_type', null);
    Schema::morphUsingUuids();

    expect(createTableOnMySql())->toContain('`notifiable_id` char(36) not null');
});

it('rejects an unsupported key type', function (): void {
    config()->set('notify-matrix.model_morph_key_type', 'guid');

    createTableOnMySql();
})->throws(InvalidArgumentException::class, 'model_morph_key_type');
