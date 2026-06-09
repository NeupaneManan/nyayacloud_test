<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // ── In-app notifications ──────────────────────────────────────────────
        Schema::create('notifications', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('type', 100);                     // case_updated, hearing_reminder …
            $table->string('title', 200);
            $table->text('body')->nullable();
            $table->string('model_type', 100)->nullable();   // polymorphic link
            $table->uuid('model_id')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['tenant_id', 'user_id']);
            $table->index('read_at');
        });

        // ── Internal team messages (per case thread) ──────────────────────────
        Schema::create('messages', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignUuid('sender_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('receiver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('case_id')->nullable()->constrained('cases')->nullOnDelete();
            $table->text('body');
            $table->boolean('is_read')->default(false);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['tenant_id', 'case_id']);
            $table->index(['sender_id', 'receiver_id']);
        });

        // ── Per-case activity feed (timeline) ─────────────────────────────────
        Schema::create('activity_feeds', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignUuid('case_id')->constrained('cases')->cascadeOnDelete();
            $table->foreignUuid('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 100);                   // case_opened, document_uploaded …
            $table->text('description')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['tenant_id', 'case_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_feeds');
        Schema::dropIfExists('messages');
        Schema::dropIfExists('notifications');
    }
};