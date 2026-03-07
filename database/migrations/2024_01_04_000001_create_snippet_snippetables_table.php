<?php

use Binod\BootstrapSnippet\Support\TableName;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Creates the polymorphic pivot table: bsnippet_snippetable_bss
 *
 * Links any Eloquent model to one or more SnippetComponents via the
 * HasBootstrapSnippets trait.
 *
 * All column names carry the _bss suffix (abbreviation for the table).
 * FK from bsnippet_component_bsc is named id_bsc_bss.
 *
 * Polymorphic columns use the morph name "snippetable_bss":
 *   snippetable_bss_type  (fully-qualified model class name)
 *   snippetable_bss_id    (primary key of the owning model)
 *
 * This follows Laravel's morph naming convention: {morph_name}_type / {morph_name}_id.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create(TableName::snippetable(), function (Blueprint $table) {
            $table->bigIncrements('id_bss');

            // FK → bsnippet_component_bsc.id_bsc
            $table->unsignedBigInteger('id_bsc_bss');
            $table->foreign('id_bsc_bss')
                ->references('id_bsc')
                ->on(TableName::component())
                ->cascadeOnDelete();

            // Polymorphic columns (morph name: snippetable_bss)
            $table->string('snippetable_bss_type');
            $table->unsignedBigInteger('snippetable_bss_id');

            // Display order of components on the owning model's page
            $table->integer('sort_order_bss')->default(0);

            // Audit columns
            $table->unsignedBigInteger('created_user_id_bss')->nullable();
            $table->unsignedBigInteger('deleted_user_id_bss')->nullable();

            // Timestamps with _bss suffix
            $table->timestamp('created_at_bss')->nullable();
            $table->timestamp('updated_at_bss')->nullable();
            $table->softDeletes('deleted_at_bss');

            // Index for the polymorphic side
            $table->index(
                ['snippetable_bss_type', 'snippetable_bss_id'],
                'bss_snippetable_index'
            );

            // Prevent attaching the same component to the same model twice
            $table->unique(
                ['id_bsc_bss', 'snippetable_bss_type', 'snippetable_bss_id'],
                'bss_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(TableName::snippetable());
    }
};
