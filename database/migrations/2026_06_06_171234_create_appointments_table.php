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
        WHERE typname = 'appointment_status'
    ) THEN
        CREATE TYPE appointment_status AS ENUM (
            'scheduled',
            'confirmed',
            'completed',
            'cancelled',
            'no_show'
        );
    END IF;
END $$;
");

        Schema::create('appointments', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignUuid('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignUuid('lawyer_id')->constrained('users')->restrictOnDelete();
            $table->foreignUuid('case_id')->nullable()->constrained('cases')->nullOnDelete();
            $table->string('title', 200);
            $table->timestamp('scheduled_at');
            $table->integer('duration_min')->default(30);
            $table->string('location', 200)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'client_id']);
            $table->index(['tenant_id', 'lawyer_id']);
        });

        DB::statement("ALTER TABLE appointments ADD COLUMN status appointment_status NOT NULL DEFAULT 'scheduled'");
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
        DB::statement('DROP TYPE IF EXISTS appointment_status');
    }
};