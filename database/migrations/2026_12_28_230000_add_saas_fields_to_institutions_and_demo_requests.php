<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('institutions')) {
            Schema::table('institutions', function (Blueprint $table) {
                if (! Schema::hasColumn('institutions', 'plan_type')) {
                    $table->string('plan_type', 32)->default('pilot')->after('currency_code');
                }
                if (! Schema::hasColumn('institutions', 'monthly_fee')) {
                    $table->decimal('monthly_fee', 10, 2)->default(29.00)->after('plan_type');
                }
            });
        }

        if (Schema::hasTable('demo_requests')) {
            Schema::table('demo_requests', function (Blueprint $table) {
                if (! Schema::hasColumn('demo_requests', 'status')) {
                    $table->string('status', 24)->default('new')->after('students_count')->index();
                }
                if (! Schema::hasColumn('demo_requests', 'notes')) {
                    $table->text('notes')->nullable()->after('status');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('institutions')) {
            Schema::table('institutions', function (Blueprint $table) {
                if (Schema::hasColumn('institutions', 'monthly_fee')) {
                    $table->dropColumn('monthly_fee');
                }
                if (Schema::hasColumn('institutions', 'plan_type')) {
                    $table->dropColumn('plan_type');
                }
            });
        }

        if (Schema::hasTable('demo_requests')) {
            Schema::table('demo_requests', function (Blueprint $table) {
                if (Schema::hasColumn('demo_requests', 'notes')) {
                    $table->dropColumn('notes');
                }
                if (Schema::hasColumn('demo_requests', 'status')) {
                    $table->dropColumn('status');
                }
            });
        }
    }
};
