<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tunnel_configs', function (Blueprint $table): void {
            $table->id();
            $table->string('label');
            $table->string('domain');
            $table->string('tunnel_uuid');
            $table->string('credentials_path');
            $table->foreignId('active_project_id')
                ->nullable()
                ->constrained('projects')
                ->nullOnDelete();
            $table->boolean('is_active')->default(false);
            $table->unsignedInteger('pid')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tunnel_configs');
    }
};
