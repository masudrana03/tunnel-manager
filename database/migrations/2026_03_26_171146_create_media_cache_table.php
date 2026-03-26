<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('media_cache', function (Blueprint $table) {
            $table->id();
            $table->string('path')->unique();
            $table->string('filename');
            $table->string('directory');
            $table->string('type'); // image, video
            $table->string('extension');
            $table->integer('size');
            $table->integer('width')->nullable();
            $table->integer('height')->nullable();
            $table->timestamp('taken_at')->nullable();
            $table->json('exif')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('media_cache');
    }
};
