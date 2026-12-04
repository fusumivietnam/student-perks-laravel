<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_settings', function (Blueprint $table): void {
            $table->unsignedBigInteger('id')->primary();
            $table->string('site_name', 100);
            $table->string('short_name', 8);
            $table->string('hero_eyebrow', 120);
            $table->string('hero_title', 160);
            $table->string('hero_description', 500);
            $table->string('hero_cta', 50);
            $table->string('seo_title', 160);
            $table->string('seo_description', 320);
            $table->string('footer_description', 500);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_settings');
    }
};
