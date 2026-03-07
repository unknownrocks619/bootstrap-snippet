<?php

use Illuminate\Database\Migrations\Migration;

/**
 * Previously added settings columns to the old component/layout tables.
 * Those columns are now included in the initial create migrations
 * (2024_01_01_000001 and 2024_01_01_000002), so this migration is a no-op
 * kept only to preserve the migration history sequence.
 */
return new class extends Migration
{
    public function up(): void
    {
        // No-op: all columns are created in the initial table migrations.
    }

    public function down(): void
    {
        // No-op.
    }
};
