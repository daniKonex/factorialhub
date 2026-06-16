<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::connection('platform')->create('provider_configs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('provider_type'); // factorial, odoo, etc.
            $table->string('provider_name'); // human readable
            $table->json('credentials'); // encrypted connection details
            $table->json('settings')->nullable(); // provider-specific settings
            $table->enum('status', ['active', 'inactive', 'error'])->default('active');
            $table->timestamp('last_connected_at')->nullable();
            $table->string('last_error')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->softDeletes();

            $table->index(['tenant_id', 'provider_type']);
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection('platform')->dropIfExists('provider_configs');
    }
};
