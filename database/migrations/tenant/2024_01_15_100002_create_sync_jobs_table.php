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
        Schema::connection('tenant')->create('sync_jobs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('job_type'); // employee_sync, project_sync, etc.
            $table->string('source_provider'); // factorial, odoo
            $table->string('target_provider'); // factorial, odoo
            $table->foreignUuid('mapping_id')->nullable()->constrained('entity_mappings')->nullOnDelete();
            $table->enum('direction', ['pull', 'push', 'bidirectional']);
            $table->json('filters')->nullable(); // sync filters
            $table->enum('status', ['pending', 'running', 'completed', 'failed', 'cancelled'])->default('pending');
            $table->integer('total_records')->default(0);
            $table->integer('processed_records')->default(0);
            $table->integer('created_records')->default(0);
            $table->integer('updated_records')->default(0);
            $table->integer('skipped_records')->default(0);
            $table->integer('error_records')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->string('error_message')->nullable();
            $table->json('metadata')->nullable(); // additional job metadata
            $table->string('triggered_by'); // user_id, system, schedule, webhook
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->index('status');
            $table->index(['job_type', 'status']);
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection('tenant')->dropIfExists('sync_jobs');
    }
};
