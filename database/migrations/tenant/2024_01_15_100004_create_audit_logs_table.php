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
        Schema::connection('tenant')->create('audit_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('event_type'); // entity_created, entity_updated, entity_deleted, sync_started, etc.
            $table->string('entity_type')->nullable(); // employee, project, sync_job
            $table->string('entity_id')->nullable();
            $table->enum('actor_type', ['user', 'system', 'api_key', 'sync_job']);
            $table->string('actor_id');
            $table->enum('action', ['create', 'update', 'delete', 'sync', 'login', 'logout', 'view']);
            $table->json('payload')->nullable(); // before/after data
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->string('correlation_id', 64)->nullable(); // for request tracing
            $table->timestamp('created_at')->useCurrent();

            $table->index(['entity_type', 'entity_id']);
            $table->index('actor_id');
            $table->index('correlation_id');
            $table->index('created_at');
            $table->index(['event_type', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection('tenant')->dropIfExists('audit_logs');
    }
};
