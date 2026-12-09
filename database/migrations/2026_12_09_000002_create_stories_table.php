<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('type', 40)->default('Anime');
            $table->string('aura', 40)->default('high-energy');
            $table->json('genres')->nullable();
            $table->unsignedSmallInteger('episodes')->default(12);
            $table->decimal('score', 3, 1)->default(8.5);
            $table->text('synopsis');
            $table->string('external_url')->nullable();

            // File Storage: Public Disk (poster image)
            $table->string('poster_path');
            $table->string('poster_original_name')->nullable();
            $table->string('poster_mime', 100)->nullable();
            $table->unsignedBigInteger('poster_size')->default(0);

            // File Storage: Private Local Disk (optional synopsis/episode guide document)
            $table->string('attachment_path')->nullable();
            $table->string('attachment_original_name')->nullable();
            $table->string('attachment_mime', 100)->nullable();
            $table->unsignedBigInteger('attachment_size')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stories');
    }
};
