<?php

use Binod\BootstrapSnippet\Support\TableName;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Creates the SnippetLayout table: bsnippet_layout_bsl
 *
 * All column names carry the _bsl suffix (abbreviation for the table).
 * FK from bsnippet_component_bsc is named id_bsc_bsl
 * (primary key of bsc stored in bsl).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create(TableName::layout(), function (Blueprint $table) {
            $table->bigIncrements('id_bsl');

            // FK → bsnippet_component_bsc.id_bsc
            $table->unsignedBigInteger('id_bsc_bsl');
            $table->foreign('id_bsc_bsl')
                ->references('id_bsc')
                ->on(TableName::component())
                ->cascadeOnDelete();

            $table->string('section_key_bsl');
            $table->string('section_name_bsl');
            $table->string('section_category_bsl')->nullable();
            $table->integer('sort_order_bsl')->default(0);

            // container | container-fluid
            $table->string('layout_type_bsl')->default('container');

            $table->json('config_bsl')->nullable();
            $table->longText('custom_html_bsl')->nullable();

            // Audit columns
            $table->unsignedBigInteger('created_user_id_bsl')->nullable();
            $table->unsignedBigInteger('deleted_user_id_bsl')->nullable();

            // Timestamps with _bsl suffix
            $table->timestamp('created_at_bsl')->nullable();
            $table->timestamp('updated_at_bsl')->nullable();
            $table->softDeletes('deleted_at_bsl');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(TableName::layout());
    }
};
