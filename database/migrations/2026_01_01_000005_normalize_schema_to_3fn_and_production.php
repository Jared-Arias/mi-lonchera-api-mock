<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Institutions (multi-tenant root — removes transitive institution_id -> institution_name)
        if (! Schema::hasTable('institutions')) {
            Schema::create('institutions', function (Blueprint $table) {
                $table->string('id', 64)->primary();
                $table->string('name', 160);
                $table->string('ruc', 32)->nullable();
                $table->string('address', 255)->nullable();
                $table->string('currency_code', 3)->default('USD');
                $table->boolean('is_active')->default(true);
                $table->string('announcement_title', 160)->nullable();
                $table->text('announcement_body')->nullable();
                $table->boolean('announcement_active')->default(false);
                $table->timestamps();
            });
        }

        // 2. Student profiles (2FN separation of student-only attributes from users)
        if (! Schema::hasTable('student_profiles')) {
            Schema::create('student_profiles', function (Blueprint $table) {
                $table->foreignId('user_id')->primary()->constrained('users')->cascadeOnDelete();
                $table->string('course', 64)->nullable();
                $table->string('parallel', 16)->nullable();
                $table->string('shift', 48)->nullable();
                $table->string('purchase_status', 24)->default('enabled')->index();
                $table->decimal('daily_limit', 10, 2)->default(12.00);
                $table->decimal('available_balance', 10, 2)->default(0.00);
                $table->decimal('low_balance_threshold', 10, 2)->default(5.00);
                $table->boolean('notify_on_purchase')->default(true);
                $table->timestamps();
            });
        }

        // 3. Guardian <-> Student N:M pivot (allows multiple guardians per child)
        if (! Schema::hasTable('guardian_student')) {
            Schema::create('guardian_student', function (Blueprint $table) {
                $table->id();
                $table->foreignId('guardian_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
                $table->string('relationship', 40)->default('representante');
                $table->boolean('is_primary')->default(true);
                $table->timestamps();

                $table->unique(['guardian_id', 'student_id']);
                $table->index('student_id');
            });
        }

        // 4. Allergens & Student Allergens (1FN + LOPDP consent timestamp)
        if (! Schema::hasTable('allergens')) {
            Schema::create('allergens', function (Blueprint $table) {
                $table->id();
                $table->string('name', 80)->unique();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('student_allergens')) {
            Schema::create('student_allergens', function (Blueprint $table) {
                $table->id();
                $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('allergen_id')->constrained('allergens')->cascadeOnDelete();
                $table->foreignId('consented_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('consented_at')->nullable();
                $table->timestamps();

                $table->unique(['student_id', 'allergen_id']);
                $table->index('allergen_id');
            });
        }

        // 5. Recess Slots & Student Allowed Slots (1FN)
        if (! Schema::hasTable('recess_slots')) {
            Schema::create('recess_slots', function (Blueprint $table) {
                $table->id();
                $table->string('institution_id', 64);
                $table->string('code', 40);
                $table->string('label', 80);
                $table->string('start_time', 10)->nullable();
                $table->string('end_time', 10)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->foreign('institution_id')->references('id')->on('institutions')->cascadeOnDelete();
                $table->unique(['institution_id', 'code']);
            });
        }

        if (! Schema::hasTable('student_allowed_slots')) {
            Schema::create('student_allowed_slots', function (Blueprint $table) {
                $table->id();
                $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('recess_slot_id')->constrained('recess_slots')->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['student_id', 'recess_slot_id']);
            });
        }

        // 6. Institution Blocked Nutritional Items (1FN)
        if (! Schema::hasTable('institution_blocked_items')) {
            Schema::create('institution_blocked_items', function (Blueprint $table) {
                $table->id();
                $table->string('institution_id', 64);
                $table->string('name', 80);
                $table->timestamps();

                $table->foreign('institution_id')->references('id')->on('institutions')->cascadeOnDelete();
                $table->unique(['institution_id', 'name']);
            });
        }

        // 7. Categories & Product Tags (1FN & 3FN)
        if (! Schema::hasTable('categories')) {
            Schema::create('categories', function (Blueprint $table) {
                $table->id();
                $table->string('institution_id', 64);
                $table->string('name', 64);
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();

                $table->foreign('institution_id')->references('id')->on('institutions')->cascadeOnDelete();
                $table->unique(['institution_id', 'name']);
            });
        }

        if (! Schema::hasTable('product_tags')) {
            Schema::create('product_tags', function (Blueprint $table) {
                $table->id();
                $table->string('product_id', 64);
                $table->string('tag', 48);
                $table->timestamps();

                $table->unique(['product_id', 'tag']);
                $table->index('tag');
            });
        }

        // 8. LOPDP Ecuador Consent & Security Audit Trail
        if (! Schema::hasTable('consent_logs')) {
            Schema::create('consent_logs', function (Blueprint $table) {
                $table->id();
                $table->string('institution_id', 64)->index();
                $table->foreignId('guardian_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('student_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('action', 64);
                $table->string('scope', 64)->default('minor_controls');
                $table->json('details')->nullable();
                $table->string('ip_address', 64)->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['institution_id', 'student_id', 'created_at']);
            });
        }

        // 9. Device Push Tokens (Expo Push / OneSignal)
        if (! Schema::hasTable('device_push_tokens')) {
            Schema::create('device_push_tokens', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('provider', 24)->default('expo');
                $table->string('token', 255)->unique();
                $table->string('platform', 20)->default('android');
                $table->timestamp('last_used_at')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'provider']);
            });
        }

        // 10. Multi-tenant columns & Production Indexes on existing tables
        Schema::table('bars', function (Blueprint $table) {
            if (! Schema::hasColumn('bars', 'institution_id')) {
                $table->string('institution_id', 64)->default('demo-school')->after('id');
                $table->index(['institution_id', 'is_open']);
            }
        });

        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'institution_id')) {
                $table->string('institution_id', 64)->default('demo-school')->after('id');
            }
            if (! Schema::hasColumn('products', 'category_id')) {
                $table->unsignedBigInteger('category_id')->nullable()->after('bar_id');
            }
            $table->index(['institution_id', 'bar_id', 'is_available'], 'products_tenant_bar_avail_idx');
        });

        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'institution_id')) {
                $table->string('institution_id', 64)->default('demo-school')->after('id');
            }
            if (! Schema::hasColumn('orders', 'cashier_id')) {
                $table->unsignedBigInteger('cashier_id')->nullable()->after('student_id');
            }
            $table->index(['institution_id', 'bar_id', 'status', 'created_at'], 'orders_tenant_bar_status_idx');
            $table->index(['student_id', 'created_at'], 'orders_student_created_idx');
        });

        Schema::table('wallet_transactions', function (Blueprint $table) {
            if (! Schema::hasColumn('wallet_transactions', 'institution_id')) {
                $table->string('institution_id', 64)->default('demo-school')->after('id');
            }
            if (! Schema::hasColumn('wallet_transactions', 'order_id')) {
                $table->unsignedBigInteger('order_id')->nullable()->after('guardian_id');
            }
            if (! Schema::hasColumn('wallet_transactions', 'balance_after')) {
                $table->decimal('balance_after', 10, 2)->nullable()->after('amount');
            }
            $table->index(['institution_id', 'student_id', 'created_at'], 'wallet_tx_tenant_student_idx');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->index(['institution_id', 'role', 'is_active'], 'users_tenant_role_active_idx');
        });

        // 11. Backfill existing records cleanly into the new 3FN tables
        $this->backfillExistingData();
    }

    private function backfillExistingData(): void
    {
        $now = now();

        // Ensure default institution exists
        $institutions = DB::table('users')
            ->select('institution_id', 'institution_name')
            ->whereNotNull('institution_id')
            ->distinct()
            ->get();

        if ($institutions->isEmpty()) {
            DB::table('institutions')->insertOrIgnore([
                'id' => 'demo-school',
                'name' => 'Colegio Mi Lonchera',
                'currency_code' => 'USD',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } else {
            foreach ($institutions as $inst) {
                DB::table('institutions')->insertOrIgnore([
                    'id' => $inst->institution_id ?: 'demo-school',
                    'name' => $inst->institution_name ?: 'Colegio Mi Lonchera',
                    'currency_code' => 'USD',
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // Backfill student_profiles, guardian_student, and student_allergens
        $students = DB::table('users')->where('role', 'student')->get();
        foreach ($students as $student) {
            DB::table('student_profiles')->insertOrIgnore([
                'user_id' => $student->id,
                'course' => $student->course,
                'parallel' => $student->parallel,
                'shift' => $student->shift,
                'purchase_status' => $student->purchase_status ?? 'enabled',
                'daily_limit' => $student->daily_limit ?? 12.00,
                'available_balance' => $student->available_balance ?? 0.00,
                'low_balance_threshold' => $student->low_balance_threshold ?? 5.00,
                'notify_on_purchase' => $student->notify_on_purchase ?? true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            if ($student->guardian_id) {
                DB::table('guardian_student')->insertOrIgnore([
                    'guardian_id' => $student->guardian_id,
                    'student_id' => $student->id,
                    'relationship' => 'representante',
                    'is_primary' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $restrictions = json_decode((string) ($student->restrictions ?? '[]'), true);
            if (is_array($restrictions)) {
                foreach ($restrictions as $name) {
                    $clean = trim((string) $name);
                    if ($clean === '') {
                        continue;
                    }
                    DB::table('allergens')->insertOrIgnore([
                        'name' => $clean,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                    $allergenId = DB::table('allergens')->where('name', $clean)->value('id');
                    if ($allergenId) {
                        DB::table('student_allergens')->insertOrIgnore([
                            'student_id' => $student->id,
                            'allergen_id' => $allergenId,
                            'consented_by' => $student->guardian_id,
                            'consented_at' => $now,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                    }
                }
            }
        }

        // Backfill categories & product_tags
        $products = DB::table('products')->get();
        foreach ($products as $product) {
            $instId = $product->institution_id ?? 'demo-school';
            $catName = trim((string) ($product->category ?? 'General'));
            if ($catName !== '') {
                DB::table('categories')->insertOrIgnore([
                    'institution_id' => $instId,
                    'name' => $catName,
                    'sort_order' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $catId = DB::table('categories')
                    ->where('institution_id', $instId)
                    ->where('name', $catName)
                    ->value('id');
                if ($catId) {
                    DB::table('products')->where('id', $product->id)->update(['category_id' => $catId]);
                }
            }

            $tags = json_decode((string) ($product->tags ?? '[]'), true);
            if (is_array($tags)) {
                foreach ($tags as $tag) {
                    $cleanTag = trim((string) $tag);
                    if ($cleanTag !== '') {
                        DB::table('product_tags')->insertOrIgnore([
                            'product_id' => $product->id,
                            'tag' => $cleanTag,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                    }
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('device_push_tokens');
        Schema::dropIfExists('consent_logs');
        Schema::dropIfExists('product_tags');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('institution_blocked_items');
        Schema::dropIfExists('student_allowed_slots');
        Schema::dropIfExists('recess_slots');
        Schema::dropIfExists('student_allergens');
        Schema::dropIfExists('allergens');
        Schema::dropIfExists('guardian_student');
        Schema::dropIfExists('student_profiles');
        Schema::dropIfExists('institutions');
    }
};
