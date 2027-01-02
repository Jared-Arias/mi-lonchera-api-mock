<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\AuditLogger;
use App\Support\Currency;
use App\Support\RealtimeBroadcaster;
use App\Support\WalletLedgerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SchoolAdminController extends Controller
{
    public function overview(Request $request): JsonResponse
    {
        $currency = Currency::active($request);

        $bars = DB::table('bars')->orderBy('name')->get();
        $orders = DB::table('orders')->get();
        $validOrders = $orders->where('status', '!=', 'cancelled');

        $studentsCount = User::where('role', 'student')->count();
        $activeStudentsCount = User::where('role', 'student')
            ->where('purchase_status', 'enabled')
            ->count();
        $guardiansCount = User::where('role', 'guardian')->count();
        $totalWalletFloat = (float) User::where('role', 'student')->sum('available_balance');

        $barsSummary = $bars->map(function ($bar) use ($validOrders, $currency) {
            $barOrders = $validOrders->where('bar_id', $bar->id);
            $productsCount = DB::table('products')->where('bar_id', $bar->id)->count();
            return [
                'id' => (string) $bar->id,
                'name' => (string) $bar->name,
                'isOpen' => (bool) $bar->is_open,
                'nextPickupSlotLabel' => (string) ($bar->next_pickup_slot_label ?? 'Recreo 10:30'),
                'revenueToday' => Currency::convertFromBase((float) $barOrders->sum('total_amount'), $currency),
                'ordersCount' => $barOrders->count(),
                'productsCount' => $productsCount,
            ];
        })->values();

        $openBarsCount = $bars->where('is_open', true)->count();

        return response()->json([
            'currency' => Currency::meta($currency),
            'institutionName' => 'Colegio Mi Lonchera',
            'totalRevenueToday' => Currency::convertFromBase((float) $validOrders->sum('total_amount'), $currency),
            'totalOrdersToday' => $validOrders->count(),
            'totalWalletFloat' => Currency::convertFromBase($totalWalletFloat, $currency),
            'studentsCount' => $studentsCount,
            'activeStudentsCount' => $activeStudentsCount,
            'guardiansCount' => $guardiansCount,
            'barsCount' => $bars->count(),
            'openBarsCount' => $openBarsCount,
            'allBarsPaused' => $bars->count() > 0 && $openBarsCount === 0,
            'bars' => $barsSummary,
        ]);
    }

    public function listBars(Request $request): JsonResponse
    {
        $currency = Currency::active($request);
        $bars = DB::table('bars')->orderBy('name')->get();
        $validOrders = DB::table('orders')->where('status', '!=', 'cancelled')->get();

        $items = $bars->map(function ($bar) use ($validOrders, $currency) {
            $barOrders = $validOrders->where('bar_id', $bar->id);
            $productsCount = DB::table('products')->where('bar_id', $bar->id)->count();
            return [
                'id' => (string) $bar->id,
                'name' => (string) $bar->name,
                'isOpen' => (bool) $bar->is_open,
                'nextPickupSlotLabel' => (string) ($bar->next_pickup_slot_label ?? 'Recreo 10:30'),
                'revenueToday' => Currency::convertFromBase((float) $barOrders->sum('total_amount'), $currency),
                'ordersCount' => $barOrders->count(),
                'productsCount' => $productsCount,
            ];
        })->values();

        return response()->json([
            'currency' => Currency::meta($currency),
            'bars' => $items,
        ]);
    }

    public function createBar(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'nextPickupSlotLabel' => ['nullable', 'string', 'max:60'],
            'isOpen' => ['nullable', 'boolean'],
            'managerName' => ['nullable', 'string', 'max:100'],
        ]);

        $baseSlug = Str::slug($validated['name']);
        $barId = $baseSlug !== '' ? $baseSlug : 'bar-' . Str::lower(Str::random(5));
        if (DB::table('bars')->where('id', $barId)->exists()) {
            $barId .= '-' . rand(10, 99);
        }

        $slot = trim((string) ($validated['nextPickupSlotLabel'] ?? 'Recreo 10:30')) ?: 'Recreo 10:30';
        $isOpen = array_key_exists('isOpen', $validated) ? (bool) $validated['isOpen'] : true;

        DB::table('bars')->insert([
            'id' => $barId,
            'name' => trim($validated['name']),
            'currency_code' => 'USD',
            'is_open' => $isOpen,
            'next_pickup_slot_label' => $slot,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $createdAdmin = null;
        if (! empty($validated['managerName'])) {
            $username = $this->uniqueUsername('bar_' . Str::slug($validated['managerName'], '_'));
            $tempPassword = 'ML-' . rand(1000, 9999);
            $adminUser = User::create([
                'name' => trim($validated['managerName']),
                'username' => $username,
                'email' => "{$username}@milonchera.edu",
                'password' => Hash::make($tempPassword),
                'role' => 'bar_admin',
                'bar_id' => $barId,
                'is_active' => true,
                'api_token' => 'ml-' . Str::random(32),
            ]);
            $createdAdmin = [
                'id' => (string) $adminUser->id,
                'name' => $adminUser->name,
                'username' => $adminUser->username,
                'defaultPassword' => $tempPassword,
            ];
        }

        RealtimeBroadcaster::emit('bars', 'bar_created', [
            'barId' => $barId,
            'name' => trim($validated['name']),
        ]);

        return response()->json([
            'ok' => true,
            'bar' => [
                'id' => $barId,
                'name' => trim($validated['name']),
                'isOpen' => $isOpen,
                'nextPickupSlotLabel' => $slot,
                'revenueToday' => 0,
                'ordersCount' => 0,
                'productsCount' => 0,
            ],
            'barAdmin' => $createdAdmin,
        ], 201);
    }

    public function updateBar(Request $request, string $barId): JsonResponse
    {
        $bar = DB::table('bars')->where('id', $barId)->first();
        if (! $bar) {
            return response()->json(['error' => 'Bar escolar no encontrado.'], 404);
        }

        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:100'],
            'isOpen' => ['nullable', 'boolean'],
            'nextPickupSlotLabel' => ['nullable', 'string', 'max:60'],
        ]);

        $updates = ['updated_at' => now()];
        if (isset($validated['name'])) {
            $updates['name'] = trim($validated['name']);
        }
        if (array_key_exists('isOpen', $validated)) {
            $updates['is_open'] = (bool) $validated['isOpen'];
        }
        if (isset($validated['nextPickupSlotLabel'])) {
            $updates['next_pickup_slot_label'] = trim($validated['nextPickupSlotLabel']);
        }

        DB::table('bars')->where('id', $barId)->update($updates);
        $updated = DB::table('bars')->where('id', $barId)->first();

        RealtimeBroadcaster::emit('bars', 'bar_updated', [
            'barId' => $barId,
            'isOpen' => (bool) $updated->is_open,
        ]);

        return response()->json([
            'ok' => true,
            'bar' => [
                'id' => (string) $updated->id,
                'name' => (string) $updated->name,
                'isOpen' => (bool) $updated->is_open,
                'nextPickupSlotLabel' => (string) ($updated->next_pickup_slot_label ?? 'Recreo 10:30'),
            ],
        ]);
    }

    public function toggleAllBars(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'isOpen' => ['required', 'boolean'],
        ]);

        $isOpen = (bool) $validated['isOpen'];
        $affected = DB::table('bars')->update([
            'is_open' => $isOpen,
            'updated_at' => now(),
        ]);

        RealtimeBroadcaster::emit('bars', 'school_bars_toggled', [
            'isOpen' => $isOpen,
        ]);

        return response()->json([
            'ok' => true,
            'isOpen' => $isOpen,
            'affectedBars' => $affected,
        ]);
    }

    public function listStudents(Request $request): JsonResponse
    {
        $currency = Currency::active($request);
        $q = strtolower(trim((string) $request->query('q', '')));
        $page = max(1, (int) $request->query('page', 1));
        $perPage = min(100, max(1, (int) $request->query('per_page', 20)));

        $baseQuery = User::where('role', 'student')
            ->when($q !== '', function ($query) use ($q) {
                $like = "%{$q}%";
                $query->where(function ($sub) use ($like) {
                    $sub->whereRaw('LOWER(name) LIKE ?', [$like])
                        ->orWhereRaw("LOWER(COALESCE(course, '')) LIKE ?", [$like])
                        ->orWhereRaw("LOWER(COALESCE(username, '')) LIKE ?", [$like]);
                });
            });

        $total = (clone $baseQuery)->count();
        $lastPage = max(1, (int) ceil($total / $perPage));

        $rows = $baseQuery
            ->orderBy('name')
            ->forPage($page, $perPage)
            ->get();

        $guardianIds = $rows->pluck('guardian_id')->filter()->unique()->all();
        $guardians = User::whereIn('id', $guardianIds)
            ->get(['id', 'name', 'username', 'email'])
            ->keyBy('id');

        $students = $rows->map(function (User $s) use ($currency, $guardians) {
            $g = $s->guardian_id ? $guardians->get($s->guardian_id) : null;
            return [
                'id' => (string) $s->id,
                'name' => $s->name,
                'username' => $s->username,
                'course' => $s->course ?? 'Sin curso',
                'shift' => $s->shift ?? 'Jornada mañana',
                'purchaseStatus' => $s->purchase_status,
                'dailyLimit' => Currency::convertFromBase((float) $s->daily_limit, $currency),
                'availableBalance' => Currency::convertFromBase((float) $s->available_balance, $currency),
                'guardianId' => $g ? (string) $g->id : null,
                'guardianName' => $g?->name ?? 'Sin tutor asignado',
                'guardianUsername' => $g?->username ?? null,
            ];
        })->values();

        return response()->json([
            'currency' => Currency::meta($currency),
            'students' => $students,
            'pagination' => [
                'page' => $page,
                'perPage' => $perPage,
                'total' => $total,
                'lastPage' => $lastPage,
                'hasMore' => $page < $lastPage,
            ],
        ]);
    }

    public function createStudent(Request $request): JsonResponse
    {
        $currency = Currency::active($request);
        $validated = $request->validate([
            'studentName' => ['required', 'string', 'max:100'],
            'course' => ['required', 'string', 'max:50'],
            'shift' => ['nullable', 'string', 'max:50'],
            'initialBalance' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'dailyLimit' => ['nullable', 'numeric', 'min:1', 'max:200'],
            'guardianName' => ['required', 'string', 'max:100'],
            'guardianEmail' => ['nullable', 'email', 'max:120'],
        ]);

        $result = DB::transaction(function () use ($validated, $currency) {
            return $this->provisionStudentWithGuardian($validated, $currency);
        });

        RealtimeBroadcaster::emit('students', 'student_created', [
            'studentId' => $result['student']['id'],
        ]);

        return response()->json([
            'ok' => true,
            'student' => $result['student'],
            'guardian' => $result['guardian'],
        ], 201);
    }

    public function bulkImportStudents(Request $request): JsonResponse
    {
        $currency = Currency::active($request);
        $validated = $request->validate([
            'rows' => ['required', 'array', 'min:1', 'max:200'],
            'rows.*.studentName' => ['required', 'string', 'max:100'],
            'rows.*.course' => ['required', 'string', 'max:50'],
            'rows.*.shift' => ['nullable', 'string', 'max:50'],
            'rows.*.initialBalance' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'rows.*.dailyLimit' => ['nullable', 'numeric', 'min:1', 'max:200'],
            'rows.*.guardianName' => ['required', 'string', 'max:100'],
            'rows.*.guardianEmail' => ['nullable', 'email', 'max:120'],
        ]);

        $created = DB::transaction(function () use ($validated, $currency) {
            $results = [];
            foreach ($validated['rows'] as $row) {
                $results[] = $this->provisionStudentWithGuardian($row, $currency);
            }
            return $results;
        });

        RealtimeBroadcaster::emit('students', 'students_bulk_imported', [
            'count' => count($created),
        ]);

        return response()->json([
            'ok' => true,
            'importedCount' => count($created),
            'created' => $created,
        ], 201);
    }

    public function updateStudentStatus(Request $request, int $studentId): JsonResponse
    {
        $student = User::where('role', 'student')->find($studentId);
        if (! $student) {
            return response()->json(['error' => 'Estudiante no encontrado.'], 404);
        }

        $validated = $request->validate([
            'purchaseStatus' => ['required', 'in:enabled,paused,suspended'],
        ]);

        $student->purchase_status = $validated['purchaseStatus'];
        $student->save();

        return response()->json([
            'ok' => true,
            'student' => [
                'id' => (string) $student->id,
                'name' => $student->name,
                'purchaseStatus' => $student->purchase_status,
            ],
        ]);
    }

    public function listStaff(Request $request): JsonResponse
    {
        $barId = trim((string) $request->query('bar_id', ''));
        $barsById = DB::table('bars')->pluck('name', 'id')->all();

        $staff = User::whereIn('role', ['bar_admin', 'cashier', 'operator'])
            ->when($barId !== '' && $barId !== 'all', function ($q) use ($barId) {
                $q->where('bar_id', $barId);
            })
            ->orderBy('role')
            ->orderBy('name')
            ->get()
            ->map(function (User $u) use ($barsById) {
                $assignedBarId = $u->bar_id ?: 'bar-central';
                return [
                    'id' => (string) $u->id,
                    'name' => $u->name,
                    'username' => $u->username,
                    'email' => $u->email,
                    'role' => $u->role,
                    'barId' => $assignedBarId,
                    'barName' => (string) ($barsById[$assignedBarId] ?? 'Bar central'),
                    'isActive' => $u->is_active !== false,
                ];
            })
            ->values();

        return response()->json([
            'staff' => $staff,
        ]);
    }

    public function createStaff(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'role' => ['required', 'in:bar_admin,cashier,operator'],
            'barId' => ['required', 'string', 'max:80'],
            'username' => ['nullable', 'string', 'max:40'],
        ]);

        $bar = DB::table('bars')->where('id', $validated['barId'])->first();
        if (! $bar) {
            return response()->json(['error' => 'Bar escolar no encontrado.'], 404);
        }

        $prefixMap = [
            'bar_admin' => 'admin_',
            'cashier' => 'caja_',
            'operator' => 'oper_',
        ];
        $rawBase = ! empty($validated['username'])
            ? $validated['username']
            : ($prefixMap[$validated['role']] . Str::slug($validated['name'], '_'));
        $username = $this->uniqueUsername($rawBase);
        $tempPassword = 'ML-' . rand(1000, 9999);

        $user = User::create([
            'name' => trim($validated['name']),
            'username' => $username,
            'email' => "{$username}@milonchera.edu",
            'password' => Hash::make($tempPassword),
            'role' => $validated['role'],
            'bar_id' => $bar->id,
            'is_active' => true,
            'api_token' => 'ml-' . Str::random(32),
        ]);

        return response()->json([
            'ok' => true,
            'staff' => [
                'id' => (string) $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'role' => $user->role,
                'barId' => (string) $bar->id,
                'barName' => (string) $bar->name,
                'isActive' => true,
            ],
            'temporaryPassword' => $tempPassword,
        ], 201);
    }

    public function resetStaffPassword(int $userId): JsonResponse
    {
        $user = User::whereIn('role', ['bar_admin', 'cashier', 'operator'])->find($userId);
        if (! $user) {
            return response()->json(['error' => 'Miembro de personal no encontrado.'], 404);
        }

        $tempPassword = 'ML-' . rand(1000, 9999);
        $user->password = Hash::make($tempPassword);
        // Revoke all active Sanctum & legacy session tokens so old devices must sign in again
        $user->tokens()->delete();
        $user->api_token = null;
        $user->save();

        AuditLogger::log(
            institutionId: $user->institution_id ?: 'demo-school',
            actorId: request()->user()?->id,
            action: 'staff_password_reset',
            entityType: 'user',
            entityId: $user->id,
            afterState: ['username' => $user->username, 'role' => $user->role],
            request: request(),
        );

        return response()->json([
            'ok' => true,
            'staff' => [
                'id' => (string) $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'role' => $user->role,
            ],
            'temporaryPassword' => $tempPassword,
        ]);
    }

    public function updateStaffStatus(Request $request, int $userId): JsonResponse
    {
        $user = User::whereIn('role', ['bar_admin', 'cashier', 'operator'])->find($userId);
        if (! $user) {
            return response()->json(['error' => 'Miembro de personal no encontrado.'], 404);
        }

        $validated = $request->validate([
            'isActive' => ['required', 'boolean'],
        ]);

        $user->is_active = (bool) $validated['isActive'];
        if (! $user->is_active) {
            // Immediately revoke all active Sanctum & legacy session tokens when suspended
            $user->tokens()->delete();
            $user->api_token = null;
        }
        $user->save();

        return response()->json([
            'ok' => true,
            'staff' => [
                'id' => (string) $user->id,
                'name' => $user->name,
                'isActive' => (bool) $user->is_active,
            ],
        ]);
    }

    public function settlements(Request $request): JsonResponse
    {
        $currency = Currency::active($request);
        $bars = DB::table('bars')->orderBy('name')->get();
        $orders = DB::table('orders')->get();

        $rows = $bars->map(function ($bar) use ($orders, $currency) {
            $barOrders = $orders->where('bar_id', $bar->id);
            $valid = $barOrders->where('status', '!=', 'cancelled');
            $cancelled = $barOrders->where('status', 'cancelled');

            $monthlyBase = (float) $valid->where('payment_method', 'monthly_charge')->sum('total_amount');
            $cashBase = (float) $valid->where('payment_method', 'cash')->sum('total_amount');
            $refundBase = (float) $cancelled->sum('total_amount');

            return [
                'barId' => (string) $bar->id,
                'barName' => (string) $bar->name,
                'isOpen' => (bool) $bar->is_open,
                'ordersCount' => $valid->count(),
                'monthlyTransferDue' => Currency::convertFromBase($monthlyBase, $currency),
                'cashCollected' => Currency::convertFromBase($cashBase, $currency),
                'grossTotal' => Currency::convertFromBase($monthlyBase + $cashBase, $currency),
                'refundsCount' => $cancelled->count(),
                'refundsAmount' => Currency::convertFromBase($refundBase, $currency),
            ];
        })->values();

        return response()->json([
            'currency' => Currency::meta($currency),
            'totalMonthlyTransferDue' => round((float) $rows->sum('monthlyTransferDue'), 2),
            'totalCashCollected' => round((float) $rows->sum('cashCollected'), 2),
            'totalGross' => round((float) $rows->sum('grossTotal'), 2),
            'bars' => $rows,
        ]);
    }

    public function getSettings(): JsonResponse
    {
        $settings = $this->loadOrCreateSettings();

        return response()->json([
            'settings' => $settings,
        ]);
    }

    public function updateSettings(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'recessSlots' => ['nullable', 'array', 'max:12'],
            'recessSlots.*.id' => ['required', 'string', 'max:40'],
            'recessSlots.*.label' => ['required', 'string', 'max:60'],
            'recessSlots.*.startsAt' => ['required', 'string', 'max:10'],
            'recessSlots.*.endsAt' => ['required', 'string', 'max:10'],
            'recessSlots.*.enabled' => ['required', 'boolean'],
            'blockedItems' => ['nullable', 'array', 'max:30'],
            'blockedItems.*' => ['string', 'max:60'],
            'announcementTitle' => ['nullable', 'string', 'max:100'],
            'announcementBody' => ['nullable', 'string', 'max:320'],
            'announcementActive' => ['nullable', 'boolean'],
        ]);

        $current = $this->loadOrCreateSettings();

        $nextSlots = array_key_exists('recessSlots', $validated)
            ? array_values($validated['recessSlots'])
            : $current['recessSlots'];
        $nextBlocked = array_key_exists('blockedItems', $validated)
            ? array_values(array_unique(array_filter(array_map('trim', $validated['blockedItems']))))
            : $current['blockedItems'];
        $nextTitle = array_key_exists('announcementTitle', $validated)
            ? trim((string) ($validated['announcementTitle'] ?? ''))
            : $current['announcementTitle'];
        $nextBody = array_key_exists('announcementBody', $validated)
            ? trim((string) ($validated['announcementBody'] ?? ''))
            : $current['announcementBody'];
        $nextActive = array_key_exists('announcementActive', $validated)
            ? (bool) $validated['announcementActive']
            : $current['announcementActive'];

        DB::table('school_settings')->updateOrInsert(
            ['institution_id' => 'demo-school'],
            [
                'recess_slots' => json_encode($nextSlots),
                'blocked_items' => json_encode($nextBlocked),
                'announcement_title' => $nextTitle,
                'announcement_body' => $nextBody,
                'announcement_active' => $nextActive,
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );

        return response()->json([
            'ok' => true,
            'settings' => [
                'recessSlots' => $nextSlots,
                'blockedItems' => $nextBlocked,
                'announcementTitle' => $nextTitle,
                'announcementBody' => $nextBody,
                'announcementActive' => $nextActive,
            ],
        ]);
    }

    public function resetFamilyUserPassword(int $userId): JsonResponse
    {
        $user = User::whereIn('role', ['student', 'guardian'])->find($userId);
        if (! $user) {
            return response()->json(['error' => 'Usuario no encontrado.'], 404);
        }

        $tempPassword = 'ML-' . rand(1000, 9999);
        $user->password = Hash::make($tempPassword);
        $user->tokens()->delete();
        $user->api_token = null;
        $user->save();

        return response()->json([
            'ok' => true,
            'user' => [
                'id' => (string) $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'role' => $user->role,
            ],
            'temporaryPassword' => $tempPassword,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function loadOrCreateSettings(): array
    {
        $defaultSlots = [
            ['id' => 'recreo-primaria', 'label' => 'Recreo Primaria', 'startsAt' => '10:00', 'endsAt' => '10:25', 'enabled' => true],
            ['id' => 'recreo-secundaria', 'label' => 'Recreo Secundaria', 'startsAt' => '10:30', 'endsAt' => '10:55', 'enabled' => true],
            ['id' => 'almuerzo', 'label' => 'Almuerzo Escolar', 'startsAt' => '12:45', 'endsAt' => '13:30', 'enabled' => true],
        ];
        $defaultBlocked = ['Bebidas energéticas', 'Gaseosas con azúcar'];

        if (! \Illuminate\Support\Facades\Schema::hasTable('school_settings')) {
            return [
                'recessSlots' => $defaultSlots,
                'blockedItems' => $defaultBlocked,
                'announcementTitle' => '',
                'announcementBody' => '',
                'announcementActive' => false,
            ];
        }

        $row = DB::table('school_settings')->where('institution_id', 'demo-school')->first();
        if (! $row) {
            DB::table('school_settings')->insert([
                'institution_id' => 'demo-school',
                'recess_slots' => json_encode($defaultSlots),
                'blocked_items' => json_encode($defaultBlocked),
                'announcement_title' => '',
                'announcement_body' => '',
                'announcement_active' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            return [
                'recessSlots' => $defaultSlots,
                'blockedItems' => $defaultBlocked,
                'announcementTitle' => '',
                'announcementBody' => '',
                'announcementActive' => false,
            ];
        }

        return [
            'recessSlots' => json_decode((string) $row->recess_slots, true) ?: $defaultSlots,
            'blockedItems' => json_decode((string) $row->blocked_items, true) ?: [],
            'announcementTitle' => (string) ($row->announcement_title ?? ''),
            'announcementBody' => (string) ($row->announcement_body ?? ''),
            'announcementActive' => (bool) ($row->announcement_active ?? false),
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @param array<string, mixed> $currency
     * @return array<string, mixed>
     */
    private function provisionStudentWithGuardian(array $row, array $currency): array
    {
        $guardianName = trim((string) $row['guardianName']);
        $guardianEmail = isset($row['guardianEmail']) && trim((string) $row['guardianEmail']) !== ''
            ? strtolower(trim((string) $row['guardianEmail']))
            : null;

        // Reuse existing guardian if same email or exact name already exists in school
        $guardian = User::where('role', 'guardian')
            ->when($guardianEmail, fn ($q) => $q->where('email', $guardianEmail))
            ->when(! $guardianEmail, fn ($q) => $q->whereRaw('LOWER(name) = ?', [strtolower($guardianName)]))
            ->first();

        $guardianCreated = false;
        if (! $guardian) {
            $guardianUsername = $this->uniqueUsername('tutor_' . Str::slug($guardianName, '_'));
            $guardian = User::create([
                'name' => $guardianName,
                'username' => $guardianUsername,
                'email' => $guardianEmail ?? "{$guardianUsername}@milonchera.edu",
                'password' => Hash::make('123456'),
                'role' => 'guardian',
                'available_balance' => 0,
                'daily_limit' => 25.00,
                'api_token' => 'ml-' . Str::random(32),
            ]);
            $guardianCreated = true;
        }

        $studentName = trim((string) $row['studentName']);
        $studentUsername = $this->uniqueUsername(Str::slug($studentName, '_'));
        $initialBalance = isset($row['initialBalance']) ? (float) $row['initialBalance'] : 10.00;
        $dailyLimit = isset($row['dailyLimit']) ? (float) $row['dailyLimit'] : 10.00;

        $baseBalance = Currency::convertToBase($initialBalance, $currency);
        $baseLimit = Currency::convertToBase($dailyLimit, $currency);

        $student = User::create([
            'name' => $studentName,
            'username' => $studentUsername,
            'email' => "{$studentUsername}@milonchera.edu",
            'password' => Hash::make('123456'),
            'role' => 'student',
            'course' => trim((string) $row['course']),
            'shift' => trim((string) ($row['shift'] ?? 'Jornada mañana')) ?: 'Jornada mañana',
            'purchase_status' => 'enabled',
            'daily_limit' => $baseLimit,
            'available_balance' => 0,
            'restrictions' => [],
            'allowed_slots' => ['asap', 'recreo', 'almuerzo'],
            'low_balance_threshold' => 5.00,
            'notify_on_purchase' => true,
            'guardian_id' => $guardian->id,
            'api_token' => 'ml-' . Str::random(32),
        ]);

        if ($baseBalance > 0) {
            WalletLedgerService::credit(
                student: $student,
                amountUsd: $baseBalance,
                type: 'opening_balance',
                actorId: request()->user()?->id,
                guardianId: $guardian->id,
                note: 'Saldo inicial de matrícula escolar',
                request: request(),
            );
        } else {
            $student->syncNormalizedStudentData($guardian->id);
        }

        return [
            'student' => [
                'id' => (string) $student->id,
                'name' => $student->name,
                'username' => $student->username,
                'course' => $student->course,
                'defaultPassword' => '123456',
            ],
            'guardian' => [
                'id' => (string) $guardian->id,
                'name' => $guardian->name,
                'username' => $guardian->username,
                'isNew' => $guardianCreated,
                'defaultPassword' => $guardianCreated ? '123456' : null,
            ],
        ];
    }

    private function uniqueUsername(string $base): string
    {
        $clean = preg_replace('/[^a-z0-9_]/', '', strtolower($base));
        if (! $clean) {
            $clean = 'user';
        }
        $clean = substr($clean, 0, 24);
        $candidate = $clean;
        $suffix = 1;
        while (User::where('username', $candidate)->exists()) {
            $candidate = substr($clean, 0, 20) . $suffix;
            $suffix++;
        }
        return $candidate;
    }
}
