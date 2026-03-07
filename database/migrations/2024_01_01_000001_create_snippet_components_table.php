<?php

use Binod\BootstrapSnippet\Support\TableName;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Creates the SnippetComponent table: bsnippet_component_bsc
 *
 * All column names carry the _bsc suffix (abbreviation for the table).
 * SoftDeletes and optional audit columns are included.
 * Audit columns are auto-filled when auth.enabled = true in config.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create(TableName::component(), function (Blueprint $table) {
            $table->bigIncrements('id_bsc');

            $table->string('name_bsc');
            $table->string('slug_bsc');
            $table->text('description_bsc')->nullable();

            $table->boolean('is_active_bsc')->default(true);

            // draft | published
            $table->string('status_bsc')->default('draft');

            // container | container-fluid
            $table->string('layout_type_bsc')->default('container');

            // Background styles
            $table->string('bg_color_bsc')->nullable();
            $table->string('bg_image_bsc')->nullable();
            $table->string('bg_position_bsc')->default('center center');
            $table->string('bg_size_bsc')->default('cover');

            // Audit columns — filled automatically when auth.enabled = true
            $table->unsignedBigInteger('created_user_id_bsc')->nullable();
            $table->unsignedBigInteger('deleted_user_id_bsc')->nullable();

            // Timestamps with _bsc suffix
            $table->timestamp('created_at_bsc')->nullable();
            $table->timestamp('updated_at_bsc')->nullable();
            $table->softDeletes('deleted_at_bsc');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(TableName::component());
    }
};
