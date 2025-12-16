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
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();

            // Tenant context (nullable to support pre-tenant bootstrap events)
            $table->uuid('company_id')->nullable();
            $table->uuid('branch_id')->nullable();
            $table->uuid('department_id')->nullable();

            // Actor and target
            $table->uuid('actor_id')->nullable();
            $table->string('actor_type')->nullable(); // e.g., App\Models\User
            $table->string('event'); // e.g., auth.login, auth.logout, role.assigned
            $table->uuid('auditable_id')->nullable();
            $table->string('auditable_type')->nullable(); // e.g., App\Models\User

            // Request metadata
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->string('request_id')->nullable();
            $table->json('metadata')->nullable();

            $table->timestamp('occurred_at')->useCurrent();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'occurred_at']);
            $table->index(['event', 'occurred_at']);
            $table->index(['actor_id', 'occurred_at']);

            $table->foreign('company_id')->references('id')->on('companies');
            $table->foreign('branch_id')->references('id')->on('branches');
            $table->foreign('department_id')->references('id')->on('departments');
            $table->foreign('actor_id')->references('id')->on('users');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
