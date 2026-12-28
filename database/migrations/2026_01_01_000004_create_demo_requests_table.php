<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('demo_requests')) {
            Schema::create('demo_requests', function (Blueprint $table) {
                $table->id();
                $table->string('school_name', 140);
                $table->string('contact_name', 120);
                $table->string('contact_role', 40)->default('concesionario');
                $table->string('contact_info', 140);
                $table->unsignedInteger('students_count')->nullable();
                $table->string('ip_address', 64)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('demo_requests');
    }
};
