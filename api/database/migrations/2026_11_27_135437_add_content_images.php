<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * AI images live in their own table so list queries on `contents` never carry image bytes.
     * Rows are immutable: a new image is a new row, and history rows point at the one that was submitted.
     */
    public function up(): void
    {
        Schema::create('content_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('content_id')->constrained('contents')->cascadeOnDelete();
            // Base64: bytea through PDO's string binding is unreliable; ~33% larger, simple and safe.
            $table->text('data');
            $table->string('mime', 32);
            $table->text('prompt')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('content_id');
        });

        Schema::table('contents', function (Blueprint $table) {
            $table->foreignId('image_id')->nullable()->constrained('content_images')->nullOnDelete();
        });

        Schema::table('content_transitions', function (Blueprint $table) {
            $table->foreignId('image_id')->nullable()->constrained('content_images')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('content_transitions', fn (Blueprint $table) => $table->dropConstrainedForeignId('image_id'));
        Schema::table('contents', fn (Blueprint $table) => $table->dropConstrainedForeignId('image_id'));
        Schema::dropIfExists('content_images');
    }
};
