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
        Schema::connection('tenant')->create('circuit_breakers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('provider_type'); // factorial, odoo
            $table->string('circuit_name'); // e.g., factorial_api, odoo_xmlrpc
            $table->enum('state', ['closed', 'open', 'half_open'])->default('closed');
            $table->integer('failure_count')->default(0);
            $table->integer('success_count')->default(0);
            $table->timestamp('last_failure_at')->nullable();
            $table->string('last_error')->nullable();
            $table->timestamp('opened_at')->nullable();
            $table->integer('failure_threshold')->default(5);
            $table->integer('recovery_timeout')->default(60); // seconds
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->unique(['provider_type', 'circuit_name']);
            $table->index('state');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection('tenant')->dropIfExists('circuit_breakers');
    }
};
