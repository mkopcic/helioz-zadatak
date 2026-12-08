<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SQLite does not index foreign key columns on its own (MySQL's InnoDB does). Without this index,
 * finding a person's children and the `ON DELETE SET NULL` on every delete scan the whole table.
 *
 * A new migration instead of a change to the create migration, because that one is already published.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('people', function (Blueprint $table) {
            $table->index('parent_id');
        });
    }

    public function down(): void
    {
        Schema::table('people', function (Blueprint $table) {
            $table->dropIndex(['parent_id']);
        });
    }
};
