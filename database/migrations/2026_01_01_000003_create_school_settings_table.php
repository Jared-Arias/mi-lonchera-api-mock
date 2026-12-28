<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('school_settings')) {
            Schema::create('school_settings', function (Blueprint $table) {
                $table->string('institution_id')->primary();
                $table->json('recess_slots')->nullable();
                $table->json('blocked_items')->nullable();
                $table->string('announcement_title')->nullable();
                $table->text('announcement_body')->nullable();
                $table->boolean('announcement_active')->default(false);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('school_settings');
    }
};
