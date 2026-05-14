<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Drop the single-value CHECK constraint, then convert the column to jsonb array.
        DB::statement('ALTER TABLE projects DROP CONSTRAINT IF EXISTS projects_type_check');
        DB::statement("ALTER TABLE projects ALTER COLUMN type TYPE jsonb USING CASE WHEN type IS NULL OR type = '' THEN '[]'::jsonb ELSE jsonb_build_array(type) END");
        DB::statement("ALTER TABLE projects ALTER COLUMN type SET DEFAULT '[]'::jsonb");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE projects ALTER COLUMN type DROP DEFAULT");
        DB::statement("ALTER TABLE projects ALTER COLUMN type TYPE varchar(100) USING COALESCE(type->>0, NULL)");
        DB::statement("ALTER TABLE projects ADD CONSTRAINT projects_type_check CHECK (type IN ('web_app','mobile_app','website','design','marketing','infra','other'))");
    }
};
