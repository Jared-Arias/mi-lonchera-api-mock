<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\ConsentLog;
use App\Models\Institution;
use App\Models\OrderStatusEvent;
use App\Models\StudentProfile;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Support\WalletLedgerService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use LogicException;
use Tests\TestCase;

class ProductionArchitectureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_sanctum_login_rejects_wrong_password_and_revokes_on_logout(): void
    {
        $this->postJson('/api/auth/login', [
            'identifier' => 'tutor',
            'password' => 'wrong-password',
        ])->assertStatus(401);

        $login = $this->postJson('/api/auth/login', [
            'identifier' => 'tutor',
            'password' => '123456',
            'deviceName' => 'iPhone QA',
        ])->assertOk();

        $token = $login->json('token');
        $this->assertNotEmpty($token);
        $this->assertStringContainsString('|', $token);

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('user.role', 'guardian');

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/auth/logout')
            ->assertOk();

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/auth/me')
            ->assertStatus(401);
    }

    public function test_role_middleware_blocks_unauthorized_modules(): void
    {
        $studentToken = $this->postJson('/api/auth/login', [
            'identifier' => 'estudiante',
            'password' => '123456',
        ])->json('token');

        $this->withHeader('Authorization', "Bearer {$studentToken}")
            ->postJson('/api/pos/sales', ['totalAmount' => 2.00, 'paymentMethod' => 'cash'])
            ->assertStatus(403)
            ->assertJsonPath('code', 'FORBIDDEN_ROLE');

        $this->withHeader('Authorization', "Bearer {$studentToken}")
            ->getJson('/api/school/overview')
            ->assertStatus(403)
            ->assertJsonPath('code', 'FORBIDDEN_ROLE');
    }

    public function test_guardian_controls_sync_3fn_tables_log_lopdp_and_block_pos_sale(): void
    {
        $tutorToken = $this->postJson('/api/auth/login', [
            'identifier' => 'tutor',
            'password' => '123456',
        ])->json('token');

        $cashierToken = $this->postJson('/api/auth/login', [
            'identifier' => 'cajero',
            'password' => '123456',
        ])->json('token');

        $student = User::where('username', 'estudiante')->firstOrFail();

        // Guardian pauses carnet & updates allergies
        $this->withHeader('Authorization', "Bearer {$tutorToken}")
            ->patchJson("/api/guardian/students/{$student->id}/controls", [
                'purchaseStatus' => 'paused',
                'restrictions' => ['Maní', 'Mariscos'],
            ])
            ->assertOk();

        // Verify 3FN tables & LOPDP audit log
        $this->assertEquals('paused', StudentProfile::find($student->id)?->purchase_status);
        $this->assertDatabaseHas('allergens', ['name' => 'Mariscos']);
        $this->assertTrue(
            ConsentLog::where('student_id', $student->id)
                ->where('action', 'carnet_paused')
                ->exists()
        );
        $this->assertTrue(
            ConsentLog::where('student_id', $student->id)
                ->where('action', 'allergies_updated')
                ->exists()
        );

        // POS cannot charge paused student
        $this->withHeader('Authorization', "Bearer {$cashierToken}")
            ->postJson('/api/pos/sales', [
                'studentId' => $student->id,
                'totalAmount' => 2.00,
                'paymentMethod' => 'monthly_charge',
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 'PURCHASES_PAUSED');

        // Re-enable and verify monthly charge deducts balance + records wallet_transactions
        $this->withHeader('Authorization', "Bearer {$tutorToken}")
            ->patchJson("/api/guardian/students/{$student->id}/controls", [
                'purchaseStatus' => 'enabled',
            ])
            ->assertOk();

        $this->withHeader('Authorization', "Bearer {$cashierToken}")
            ->postJson('/api/pos/sales', [
                'studentId' => $student->id,
                'totalAmount' => 2.00,
                'paymentMethod' => 'monthly_charge',
            ])
            ->assertCreated()
            ->assertJsonPath('ok', true);

        $this->assertEquals(16.50, StudentProfile::find($student->id)?->available_balance);
        $this->assertDatabaseHas('wallet_transactions', [
            'student_id' => $student->id,
            'type' => 'purchase',
            'balance_after' => 16.50,
        ]);
    }

    public function test_multi_tenant_isolation_prevents_cross_school_access(): void
    {
        Institution::create([
            'id' => 'other-school',
            'name' => 'Colegio Externo',
            'currency_code' => 'USD',
            'is_active' => true,
        ]);

        $foreignStudent = User::create([
            'name' => 'Alumno Externo',
            'username' => 'externo1',
            'email' => 'externo1@otros.edu',
            'password' => Hash::make('123456'),
            'role' => 'student',
            'institution_id' => 'other-school',
            'institution_name' => 'Colegio Externo',
            'purchase_status' => 'enabled',
            'available_balance' => 30.00,
        ]);

        $tutorToken = $this->postJson('/api/auth/login', [
            'identifier' => 'tutor',
            'password' => '123456',
        ])->json('token');

        $this->withHeader('Authorization', "Bearer {$tutorToken}")
            ->patchJson("/api/guardian/students/{$foreignStudent->id}/controls", [
                'purchaseStatus' => 'paused',
            ])
            ->assertStatus(404);
    }

    public function test_device_push_token_registration_and_removal(): void
    {
        $tutorToken = $this->postJson('/api/auth/login', [
            'identifier' => 'tutor',
            'password' => '123456',
        ])->json('token');

        $pushToken = 'ExponentPushToken[qa-device-token-12345]';

        $this->withHeader('Authorization', "Bearer {$tutorToken}")
            ->postJson('/api/devices/push-token', [
                'token' => $pushToken,
                'provider' => 'expo',
                'platform' => 'ios',
            ])
            ->assertStatus(201);

        $this->assertDatabaseHas('device_push_tokens', [
            'token' => $pushToken,
            'provider' => 'expo',
            'platform' => 'ios',
        ]);

        $this->withHeader('Authorization', "Bearer {$tutorToken}")
            ->deleteJson('/api/devices/push-token', ['token' => $pushToken])
            ->assertOk();

        $this->assertEquals(0, DB::table('device_push_tokens')->where('token', $pushToken)->count());
    }

    public function test_filament_saas_panel_is_restricted_to_super_admin(): void
    {
        $this->get('/saas-admin')->assertRedirect('/saas-admin/login');
        $this->get('/saas-admin/login')->assertOk()->assertSee('Acceso');

        $student = User::where('role', 'student')->firstOrFail();
        $this->actingAs($student)->get('/saas-admin')->assertForbidden();

        $schoolAdmin = User::where('role', 'school_admin')->firstOrFail();
        $this->actingAs($schoolAdmin)->get('/saas-admin')->assertForbidden();

        $superAdmin = User::where('role', 'super_admin')->firstOrFail();
        $this->actingAs($superAdmin)->get('/saas-admin')->assertOk();
        $this->actingAs($superAdmin)->get('/saas-admin/institutions')->assertOk();
        $this->actingAs($superAdmin)->get('/saas-admin/institutions/demo-school/edit')->assertOk();
        $this->actingAs($superAdmin)->get('/saas-admin/demo-requests')->assertOk();
        $this->actingAs($superAdmin)->get('/saas-admin/consent-logs')->assertOk();
        $this->actingAs($superAdmin)->get('/saas-admin/users')->assertOk();
        $this->actingAs($superAdmin)->get('/saas-admin/wallet-transactions')->assertOk();
        $this->actingAs($superAdmin)->get('/saas-admin/audit-logs')->assertOk();
    }

    public function test_append_only_ledger_immutability_idempotency_reconciliation_and_audit_trail(): void
    {
        $student = User::where('username', 'estudiante')->firstOrFail();

        // 1. Seeded balance must reconcile exactly with SUM(wallet_transactions.amount)
        $this->assertEquals(
            (float) $student->available_balance,
            WalletLedgerService::ledgerBalance($student->id)
        );

        // 2. Append-only immutability: updating or deleting past ledger rows throws LogicException
        $firstEntry = WalletTransaction::where('student_id', $student->id)->firstOrFail();
        $updateBlocked = false;
        try {
            $firstEntry->update(['amount' => 999.00]);
        } catch (LogicException) {
            $updateBlocked = true;
        }
        $this->assertTrue($updateBlocked);

        $deleteBlocked = false;
        try {
            $firstEntry->delete();
        } catch (LogicException) {
            $deleteBlocked = true;
        }
        $this->assertTrue($deleteBlocked);

        // 3. Idempotency-Key + X-Request-Id on POS monthly charge prevents double charging
        $cashierToken = $this->postJson('/api/auth/login', [
            'identifier' => 'cajero',
            'password' => '123456',
        ])->json('token');

        $idemKey = 'idem_test_pos_sale_001';
        $reqId = 'req_trace_pos_001';

        $firstSale = $this->withHeaders([
            'Authorization' => "Bearer {$cashierToken}",
            'Idempotency-Key' => $idemKey,
            'X-Request-Id' => $reqId,
        ])->postJson('/api/pos/sales', [
            'studentId' => $student->id,
            'totalAmount' => 3.00,
            'paymentMethod' => 'monthly_charge',
        ])->assertCreated();

        $firstSale->assertHeader('X-Request-Id', $reqId);
        $saleCode = $firstSale->json('code');

        // Replay exact same Idempotency-Key: must NOT deduct a second time!
        $replay = $this->withHeaders([
            'Authorization' => "Bearer {$cashierToken}",
            'Idempotency-Key' => $idemKey,
        ])->postJson('/api/pos/sales', [
            'studentId' => $student->id,
            'totalAmount' => 3.00,
            'paymentMethod' => 'monthly_charge',
        ])->assertOk();

        $this->assertSame($saleCode, $replay->json('code'));
        $this->assertTrue((bool) $replay->json('idempotentReplay'));
        $this->assertEquals(15.50, WalletLedgerService::ledgerBalance($student->id));

        // 4. Guardian pre-order deducts via ledger
        $this->flushHeaders();
        $tutorToken = $this->postJson('/api/auth/login', [
            'identifier' => 'tutor',
            'password' => '123456',
        ])->json('token');

        $preOrder = $this->withHeader('Authorization', "Bearer {$tutorToken}")
            ->postJson("/api/guardian/students/{$student->id}/orders", [
                'pickupSlot' => 'recreo',
                'items' => [['productId' => 'bebida-1', 'quantity' => 1]],
            ])->assertCreated();

        $this->assertEquals(14.50, WalletLedgerService::ledgerBalance($student->id));

        // 5. Admin refund appends +amount refund row, order_status_event, and audit_log
        $adminToken = $this->postJson('/api/auth/login', [
            'identifier' => 'admin',
            'password' => '123456',
        ])->json('token');

        $this->withHeader('Authorization', "Bearer {$adminToken}")
            ->postJson("/api/admin/orders/{$preOrder->json('code')}/refund")
            ->assertOk();

        $student->refresh();
        $this->assertEquals(15.50, (float) $student->available_balance);
        $this->assertEquals(15.50, WalletLedgerService::ledgerBalance($student->id));
        $this->assertTrue(WalletTransaction::where('student_id', $student->id)->where('type', 'refund')->exists());
        $this->assertTrue(AuditLog::where('action', 'order_refunded')->where('entity_id', $preOrder->json('code'))->exists());
        $this->assertTrue(OrderStatusEvent::where('to_status', 'cancelled')->exists());
    }
}
