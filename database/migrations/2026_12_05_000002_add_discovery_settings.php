<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_settings', function (Blueprint $table): void {
            $table->boolean('indexing_enabled')->default(true);
            $table->boolean('block_ai_training')->default(false);
            $table->string('google_verification', 255)->nullable();
            $table->string('bing_verification', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('site_settings', function (Blueprint $table): void {
            $table->dropColumn(['indexing_enabled', 'block_ai_training', 'google_verification', 'bing_verification']);
        });
    }
};
