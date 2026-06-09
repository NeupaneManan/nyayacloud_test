<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // ── Pivot: lawyers assigned to a case ─────────────────────────────────
        Schema::create('case_lawyers', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->foreignUuid('case_id')->constrained('cases')->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('role', 50)->nullable();         // lead, junior, consultant
            $table->timestamp('assigned_at')->useCurrent();

            $table->unique(['case_id', 'user_id']);          // no duplicate assignments
            $table->index('case_id');
        });

        // ── Internal notes per case ───────────────────────────────────────────
        Schema::create('case_notes', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignUuid('case_id')->constrained('cases')->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained('users')->restrictOnDelete();
            $table->text('note');
            $table->boolean('is_private')->default(false);  // hidden from client portal
            $table->timestamps();

            $table->index(['tenant_id', 'case_id']);
        });

    DB::statement("
DO $$
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM pg_type
        WHERE typname = 'task_status'
    ) THEN
        CREATE TYPE task_status AS ENUM (
            'pending',
            'in_progress',
            'completed',
            'cancelled'
        );
    END IF;
END $$;
");

        Schema::create('case_tasks', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignUuid('case_id')->constrained('cases')->cascadeOnDelete();
            $table->foreignUuid('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->date('due_date')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'case_id']);
        });

        DB::statement("ALTER TABLE case_tasks ADD COLUMN status task_status NOT NULL DEFAULT 'pending'");

        // ── Precedences / past rulings ────────────────────────────────────────
        Schema::create('precedences', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignUuid('case_id')->constrained('cases')->cascadeOnDelete();
            $table->string('title', 200);
            $table->string('court', 150)->nullable();
            $table->date('ruling_date')->nullable();
            $table->text('summary')->nullable();
            $table->string('source_url', 500)->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'case_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('precedences');
        Schema::dropIfExists('case_tasks');
        DB::statement('DROP TYPE IF EXISTS task_status');
        Schema::dropIfExists('case_notes');
        Schema::dropIfExists('case_lawyers');
    }
};