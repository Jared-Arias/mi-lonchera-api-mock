<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->unique()->nullable()->after('name');
            $table->string('role')->default('student')->after('email');
            $table->string('institution_id')->default('demo-school')->after('role');
            $table->string('institution_name')->default('Colegio Mi Lonchera')->after('institution_id');
            $table->string('course')->nullable()->after('institution_name');
            $table->string('parallel')->nullable()->after('course');
            $table->string('shift')->nullable()->after('parallel');
            $table->string('purchase_status')->default('enabled')->after('shift');
            $table->decimal('daily_limit', 10, 2)->default(12.00)->after('purchase_status');
            $table->decimal('available_balance', 10, 2)->default(18.50)->after('daily_limit');
            $table->json('restrictions')->nullable()->after('available_balance');
            $table->json('allowed_slots')->nullable()->after('restrictions');
            $table->decimal('low_balance_threshold', 10, 2)->default(5.00)->after('allowed_slots');
            $table->boolean('notify_on_purchase')->default(true)->after('low_balance_threshold');
            $table->unsignedBigInteger('guardian_id')->nullable()->after('notify_on_purchase');
            $table->string('api_token', 80)->unique()->nullable()->after('remember_token');
        });

        Schema::create('bars', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('name');
            $table->string('currency_code', 3)->default('USD');
            $table->boolean('is_open')->default(true);
            $table->string('next_pickup_slot_label')->default('Recreo 10:30');
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('bar_id')->default('bar-central');
            $table->string('category');
            $table->string('name');
            $table->string('subtitle')->nullable();
            $table->decimal('price', 10, 2);
            $table->string('currency_code', 3)->default('USD');
            $table->string('image_url')->nullable();
            $table->boolean('is_suggested')->default(false);
            $table->boolean('is_featured_combo')->default(false);
            $table->boolean('is_available')->default(true);
            $table->json('tags')->nullable();
            $table->integer('preparation_minutes')->default(5);
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('bar_id')->default('bar-central');
            $table->string('bar_name')->default('Bar central');
            $table->unsignedBigInteger('student_id')->nullable();
            $table->string('student_name')->default('Estudiante');
            $table->string('status')->default('ready');
            $table->decimal('total_amount', 10, 2)->default(0);
            $table->string('currency_code', 3)->default('USD');
            $table->integer('total_quantity')->default(0);
            $table->string('payment_method')->default('cash');
            $table->string('pickup_slot')->default('asap');
            $table->string('pickup_label')->default('Lo antes posible');
            $table->string('qr_token')->unique();
            $table->string('channel')->default('app');
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('product_id');
            $table->string('product_name');
            $table->decimal('unit_price', 10, 2);
            $table->integer('quantity');
            $table->decimal('subtotal', 10, 2);
            $table->timestamps();
        });

        Schema::create('wallet_transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('student_id');
            $table->string('student_name');
            $table->unsignedBigInteger('guardian_id')->nullable();
            $table->string('type')->default('topup');
            $table->decimal('amount', 10, 2);
            $table->string('currency_code', 3)->default('USD');
            $table->string('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallet_transactions');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('products');
        Schema::dropIfExists('bars');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'username',
                'role',
                'institution_id',
                'institution_name',
                'course',
                'parallel',
                'shift',
                'purchase_status',
                'daily_limit',
                'available_balance',
                'restrictions',
                'guardian_id',
                'api_token',
            ]);
        });
    }
};
