<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations for tenant database.
     */
    public function up(): void
    {
        Schema::connection('tenant')->create('entity_mappings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('source_type'); // e.g., factorial_employee
            $table->string('target_type'); // e.g., odoo_hr_employee
            $table->enum('direction', ['pull', 'push', 'bidirectional'])->default('bidirectional');
            $table->json('field_mappings'); // mapping configuration
            $table->string('matching_key')->default('external_id'); // how to match entities
            $table->json('matching_options')->nullable(); // additional matching criteria
            $table->integer('version')->default(1);
            $table->enum('status', ['draft', 'active', 'archived'])->default('draft');
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->softDeletes();

            $table->index(['source_type', 'target_type']);
            $table->index('status');
            $table->unique(['source_type', 'target_type', 'deleted_at'], 'unique_mapping');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection('tenant')->dropIfExists('entity_mappings');
    }
};
