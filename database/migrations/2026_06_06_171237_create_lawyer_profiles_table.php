<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lawyer_profiles', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignUuid('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('bar_number', 100)->nullable();          // Nepal Bar Council registration
            $table->string('specialization', 200)->nullable();      // civil, criminal, family …
            $table->integer('experience_years')->default(0);
            $table->text('bio')->nullable();
            $table->string('education', 300)->nullable();
            $table->string('linkedin_url', 300)->nullable();
            $table->boolean('is_available')->default(true);
            $table->timestamps();

            $table->index('tenant_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lawyer_profiles');
    }
};