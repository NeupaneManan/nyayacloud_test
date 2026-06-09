<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('case_status_histories', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignUuid('case_id')->constrained('cases')->cascadeOnDelete();
            $table->foreignUuid('changed_by')->constrained('users')->restrictOnDelete();
            // Using varchar here because the enum type case_status already exists
            $table->string('from_status', 50)->nullable();          // null on first creation
            $table->string('to_status', 50);
            $table->text('reason')->nullable();
            $table->timestamp('changed_at')->useCurrent();

            $table->index(['tenant_id', 'case_id']);
            $table->index('changed_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('case_status_histories');
    }
};