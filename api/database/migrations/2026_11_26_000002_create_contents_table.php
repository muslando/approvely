<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->string('title', 200);
            $table->string('type');
            $table->text('brief')->nullable();
            $table->text('body')->nullable();
            $table->string('tone')->nullable();
            $table->string('status')->default('draft');
            $table->date('due_date');
            $table->foreignId('assignee_id')->constrained('users')->restrictOnDelete();
            $table->unsignedInteger('version')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index(['customer_id', 'status']);
            $table->index(['assignee_id', 'status']);
        });

        DB::statement("ALTER TABLE contents ADD CONSTRAINT contents_status_check CHECK (status IN ('draft','in_review','revision_requested','approved','published'))");
        DB::statement("ALTER TABLE contents ADD CONSTRAINT contents_type_check CHECK (type IN ('instagram','blog','email','banner','video_script'))");
        // "Gecikmiş" sorguları yalnız yayına çıkmamış içeriklere bakar.
        DB::statement("CREATE INDEX contents_open_due_idx ON contents (due_date) WHERE status <> 'published'");

        Schema::create('content_transitions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('content_id')->constrained('contents')->cascadeOnDelete();
            $table->string('from_status')->nullable();
            $table->string('to_status');
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->text('note')->nullable();
            $table->text('body_snapshot')->nullable();
            $table->unsignedInteger('version')->default(0);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['content_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_transitions');
        Schema::dropIfExists('contents');
    }
};
