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
        Schema::connection('tenant')->create('sync_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('sync_job_id')->constrained('sync_jobs')->cascadeOnDelete();
            $table->string('entity_type'); // employee, project, task
            $table->string('source_id'); // ID from source system
            $table->string('target_id')->nullable(); // ID in target system (after sync)
            $table->enum('operation', ['create', 'update', 'skip', 'error', 'delete']);
            $table->enum('status', ['success', 'failed', 'skipped', 'conflict']);
            $table->string('fingerprint', 64)->unique(); // idempotency fingerprint
            $table->json('source_data')->nullable();
            $table->json('transformed_data')->nullable();
            $table->json('target_data')->nullable();
            $table->string('error_message')->nullable();
            $table->json('error_details')->nullable();
            $table->timestamp('processed_at')->useCurrent();

            $table->index('sync_job_id');
            $table->index(['entity_type', 'source_id']);
            $table->index('fingerprint');
            $table->index('status');
            $table->index('processed_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection('tenant')->dropIfExists('sync_logs');
    }
};
