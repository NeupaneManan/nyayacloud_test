<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
       DB::statement("
DO $$
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM pg_type
        WHERE typname = 'hearing_status'
    ) THEN
        CREATE TYPE hearing_status AS ENUM (
            'scheduled',
            'held',
            'adjourned',
            'cancelled'
        );
    END IF;
END $$;
");

        // ── Court hearings ────────────────────────────────────────────────────
        Schema::create('hearings', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignUuid('case_id')->constrained('cases')->cascadeOnDelete();
            $table->string('title', 200);
            $table->string('court_name', 150);
            $table->timestamp('hearing_date');
            $table->string('judge_name', 100)->nullable();
            $table->text('result')->nullable();
            $table->date('next_date')->nullable();
            $table->foreignUuid('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['tenant_id', 'case_id']);
            $table->index('hearing_date');
        });

        DB::statement("ALTER TABLE hearings ADD COLUMN status hearing_status NOT NULL DEFAULT 'scheduled'");

        // ── Legal deadlines ───────────────────────────────────────────────────
        Schema::create('deadlines', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignUuid('case_id')->constrained('cases')->cascadeOnDelete();
            $table->string('title', 200);
            $table->timestamp('due_at');
            $table->foreignUuid('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_completed')->default(false);
            $table->timestamp('reminder_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'case_id']);
            $table->index('due_at');
        });

        // ── Google Calendar sync log ──────────────────────────────────────────
        Schema::create('calendar_syncs', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('google_event_id', 200)->nullable();
            $table->string('model_type', 100);   // App\Models\Hearing | App\Models\Deadline
            $table->uuid('model_id');
            $table->timestamp('synced_at')->useCurrent();

            $table->index(['model_type', 'model_id']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calendar_syncs');
        Schema::dropIfExists('deadlines');
        Schema::dropIfExists('hearings');
        DB::statement('DROP TYPE IF EXISTS hearing_status');
    }
};