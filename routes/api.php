<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\DeviceTokenController;
use App\Http\Controllers\Api\RoleOperationsController;
use App\Http\Controllers\Api\SchoolAdminController;
use App\Http\Controllers\Api\StudentOrderController;
use App\Mail\DemoRequestReceivedMail;
use App\Models\ConsentLog;
use App\Support\Currency;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

// Public health & info
Route::get('/health', fn (Request $request) => response()->json([
    'service' => 'mi-lonchera-api',
    'status' => 'ok',
    'database' => config('database.default'),
    'currency' => Currency::meta(Currency::active($request)),
    'timestamp' => now()->toIso8601String(),
]));

Route::get('/currencies', fn (Request $request) => response()->json([
    'active' => Currency::meta(Currency::active($request)),
    'supported' => Currency::allMeta(),
]));

// Public auth (rate-limited), catalog & landing demo leads (rate-limited)
Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:login');
Route::get('/catalog', [CatalogController::class, 'index']);
Route::get('/bars', [CatalogController::class, 'bars']);

Route::post('/demo-requests', function (Request $request) {
    $validated = $request->validate([
        'schoolName' => ['required', 'string', 'min:2', 'max:140'],
        'contactName' => ['required', 'string', 'min:2', 'max:120'],
        'contactRole' => ['nullable', 'string', 'in:concesionario,colegio,padre'],
        'contactEmail' => ['required', 'string', 'min:5', 'max:140'],
        'studentsCount' => ['nullable', 'integer', 'min:10', 'max:50000'],
    ], [
        'schoolName.required' => 'Ingresa el nombre del colegio o bar.',
        'contactName.required' => 'Ingresa tu nombre de contacto.',
        'contactEmail.required' => 'Ingresa un correo o número de WhatsApp.',
        'contactEmail.min' => 'Ingresa un correo o WhatsApp válido.',
    ]);

    $id = null;
    if (Schema::hasTable('demo_requests')) {
        $id = DB::table('demo_requests')->insertGetId([
            'school_name' => trim($validated['schoolName']),
            'contact_name' => trim($validated['contactName']),
            'contact_role' => $validated['contactRole'] ?? 'concesionario',
            'contact_info' => trim($validated['contactEmail']),
            'students_count' => $validated['studentsCount'] ?? null,
            'ip_address' => $request->ip(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    Log::info('Nueva solicitud de demo Mi Lonchera', [
        'id' => $id,
        'school' => $validated['schoolName'],
        'contact' => $validated['contactName'],
        'role' => $validated['contactRole'] ?? 'concesionario',
        'info' => $validated['contactEmail'],
        'students' => $validated['studentsCount'] ?? null,
    ]);

    $adminEmail = trim((string) env('MAIL_DEMO_ADMIN_TO', ''));
    if ($adminEmail !== '') {
        try {
            Mail::to($adminEmail)->send(new DemoRequestReceivedMail(
                schoolName: trim($validated['schoolName']),
                contactName: trim($validated['contactName']),
                contactRole: $validated['contactRole'] ?? 'concesionario',
                contactInfo: trim($validated['contactEmail']),
                studentsCount: $validated['studentsCount'] ?? null,
            ));
        } catch (\Throwable $e) {
            Log::warning('No se pudo enviar correo de solicitud de demo: '.$e->getMessage());
        }
    }

    return response()->json([
        'ok' => true,
        'id' => $id,
        'message' => 'Solicitud registrada correctamente.',
    ], 201);
})->middleware('throttle:demo-requests');

// Protected endpoints (Sanctum Bearer token + API rate limiter)
Route::middleware(['api.token', 'throttle:api'])->group(function () {
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    // Device push tokens (Expo Push / OneSignal)
    Route::post('/devices/push-token', [DeviceTokenController::class, 'store']);
    Route::delete('/devices/push-token', [DeviceTokenController::class, 'destroy']);

    // Student
    Route::middleware('role:student')->group(function () {
        Route::get('/student/orders', [StudentOrderController::class, 'index']);
        Route::post('/student/orders', [StudentOrderController::class, 'store']);
        Route::get('/student/orders/{code}', [StudentOrderController::class, 'show']);
    });

    // Guardian
    Route::middleware('role:guardian')->group(function () {
        Route::get('/guardian/overview', [RoleOperationsController::class, 'guardianOverview']);
        Route::get('/guardian/activity', [RoleOperationsController::class, 'guardianActivity']);
        Route::patch('/guardian/children/{childId}', [RoleOperationsController::class, 'updateChildControls']);
        Route::patch('/guardian/students/{childId}/controls', [RoleOperationsController::class, 'updateChildControls']);
        Route::post('/guardian/students/{childId}/topup', [RoleOperationsController::class, 'topUpChildBalance']);
        Route::post('/guardian/students/{childId}/orders', [RoleOperationsController::class, 'guardianCreateOrderForChild']);
        Route::get('/guardian/consent-logs', function (Request $request) {
            $user = $request->user();
            $logs = ConsentLog::where('institution_id', $user->institution_id ?: 'demo-school')
                ->where('guardian_id', $user->id)
                ->orderByDesc('created_at')
                ->limit(50)
                ->get();

            return response()->json(['logs' => $logs]);
        });
    });

    // Bar & Operator
    Route::middleware('role:operator,cashier,bar_admin,school_admin')->group(function () {
        Route::get('/bar/queue', [RoleOperationsController::class, 'barQueue']);
        Route::patch('/bar/orders/{code}/status', [RoleOperationsController::class, 'updateOrderStatus']);
        Route::post('/bar/qr/validate', [RoleOperationsController::class, 'validateQr']);
        Route::post('/bar/validate-qr', [RoleOperationsController::class, 'validateQr']);
        Route::patch('/bar/products/{productId}/availability', [RoleOperationsController::class, 'toggleProductAvailability']);
    });

    // POS (Cashier)
    Route::middleware('role:cashier,bar_admin,school_admin')->group(function () {
        Route::get('/pos/overview', [RoleOperationsController::class, 'posOverview']);
        Route::get('/pos/students', [RoleOperationsController::class, 'posStudents']);
        Route::get('/pos/tickets', [RoleOperationsController::class, 'posTickets']);
        Route::post('/pos/sales', [RoleOperationsController::class, 'posCreateSale']);
    });

    // Bar Admin
    Route::middleware('role:bar_admin,school_admin')->group(function () {
        Route::get('/admin/overview', [RoleOperationsController::class, 'adminOverview']);
        Route::patch('/admin/bar/status', [RoleOperationsController::class, 'adminUpdateBarStatus']);
        Route::post('/admin/products', [RoleOperationsController::class, 'adminCreateProduct']);
        Route::patch('/admin/products/{productId}', [RoleOperationsController::class, 'adminUpdateProduct']);
        Route::post('/admin/orders/{code}/refund', [RoleOperationsController::class, 'adminRefundOrder']);
    });

    // School Admin (Rectorado / Colegio)
    Route::middleware('role:school_admin')->group(function () {
        Route::get('/school/overview', [SchoolAdminController::class, 'overview']);
        Route::get('/school/bars', [SchoolAdminController::class, 'listBars']);
        Route::post('/school/bars', [SchoolAdminController::class, 'createBar']);
        Route::patch('/school/bars/{barId}', [SchoolAdminController::class, 'updateBar']);
        Route::post('/school/bars/toggle-all', [SchoolAdminController::class, 'toggleAllBars']);
        Route::get('/school/students', [SchoolAdminController::class, 'listStudents']);
        Route::post('/school/students', [SchoolAdminController::class, 'createStudent']);
        Route::post('/school/students/bulk', [SchoolAdminController::class, 'bulkImportStudents']);
        Route::patch('/school/students/{studentId}/status', [SchoolAdminController::class, 'updateStudentStatus']);
        Route::get('/school/staff', [SchoolAdminController::class, 'listStaff']);
        Route::post('/school/staff', [SchoolAdminController::class, 'createStaff']);
        Route::post('/school/staff/{userId}/reset-password', [SchoolAdminController::class, 'resetStaffPassword']);
        Route::patch('/school/staff/{userId}/status', [SchoolAdminController::class, 'updateStaffStatus']);
        Route::get('/school/settlements', [SchoolAdminController::class, 'settlements']);
        Route::get('/school/settings', [SchoolAdminController::class, 'getSettings']);
        Route::patch('/school/settings', [SchoolAdminController::class, 'updateSettings']);
        Route::post('/school/users/{userId}/reset-password', [SchoolAdminController::class, 'resetFamilyUserPassword']);
    });
});
