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
        SELECT 1 FROM pg_type WHERE typname = 'gender_type'
    ) THEN
        CREATE TYPE gender_type AS ENUM ('male', 'female', 'other');
    END IF;
END $$;
");

DB::statement("
DO $$
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM pg_type WHERE typname = 'language_pref'
    ) THEN
        CREATE TYPE language_pref AS ENUM ('en', 'ne');
    END IF;
END $$;
");
        Schema::create('clients', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignUuid('user_id')->nullable()->constrained('users')->nullOnDelete(); // portal login
            $table->string('full_name', 150);
            $table->string('email', 150)->nullable();
            $table->string('phone', 20);
            $table->text('address')->nullable();
            $table->string('citizenship_no', 50)->nullable();
            $table->date('dob')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('tenant_id');
        });

        DB::statement("ALTER TABLE clients ADD COLUMN gender gender_type NULL");
        DB::statement("ALTER TABLE clients ADD COLUMN language_pref language_pref NOT NULL DEFAULT 'en'");
    }

    public function down(): void
    {
        Schema::dropIfExists('clients');
        DB::statement('DROP TYPE IF EXISTS gender_type');
        DB::statement('DROP TYPE IF EXISTS language_pref');
    }
};