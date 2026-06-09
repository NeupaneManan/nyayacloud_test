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
        WHERE typname = 'case_status'
    ) THEN
        CREATE TYPE case_status AS ENUM (
            'open',
            'in_progress',
            'adjourned',
            'closed',
            'dismissed'
        );
    END IF;
END $$;
");
DB::statement("
DO $$
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM pg_type
        WHERE typname = 'case_priority'
    ) THEN
        CREATE TYPE case_priority AS ENUM (
            'low',
            'medium',
            'high',
            'urgent'
        );
    END IF;
END $$;
");

        Schema::create('cases', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('case_number', 50)->unique();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->string('case_type', 100);                            // civil, criminal, family, corporate …
            $table->foreignUuid('client_id')->constrained('clients')->restrictOnDelete();
            $table->foreignUuid('lead_lawyer_id')->constrained('users')->restrictOnDelete();
            $table->string('court_name', 150)->nullable();
            $table->string('court_case_no', 100)->nullable();
            $table->string('opposing_party', 150)->nullable();
            $table->date('filed_date')->nullable();
            $table->date('closed_date')->nullable();
            $table->timestamps();

            $table->index('tenant_id');
            $table->index('client_id');
            $table->index('lead_lawyer_id');
        });

        // PostgreSQL enum columns added via raw statement
        DB::statement("ALTER TABLE cases ADD COLUMN status case_status NOT NULL DEFAULT 'open'");
        DB::statement("ALTER TABLE cases ADD COLUMN priority case_priority NOT NULL DEFAULT 'medium'");
        DB::statement("ALTER TABLE cases ADD COLUMN language language_pref NOT NULL DEFAULT 'en'");
    }

    public function down(): void
    {
        Schema::dropIfExists('cases');
        DB::statement('DROP TYPE IF EXISTS case_status');
        DB::statement('DROP TYPE IF EXISTS case_priority');
    }
};