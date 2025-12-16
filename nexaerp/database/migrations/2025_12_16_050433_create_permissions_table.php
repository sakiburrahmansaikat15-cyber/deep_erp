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
        Schema::create('permissions', function (Blueprint $table) {
            $table->uuid('id')->primary();

            // Optional hierarchy/grouping for scalable permission trees
            $table->uuid('parent_id')->nullable();
            $table->string('group')->nullable(); // e.g., "hr", "finance", "inventory"

            $table->string('name');
            $table->string('slug')->unique(); // e.g., "users.create", "invoices.approve"
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);

            $table->timestamps();
            $table->softDeletes();

            $table->index(['group', 'is_active']);
            $table->foreign('parent_id')->references('id')->on('permissions');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('permissions');
    }
};
