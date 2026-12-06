<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['brands', 'categories'] as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->string('seo_title')->nullable();
                $table->string('seo_description', 320)->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['brands', 'categories'] as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->dropColumn(['seo_title', 'seo_description']);
            });
        }
    }
};
