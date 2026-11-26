<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const OLD = "'instagram','blog','email','banner','video_script'";

    private const NEW = "'instagram','facebook','linkedin','x','tiktok','youtube','blog','email','banner','video_script'";

    public function up(): void
    {
        DB::statement('ALTER TABLE contents DROP CONSTRAINT contents_type_check');
        DB::statement('ALTER TABLE contents ADD CONSTRAINT contents_type_check CHECK (type IN ('.self::NEW.'))');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE contents DROP CONSTRAINT contents_type_check');
        DB::statement('ALTER TABLE contents ADD CONSTRAINT contents_type_check CHECK (type IN ('.self::OLD.'))');
    }
};
