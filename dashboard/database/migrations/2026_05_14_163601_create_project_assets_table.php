<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_assets', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('project_id')->constrained('projects')->cascadeOnDelete();
            $table->string('kind', 50);
            $table->string('filename');
            $table->string('mime_type', 150)->nullable();
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->text('minio_key');
            $table->text('public_url')->nullable();
            $table->text('caption')->nullable();
            $table->string('uploaded_by_role', 120)->nullable();
            $table->jsonb('metadata')->nullable();
            $table->timestamps();

            $table->index('project_id', 'idx_project_assets_project');
            $table->index('kind', 'idx_project_assets_kind');
        });

        DB::statement("ALTER TABLE project_assets ALTER COLUMN id SET DEFAULT gen_random_uuid()");
        DB::statement("ALTER TABLE project_assets ADD CONSTRAINT project_assets_kind_check CHECK (kind IN ('screenshot','design','logo','wireframe','mockup','social','video','document','generated_image','other'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('project_assets');
    }
};
