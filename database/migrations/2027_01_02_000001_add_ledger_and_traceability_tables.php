<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Upgrade wallet_transactions to a strict append-only ledger
        Schema::table('wallet_transactions', function (Blueprint $table) {
            if (! Schema::hasColumn('wallet_transactions', 'balance_before')) {
                $table->decimal('balance_before', 10, 2)->nullable()->after('type');
            }
            if (! Schema::hasColumn('wallet_transactions', 'actor_id')) {
                $table->unsignedBigInteger('actor_id')->nullable()->after('guardian_id');
            }
            if (! Schema::hasColumn('wallet_transactions', 'request_id')) {
                $table->string('request_id', 64)->nullable()->index()->after('note');
            }
            if (! Schema::hasColumn('wallet_transactions', 'idempotency_key')) {
                $table->string('idempotency_key', 120)->nullable()->unique()->after('request_id');
            }
        });

        // 2. Add delivery actor, timestamp & request_id to orders
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'delivered_by')) {
                $table->unsignedBigInteger('delivered_by')->nullable()->after('cashier_id');
            }
            if (! Schema::hasColumn('orders', 'delivered_at')) {
                $table->timestamp('delivered_at')->nullable()->after('delivered_by');
            }
            if (! Schema::hasColumn('orders', 'request_id')) {
                $table->string('request_id', 64)->nullable()->index()->after('channel');
            }
        });

        // 3. Order status transition history (who changed what and when)
        if (! Schema::hasTable('order_status_events')) {
            Schema::create('order_status_events', function (Blueprint $table) {
                $table->id();
                $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
                $table->string('from_status', 32)->nullable();
                $table->string('to_status', 32);
                $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('note', 180)->nullable();
                $table->string('request_id', 64)->nullable()->index();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['order_id', 'created_at']);
            });
        }

        // 4. General immutable administrative audit log
        if (! Schema::hasTable('audit_logs')) {
            Schema::create('audit_logs', function (Blueprint $table) {
                $table->id();
                $table->string('institution_id', 64)->default('demo-school')->index();
                $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('action', 64)->index();
                $table->string('entity_type', 48);
                $table->string('entity_id', 64)->nullable();
                $table->json('before_state')->nullable();
                $table->json('after_state')->nullable();
                $table->string('request_id', 64)->nullable()->index();
                $table->string('ip_address', 64)->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['institution_id', 'created_at']);
            });
        }

        // 5. Reconcile existing student balances so SUM(wallet_transactions.amount) === available_balance
        $now = now();
        $students = DB::table('users')->where('role', 'student')->get();
        foreach ($students as $student) {
            $ledgerSum = round((float) DB::table('wallet_transactions')
                ->where('student_id', $student->id)
                ->sum('amount'), 2);
            $currentBalance = round((float) ($student->available_balance ?? 0), 2);
            $diff = round($currentBalance - $ledgerSum, 2);

            if (abs($diff) >= 0.01) {
                DB::table('wallet_transactions')->insert([
                    'institution_id' => $student->institution_id ?: 'demo-school',
                    'student_id' => $student->id,
                    'student_name' => $student->name,
                    'guardian_id' => $student->guardian_id,
                    'actor_id' => null,
                    'type' => 'opening_balance',
                    'balance_before' => $ledgerSum,
                    'amount' => $diff,
                    'balance_after' => $currentBalance,
                    'currency_code' => 'USD',
                    'note' => 'Ajuste inicial de migración a libro contable',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('order_status_events');
    }
};
