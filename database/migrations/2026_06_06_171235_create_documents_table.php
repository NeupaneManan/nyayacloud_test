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
        SELECT 1 FROM pg_type WHERE typname = 'doc_category'
    ) THEN
        CREATE TYPE doc_category AS ENUM (
            'pleading',
            'evidence',
            'court_order',
            'correspondence',
            'contract',
            'identity',
            'other'
        );
    END IF;
END $$;
");

        DB::statement("
DO $$
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM pg_type WHERE typname = 'doc_permission'
    ) THEN
        CREATE TYPE doc_permission AS ENUM (
            'view',
            'download',
            'edit'
        );
    END IF;
END $$;
");

        Schema::create('documents', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignUuid('case_id')->nullable()->constrained('cases')->nullOnDelete();
            $table->foreignUuid('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->string('name', 200);
            $table->string('file_path', 500);
            $table->string('file_type', 50)->nullable();     // pdf, docx, jpg …
            $table->bigInteger('file_size')->nullable();     // bytes
            $table->boolean('is_evidence')->default(false);
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'case_id']);
        });

        DB::statement("ALTER TABLE documents ADD COLUMN category doc_category NOT NULL DEFAULT 'other'");

        // ── Per-document access control ───────────────────────────────────────
        Schema::create('document_access', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->foreignUuid('document_id')->constrained('documents')->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('granted_at')->useCurrent();

            $table->unique(['document_id', 'user_id']);
        });

        DB::statement("ALTER TABLE document_access ADD COLUMN permission doc_permission NOT NULL DEFAULT 'view'");
    }

    public function down(): void
    {
        Schema::dropIfExists('document_access');
        Schema::dropIfExists('documents');
        DB::statement('DROP TYPE IF EXISTS doc_permission');
        DB::statement('DROP TYPE IF EXISTS doc_category');
    }
};