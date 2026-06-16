<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations for tenant database.
     * Learning cache stores aggregated metrics for adaptive behavior.
     */
    public function up(): void
    {
        Schema::connection('tenant')->create('learning_cache', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('cache_type'); // rate_limit, error_pattern, sync_timing
            $table->string('cache_key');
            $table->json('data');
            $table->integer('hit_count')->default(0);
            $table->timestamp('last_accessed_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->unique(['cache_type', 'cache_key']);
            $table->index('expires_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection('tenant')->dropIfExists('learning_cache');
    }
};
