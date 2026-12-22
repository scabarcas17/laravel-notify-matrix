<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create($this->table(), function (Blueprint $table): void {
            $table->id();
            $this->addNotifiableColumns($table);
            // At 255, the unique index with a UUID goes over the 3072 bytes MySQL allows.
            $table->string('group', 191);
            $table->string('channel', 191);
            $table->boolean('enabled');
            $table->timestamps();

            $table->unique(
                ['notifiable_type', 'notifiable_id', 'group', 'channel'],
                'notify_matrix_unique',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists($this->table());
    }

    private function table(): string
    {
        return (string) config('notify-matrix.table', 'notification_preferences');
    }

    private function addNotifiableColumns(Blueprint $table): void
    {
        $type = config('notify-matrix.model_morph_key_type');

        match ($type) {
            null    => $table->morphs('notifiable'),
            'int'   => $table->numericMorphs('notifiable'),
            'uuid'  => $table->uuidMorphs('notifiable'),
            'ulid'  => $table->ulidMorphs('notifiable'),
            default => throw new InvalidArgumentException('notify-matrix.model_morph_key_type must be null, "int", "uuid" or "ulid".'),
        };
    }
};
