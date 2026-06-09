<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->string('name', 150);
            $table->string('slug', 100)->unique();
            $table->string('email', 150)->unique();
            $table->string('phone', 20);
            $table->text('address');
            $table->string('logo_path', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('plan', 50)->default('basic'); // basic | pro | enterprise
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};