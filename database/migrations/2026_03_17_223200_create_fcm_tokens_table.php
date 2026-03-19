<?php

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
        Schema::create('fcm_tokens', function (Blueprint $blueprint) {
            $blueprint->id();
            $blueprint->foreignId('app_id')->constrained('apps')->onDelete('cascade');
            // Reducimos longitudes para SQL Server (900 bytes limit for index keys)
            // user_email (100 chars = 200 bytes) + token (200 chars = 400 bytes) + app_id (8 bytes) = ~608 bytes
            $blueprint->string('user_email', 100);
            $blueprint->string('token', 255);
            $blueprint->unique(['app_id', 'user_email', 'token'], 'unique_token_per_app_user');
            $blueprint->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fcm_tokens');
    }
};
