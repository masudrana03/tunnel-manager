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
        Schema::create('mysql_connections', function (Blueprint $table): void {
            $table->id();
            $table->string('host')->default('127.0.0.1');
            $table->unsignedSmallInteger('port')->default(3306);
            $table->string('username', 64)->default('root');
            $table->text('password')->default('');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mysql_connections');
    }
};
