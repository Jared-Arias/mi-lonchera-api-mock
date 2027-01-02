<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Support\AuditLogger;
use App\Support\ConsentLogger;
use App\Support\Currency;
use App\Support\PushNotificationService;
use App\Support\RealtimeBroadcaster;
use App\Support\WalletLedgerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class RoleOperationsController extends Controller
{
    public function guardianOverview(Request $request): JsonResponse
    {
        /** @var User $guardian */
        $guardian = $request->user();
        $currency = Currency::active($request);

        $childModels = User::where('role', 'student')
            ->when(
                User::where('guardian_id', $guardian->id)->exists(),
                fn ($q) => $q->where('guardian_id', $guardian->id)
            )
            ->get();

        $childIds = $childModels->pluck('id')->all();

        $orders = DB::table('orders')
            ->whereIn('student_id', $childIds)
            ->orderByDesc('created_at')
            ->get();

        $children = $childModels->map(function (User $child) use ($orders, $currency) {
            $childOrders = $orders->where('student_id', $child->id);
            $spentTodayBase = (float) $childOrders
                ->where('status', '!=', 'cancelled')
                ->sum('total_amount');

            return [
                'id' => (string) $child->id,
                'name' => $child->name,
                'course' => $child->course,
                'shift' => $child->shift,
                'purchaseStatus' => $child->purchase_status,
                'dailyLimit' => Currency::convertFromBase((float) $child->daily_limit, $currency),
                'availableBalance' => Currency::convertFromBase((float) $child->available_balance, $currency),
                'spentToday' => Currency::convertFromBase($spentTodayBase, $currency),
                'ordersCount' => $childOrders->count(),
                'restrictions' => $child->restrictions ?? [],
                'allowedSlots' => $child->allowed_slots ?? ['asap', 'recreo', 'almuerzo'],
                'lowBalanceThreshold' => Currency::convertFromBase((float) ($child->low_balance_threshold ?? 5.0), $currency),
                'notifyOnPurchase' => (bool) ($child->notify_on_purchase ?? true),
            ];
        })->values();

        $recentOrders = $orders->take(20)->map(function ($order) use ($currency) {
            $items = DB::table('order_items')->where('order_id', $order->id)->get();
            $summary = $items->map(fn ($i) => "{$i->quantity}x {$i->product_name}")->implode(' + ');

            return [
                'id' => (string) $order->id,
                'code' => $order->code,
                'studentId' => (string) $order->student_id,
                'studentName' => $order->student_name,
                'barName' => $order->bar_name,
                'status' => $order->status,
                'totalPrice' => Currency::convertFromBase((float) $order->total_amount, $currency),
                'totalQuantity' => (int) $order->total_quantity,
                'paymentMethod' => $order->payment_method,
                'pickupLabel' => $order->pickup_label,
                'itemsSummary' => $summary ?: 'Consumo escolar',
                'createdAt' => $order->created_at,
            ];
        })->values();

        $alerts = [];
        foreach ($children as $child) {
            $childThreshold = (float) ($child['lowBalanceThreshold'] ?? $currency['low_balance_threshold'] ?? 5.0);
            if ($child['availableBalance'] < $childThreshold) {
                $alerts[] = [
                    'id' => "low-balance-{$child['id']}",
                    'type' => 'low_balance',
                    'childId' => $child['id'],
                    'title' => "Saldo bajo en {$child['name']}",
                    'message' => 'Considera recargar para cubrir sus próximos recreos.',
                ];
            }
            if ($child['purchaseStatus'] !== 'enabled') {
                $alerts[] = [
                    'id' => "paused-{$child['id']}",
                    'type' => 'paused',
                    'childId' => $child['id'],
                    'title' => "Compras pausadas para {$child['name']}",
                    'message' => 'Puedes reactivarlas en cualquier momento desde Controles.',
                ];
            }
        }

        // Nutrition / category consumption breakdown across children
        $categoryRows = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->leftJoin('products', 'products.id', '=', 'order_items.product_id')
            ->whereIn('orders.student_id', $childIds)
            ->where('orders.status', '!=', 'cancelled')
            ->select(
                DB::raw("COALESCE(products.category, 'Otros') as category"),
                DB::raw('SUM(order_items.subtotal) as total_amount'),
                DB::raw('SUM(order_items.quantity) as items_count')
            )
            ->groupBy('category')
            ->orderByDesc('total_amount')
            ->get();

        $totalCatAmount = (float) $categoryRows->sum('total_amount');
        $categoryBreakdown = $categoryRows->map(fn ($row) => [
            'category' => $row->category,
            'amount' => Currency::convertFromBase((float) $row->total_amount, $currency),
            'itemsCount' => (int) $row->items_count,
            'percent' => $totalCatAmount > 0 ? (int) round(((float) $row->total_amount / $totalCatAmount) * 100) : 0,
        ])->values();

        // Wallet recharge history
        $topUps = DB::table('wallet_transactions')
            ->whereIn('student_id', $childIds)
            ->orderByDesc('created_at')
            ->limit(25)
            ->get()
            ->map(fn ($tx) => [
                'id' => (string) $tx->id,
                'studentId' => (string) $tx->student_id,
                'studentName' => $tx->student_name,
                'amount' => Currency::convertFromBase((float) $tx->amount, $currency),
                'note' => $tx->note ?? 'Recarga de saldo',
                'createdAt' => $tx->created_at,
            ])
            ->values();

        $familyBalance = round((float) $children->sum('availableBalance'), (int) $currency['decimals']);
        $totalSpentToday = round((float) $children->sum('spentToday'), (int) $currency['decimals']);

        return response()->json([
            'currency' => Currency::meta($currency),
            'familyBalance' => $familyBalance,
            'totalSpentToday' => $totalSpentToday,
            'children' => $children,
            'recentOrders' => $recentOrders,
            'topUps' => $topUps,
            'categoryBreakdown' => $categoryBreakdown,
            'alerts' => $alerts,
        ]);
    }

    public function topUpChildBalance(Request $request, int $childId): JsonResponse
    {
        $currency = Currency::active($request);
        /** @var User|null $guardian */
        $guardian = $request->user();
        $institutionId = $guardian?->institution_id ?: 'demo-school';

        $child = User::where('id', $childId)
            ->where('role', 'student')
            ->where('institution_id', $institutionId)
            ->first();

        if (! $child) {
            return response()->json(['error' => 'Estudiante no encontrado.'], 404);
        }

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:'.$currency['min_amount'], 'max:'.$currency['max_amount']],
            'note' => ['nullable', 'string', 'max:100'],
        ]);

        $amountBase = Currency::convertToBase((float) $validated['amount'], $currency);
        $entry = WalletLedgerService::credit(
            student: $child,
            amountUsd: $amountBase,
            type: 'topup',
            actorId: $guardian?->id,
            guardianId: $guardian?->id,
            note: $validated['note'] ?? 'Recarga desde panel familiar',
            request: $request,
        );

        ConsentLogger::record(
            institutionId: $institutionId,
            guardianId: $guardian?->id,
            studentId: $child->id,
            action: 'balance_topup',
            scope: 'wallet',
            details: [
                'amountUsd' => $amountBase,
                'balanceBeforeUsd' => $entry->balance_before,
                'balanceAfterUsd' => $entry->balance_after,
            ],
            request: $request,
        );

        $convertedBalance = Currency::convertFromBase((float) $child->available_balance, $currency);

        RealtimeBroadcaster::emit('balance', 'topup', [
            'studentId' => (string) $child->id,
            'studentName' => $child->name,
            'amount' => round((float) $validated['amount'], (int) $currency['decimals']),
            'availableBalance' => $convertedBalance,
            'currencyCode' => $currency['code'],
        ]);

        return response()->json([
            'ok' => true,
            'currency' => Currency::meta($currency),
            'amount' => round((float) $validated['amount'], (int) $currency['decimals']),
            'child' => [
                'id' => (string) $child->id,
                'name' => $child->name,
                'availableBalance' => $convertedBalance,
            ],
        ]);
    }

    public function updateChildControls(Request $request, int $childId): JsonResponse
    {
        $currency = Currency::active($request);
        /** @var User|null $guardian */
        $guardian = $request->user();
        $institutionId = $guardian?->institution_id ?: 'demo-school';

        $child = User::where('id', $childId)
            ->where('role', 'student')
            ->where('institution_id', $institutionId)
            ->first();

        if (! $child) {
            return response()->json(['error' => 'Estudiante no encontrado.'], 404);
        }

        $validated = $request->validate([
            'dailyLimit' => ['sometimes', 'numeric', 'min:0', 'max:'.$currency['max_amount']],
            'purchaseStatus' => ['sometimes', 'in:enabled,paused,suspended'],
            'restrictions' => ['sometimes', 'array'],
            'allowedSlots' => ['sometimes', 'array'],
            'lowBalanceThreshold' => ['sometimes', 'numeric', 'min:0', 'max:'.$currency['max_amount']],
            'notifyOnPurchase' => ['sometimes', 'boolean'],
        ]);

        $previousStatus = $child->purchase_status;

        if (array_key_exists('dailyLimit', $validated)) {
            $child->daily_limit = Currency::convertToBase((float) $validated['dailyLimit'], $currency);
        }
        if (array_key_exists('purchaseStatus', $validated)) {
            $child->purchase_status = $validated['purchaseStatus'];
        }
        if (array_key_exists('restrictions', $validated)) {
            $child->restrictions = $validated['restrictions'];
        }
        if (array_key_exists('allowedSlots', $validated)) {
            $child->allowed_slots = array_values($validated['allowedSlots']);
        }
        if (array_key_exists('lowBalanceThreshold', $validated)) {
            $child->low_balance_threshold = Currency::convertToBase((float) $validated['lowBalanceThreshold'], $currency);
        }
        if (array_key_exists('notifyOnPurchase', $validated)) {
            $child->notify_on_purchase = (bool) $validated['notifyOnPurchase'];
        }

        $child->save();
        $child->syncNormalizedStudentData($guardian?->id);

        // LOPDP Ecuador Audit Trail
        if (array_key_exists('restrictions', $validated)) {
            ConsentLogger::record(
                institutionId: $institutionId,
                guardianId: $guardian?->id,
                studentId: $child->id,
                action: 'allergies_updated',
                scope: 'minor_health_allergies',
                details: ['restrictions' => $child->restrictions ?? []],
                request: $request,
            );
        }
        if (array_key_exists('purchaseStatus', $validated) && $validated['purchaseStatus'] !== $previousStatus) {
            ConsentLogger::record(
                institutionId: $institutionId,
                guardianId: $guardian?->id,
                studentId: $child->id,
                action: $validated['purchaseStatus'] === 'enabled' ? 'carnet_resumed' : 'carnet_paused',
                scope: 'carnet_security',
                details: ['from' => $previousStatus, 'to' => $validated['purchaseStatus']],
                request: $request,
            );
        }
        if (
            array_key_exists('dailyLimit', $validated)
            || array_key_exists('allowedSlots', $validated)
            || array_key_exists('lowBalanceThreshold', $validated)
            || array_key_exists('notifyOnPurchase', $validated)
        ) {
            ConsentLogger::record(
                institutionId: $institutionId,
                guardianId: $guardian?->id,
                studentId: $child->id,
                action: 'controls_updated',
                scope: 'minor_controls',
                details: [
                    'dailyLimit' => $child->daily_limit,
                    'allowedSlots' => $child->allowed_slots,
                    'lowBalanceThreshold' => $child->low_balance_threshold,
                    'notifyOnPurchase' => $child->notify_on_purchase,
                ],
                request: $request,
            );
        }

        $convertedLimit = Currency::convertFromBase((float) $child->daily_limit, $currency);
        $convertedBalance = Currency::convertFromBase((float) $child->available_balance, $currency);
        $convertedThreshold = Currency::convertFromBase((float) ($child->low_balance_threshold ?? 5.0), $currency);

        RealtimeBroadcaster::emit('balance', 'controls_updated', [
            'studentId' => (string) $child->id,
            'purchaseStatus' => $child->purchase_status,
            'dailyLimit' => $convertedLimit,
        ]);

        return response()->json([
            'currency' => Currency::meta($currency),
            'child' => [
                'id' => (string) $child->id,
                'name' => $child->name,
                'course' => $child->course,
                'purchaseStatus' => $child->purchase_status,
                'dailyLimit' => $convertedLimit,
                'availableBalance' => $convertedBalance,
                'restrictions' => $child->restrictions ?? [],
                'allowedSlots' => $child->allowed_slots ?? ['asap', 'recreo', 'almuerzo'],
                'lowBalanceThreshold' => $convertedThreshold,
                'notifyOnPurchase' => (bool) ($child->notify_on_purchase ?? true),
            ],
        ]);
    }

    public function guardianCreateOrderForChild(Request $request, int $childId): JsonResponse
    {
        $currency = Currency::active($request);
        $child = User::where('id', $childId)->where('role', 'student')->first();

        if (! $child) {
            return response()->json(['error' => 'Estudiante no encontrado.'], 404);
        }

        $validated = $request->validate([
            'pickupSlot' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.productId' => ['required', 'string'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10'],
        ]);

        $pickupLabels = [
            'asap' => 'Lo antes posible',
            'recreo' => 'Recreo 10:30',
            'almuerzo' => 'Almuerzo 12:45',
        ];
        $pickupSlot = $validated['pickupSlot'] ?? 'recreo';
        $pickupLabel = $pickupLabels[$pickupSlot] ?? 'Recreo 10:30';

        $productIds = collect($validated['items'])->pluck('productId')->unique()->values();
        $products = DB::table('products')->whereIn('id', $productIds)->get()->keyBy('id');

        $totalAmountBase = 0.0;
        $totalQuantity = 0;
        $lineItems = [];

        foreach ($validated['items'] as $entry) {
            $product = $products->get($entry['productId']);
            if (! $product || ! $product->is_available) {
                return response()->json([
                    'error' => 'Uno de los productos seleccionados no está disponible.',
                ], 422);
            }
            $qty = (int) $entry['quantity'];
            $unitPrice = round((float) $product->price, 2);
            $subtotal = round($unitPrice * $qty, 2);
            $totalAmountBase = round($totalAmountBase + $subtotal, 2);
            $totalQuantity += $qty;
            $lineItems[] = [
                'product_id' => $product->id,
                'product_name' => $product->name,
                'unit_price' => $unitPrice,
                'quantity' => $qty,
                'subtotal' => $subtotal,
            ];
        }

        if (WalletLedgerService::ledgerBalance($child->id) < $totalAmountBase) {
            return response()->json([
                'error' => "Saldo insuficiente en la cuenta de {$child->name}.",
                'code' => 'LIMIT_EXCEEDED',
            ], 422);
        }

        $code = 'ML-'.random_int(100000, 999999);
        $qrToken = 'QR-'.Str::upper(Str::random(12));
        $guardian = $request->user();
        $institutionId = $child->institution_id ?: 'demo-school';
        $requestId = $request->attributes->get('request_id');

        DB::transaction(function () use (
            $child,
            $guardian,
            $institutionId,
            $code,
            $qrToken,
            $totalAmountBase,
            $totalQuantity,
            $pickupSlot,
            $pickupLabel,
            $lineItems,
            $requestId,
            $request
        ) {
            $orderId = DB::table('orders')->insertGetId([
                'institution_id' => $institutionId,
                'code' => $code,
                'bar_id' => 'bar-central',
                'bar_name' => 'Bar central',
                'student_id' => $child->id,
                'student_name' => $child->name,
                'status' => 'ready',
                'total_amount' => $totalAmountBase,
                'currency_code' => 'USD',
                'total_quantity' => $totalQuantity,
                'payment_method' => 'monthly_charge',
                'pickup_slot' => $pickupSlot,
                'pickup_label' => $pickupLabel,
                'qr_token' => $qrToken,
                'channel' => 'app',
                'request_id' => $requestId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($lineItems as $line) {
                DB::table('order_items')->insert([
                    ...$line,
                    'order_id' => $orderId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            WalletLedgerService::debit(
                student: $child,
                amountUsd: $totalAmountBase,
                type: 'purchase',
                actorId: $guardian?->id,
                guardianId: $guardian?->id ?? $child->guardian_id,
                orderId: $orderId,
                note: "Pre-orden tutor #{$code}",
                request: $request,
            );

            AuditLogger::orderEvent(
                orderId: $orderId,
                fromStatus: null,
                toStatus: 'ready',
                actorId: $guardian?->id,
                note: 'Pre-orden programada por tutor',
                request: $request,
            );
        });

        $totalDisplay = Currency::convertFromBase($totalAmountBase, $currency);

        RealtimeBroadcaster::emit('orders', 'created', [
            'code' => $code,
            'studentId' => (string) $child->id,
            'studentName' => $child->name,
            'status' => 'ready',
            'totalAmount' => $totalDisplay,
            'currencyCode' => $currency['code'],
        ]);

        return response()->json([
            'ok' => true,
            'currency' => Currency::meta($currency),
            'code' => $code,
            'studentName' => $child->name,
            'pickupLabel' => $pickupLabel,
            'totalPrice' => $totalDisplay,
            'totalQuantity' => $totalQuantity,
        ], 201);
    }

    public function barQueue(Request $request): JsonResponse
    {
        $currency = Currency::active($request);
        $orders = DB::table('orders')
            ->whereIn('status', ['pending', 'accepted', 'ready'])
            ->orderByDesc('created_at')
            ->get();

        $counts = [
            'pending' => $orders->where('status', 'pending')->count(),
            'accepted' => $orders->where('status', 'accepted')->count(),
            'ready' => $orders->where('status', 'ready')->count(),
            'totalActive' => $orders->count(),
        ];

        $list = $orders->map(function ($order) use ($currency) {
            $items = DB::table('order_items')->where('order_id', $order->id)->get();
            $summary = $items->map(fn ($i) => "{$i->quantity}x {$i->product_name}")->implode(' + ');

            return [
                'code' => $order->code,
                'student' => $order->student_name,
                'slot' => $order->pickup_label,
                'status' => $order->status,
                'totalPrice' => Currency::convertFromBase((float) $order->total_amount, $currency),
                'itemsSummary' => $summary,
                'createdAt' => $order->created_at,
            ];
        })->values();

        return response()->json([
            'currency' => Currency::meta($currency),
            'counts' => $counts,
            'averagePrepMinutes' => 8,
            'orders' => $list,
        ]);
    }

    public function updateOrderStatus(Request $request, string $code): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:pending,accepted,ready,delivered,rejected,cancelled'],
        ]);

        $order = DB::table('orders')->where('code', $code)->first();

        if (! $order) {
            return response()->json(['error' => 'Orden no encontrada.'], 404);
        }

        $previousStatus = $order->status;
        $actorId = $request->user()?->id;

        DB::table('orders')
            ->where('id', $order->id)
            ->update([
                'status' => $validated['status'],
                'delivered_by' => $validated['status'] === 'delivered' ? $actorId : $order->delivered_by,
                'delivered_at' => $validated['status'] === 'delivered' ? now() : $order->delivered_at,
                'updated_at' => now(),
            ]);

        AuditLogger::orderEvent(
            orderId: (int) $order->id,
            fromStatus: $previousStatus,
            toStatus: $validated['status'],
            actorId: $actorId,
            request: $request,
        );

        if ($validated['status'] === 'ready' && $order->student_id) {
            PushNotificationService::sendToUser(
                (int) $order->student_id,
                "¡Pedido #{$code} listo!",
                'Acércate al mostrador y muestra tu pase QR para retirar.',
                ['type' => 'order_ready', 'orderCode' => $code]
            );
        }

        RealtimeBroadcaster::emit('orders', 'status_updated', [
            'code' => $code,
            'status' => $validated['status'],
        ]);

        return response()->json([
            'ok' => true,
            'code' => $code,
            'status' => $validated['status'],
        ]);
    }

    public function validateQr(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['nullable', 'string'],
            'qrToken' => ['nullable', 'string'],
        ]);

        $order = DB::table('orders')
            ->when($validated['code'] ?? null, fn ($q, $c) => $q->where('code', $c))
            ->when($validated['qrToken'] ?? null, fn ($q, $t) => $q->orWhere('qr_token', $t))
            ->first();

        if (! $order) {
            return response()->json(['error' => 'Código QR inválido o no encontrado.'], 404);
        }

        if ($order->status === 'delivered') {
            return response()->json(['error' => 'Este código QR ya fue entregado.'], 409);
        }

        if ($order->student_id) {
            $student = User::find($order->student_id);
            if ($student && $student->purchase_status !== 'enabled') {
                return response()->json([
                    'error' => 'El carnet y las compras de este estudiante están pausados por su tutor.',
                    'code' => 'PURCHASES_PAUSED',
                ], 422);
            }
        }

        $actorId = $request->user()?->id;
        $previousStatus = $order->status;

        DB::table('orders')->where('id', $order->id)->update([
            'status' => 'delivered',
            'delivered_by' => $actorId,
            'delivered_at' => now(),
            'updated_at' => now(),
        ]);

        AuditLogger::orderEvent(
            orderId: (int) $order->id,
            fromStatus: $previousStatus,
            toStatus: 'delivered',
            actorId: $actorId,
            note: 'Entrega validada con escáner QR',
            request: $request,
        );

        RealtimeBroadcaster::emit('orders', 'delivered', [
            'code' => $order->code,
            'studentId' => (string) $order->student_id,
            'studentName' => $order->student_name,
            'status' => 'delivered',
        ]);

        $currency = Currency::active($request);

        return response()->json([
            'ok' => true,
            'currency' => Currency::meta($currency),
            'code' => $order->code,
            'studentName' => $order->student_name,
            'totalAmount' => Currency::convertFromBase((float) $order->total_amount, $currency),
            'status' => 'delivered',
        ]);
    }

    public function toggleProductAvailability(Request $request, string $productId): JsonResponse
    {
        $product = DB::table('products')->where('id', $productId)->first();

        if (! $product) {
            return response()->json(['error' => 'Producto no encontrado.'], 404);
        }

        $next = $request->has('isAvailable')
            ? $request->boolean('isAvailable')
            : ! (bool) $product->is_available;

        DB::table('products')->where('id', $productId)->update([
            'is_available' => $next,
            'updated_at' => now(),
        ]);

        RealtimeBroadcaster::emit('catalog', 'availability_changed', [
            'productId' => $productId,
            'isAvailable' => $next,
        ]);

        return response()->json([
            'id' => $productId,
            'isAvailable' => $next,
        ]);
    }

    public function posOverview(Request $request): JsonResponse
    {
        $currency = Currency::active($request);
        $todayOrders = DB::table('orders')->orderByDesc('created_at')->get();

        $recentTickets = $todayOrders->take(8)->map(function ($order) use ($currency) {
            $itemsCount = (int) $order->total_quantity;
            return [
                'code' => $order->code,
                'studentName' => $order->student_name,
                'totalAmount' => Currency::convertFromBase((float) $order->total_amount, $currency),
                'totalQuantity' => $itemsCount,
                'paymentMethod' => $order->payment_method,
                'channel' => $order->channel,
                'createdAt' => $order->created_at,
            ];
        })->values();

        return response()->json([
            'currency' => Currency::meta($currency),
            'cashierName' => 'Ana Gómez',
            'openedAt' => '07:05',
            'totalSales' => Currency::convertFromBase((float) $todayOrders->sum('total_amount'), $currency),
            'ticketsCount' => $todayOrders->count(),
            'cashSales' => Currency::convertFromBase((float) $todayOrders->where('payment_method', 'cash')->sum('total_amount'), $currency),
            'monthlySales' => Currency::convertFromBase((float) $todayOrders->where('payment_method', 'monthly_charge')->sum('total_amount'), $currency),
            'recentTickets' => $recentTickets,
        ]);
    }

    public function posStudents(Request $request): JsonResponse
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
                        ->orWhereRaw('LOWER(course) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(username) LIKE ?', [$like]);
                });
            });

        $total = (clone $baseQuery)->count();
        $lastPage = max(1, (int) ceil($total / $perPage));

        $students = $baseQuery
            ->orderBy('name')
            ->forPage($page, $perPage)
            ->get()
            ->map(fn (User $s) => [
                'id' => (string) $s->id,
                'name' => $s->name,
                'course' => $s->course,
                'purchaseStatus' => $s->purchase_status,
                'availableBalance' => Currency::convertFromBase((float) $s->available_balance, $currency),
            ])
            ->values();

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

    public function posTickets(Request $request): JsonResponse
    {
        $currency = Currency::active($request);
        $q = strtolower(trim((string) $request->query('q', '')));
        $method = trim((string) $request->query('method', ''));
        $page = max(1, (int) $request->query('page', 1));
        $perPage = min(100, max(1, (int) $request->query('per_page', 20)));

        $baseQuery = DB::table('orders')
            ->when($method !== '' && $method !== 'all', function ($query) use ($method) {
                $query->where('payment_method', $method);
            })
            ->when($q !== '', function ($query) use ($q) {
                $like = "%{$q}%";
                $query->where(function ($sub) use ($like) {
                    $sub->whereRaw('LOWER(code) LIKE ?', [$like])
                        ->orWhereRaw("LOWER(COALESCE(student_name, '')) LIKE ?", [$like]);
                });
            });

        $total = (clone $baseQuery)->count();
        $lastPage = max(1, (int) ceil($total / $perPage));

        $tickets = $baseQuery
            ->orderByDesc('created_at')
            ->forPage($page, $perPage)
            ->get()
            ->map(fn ($row) => [
                'code' => (string) $row->code,
                'studentName' => $row->student_name ? (string) $row->student_name : 'Consumidor final',
                'totalAmount' => Currency::convertFromBase((float) $row->total_amount, $currency),
                'totalQuantity' => (int) $row->total_quantity,
                'paymentMethod' => (string) $row->payment_method,
                'channel' => (string) ($row->channel ?? 'app'),
                'createdAt' => (string) $row->created_at,
            ])
            ->values();

        return response()->json([
            'currency' => Currency::meta($currency),
            'tickets' => $tickets,
            'pagination' => [
                'page' => $page,
                'perPage' => $perPage,
                'total' => $total,
                'lastPage' => $lastPage,
                'hasMore' => $page < $lastPage,
            ],
        ]);
    }

    public function guardianActivity(Request $request): JsonResponse
    {
        /** @var User $guardian */
        $guardian = $request->user();
        $currency = Currency::active($request);
        $page = max(1, (int) $request->query('page', 1));
        $perPage = min(100, max(1, (int) $request->query('per_page', 15)));
        $childIdFilter = trim((string) $request->query('child_id', ''));

        $children = User::where('guardian_id', $guardian->id)->get(['id', 'name']);
        $childIds = $children->pluck('id')->all();
        $namesById = $children->pluck('name', 'id')->all();

        if ($childIdFilter !== '' && in_array((int) $childIdFilter, $childIds, true)) {
            $childIds = [(int) $childIdFilter];
        }

        if (empty($childIds)) {
            return response()->json([
                'currency' => Currency::meta($currency),
                'orders' => [],
                'pagination' => [
                    'page' => 1,
                    'perPage' => $perPage,
                    'total' => 0,
                    'lastPage' => 1,
                    'hasMore' => false,
                ],
            ]);
        }

        $baseQuery = DB::table('orders')
            ->whereIn('student_id', $childIds);

        $total = (clone $baseQuery)->count();
        $lastPage = max(1, (int) ceil($total / $perPage));

        $orderRows = $baseQuery
            ->orderByDesc('created_at')
            ->forPage($page, $perPage)
            ->get();

        $orderIds = $orderRows->pluck('id')->all();
        $itemsByOrder = DB::table('order_items')
            ->whereIn('order_id', $orderIds)
            ->get()
            ->groupBy('order_id');

        $orders = $orderRows->map(function ($row) use ($currency, $namesById, $itemsByOrder) {
            $items = $itemsByOrder->get($row->id, collect());
            $summary = $items
                ->map(fn ($i) => "{$i->quantity}x {$i->product_name}")
                ->implode(' · ');

            return [
                'id' => (string) $row->id,
                'code' => (string) $row->code,
                'studentId' => (string) $row->student_id,
                'studentName' => (string) ($namesById[$row->student_id] ?? 'Estudiante'),
                'barName' => (string) ($row->bar_name ?? 'Bar central'),
                'status' => (string) $row->status,
                'totalPrice' => Currency::convertFromBase((float) $row->total_amount, $currency),
                'totalQuantity' => (int) $row->total_quantity,
                'paymentMethod' => (string) $row->payment_method,
                'pickupLabel' => (string) ($row->pickup_label ?? 'Recreo 10:30'),
                'itemsSummary' => $summary !== '' ? $summary : 'Pedido escolar',
                'createdAt' => (string) $row->created_at,
            ];
        })->values();

        return response()->json([
            'currency' => Currency::meta($currency),
            'orders' => $orders,
            'pagination' => [
                'page' => $page,
                'perPage' => $perPage,
                'total' => $total,
                'lastPage' => $lastPage,
                'hasMore' => $page < $lastPage,
            ],
        ]);
    }

    public function posCreateSale(Request $request): JsonResponse
    {
        $currency = Currency::active($request);
        $validated = $request->validate([
            'studentId' => ['nullable', 'integer'],
            'totalAmount' => ['nullable', 'numeric', 'min:'.$currency['min_amount']],
            'paymentMethod' => ['nullable', 'in:cash,monthly_charge'],
            'amountReceived' => ['nullable', 'numeric', 'min:0'],
            'items' => ['nullable', 'array'],
            'items.*.productId' => ['required_with:items', 'string'],
            'items.*.quantity' => ['required_with:items', 'integer', 'min:1', 'max:50'],
        ]);

        $cashier = $request->user();
        $institutionId = $cashier?->institution_id ?: 'demo-school';

        $student = isset($validated['studentId'])
            ? User::where('id', $validated['studentId'])
                ->where('institution_id', $institutionId)
                ->first()
            : null;

        $paymentMethod = $validated['paymentMethod'] ?? 'cash';

        if ($student && $student->purchase_status !== 'enabled' && $paymentMethod === 'monthly_charge') {
            return response()->json([
                'error' => 'Las compras de este estudiante están pausadas por su tutor.',
                'code' => 'PURCHASES_PAUSED',
            ], 422);
        }

        $lineItems = [];
        $totalAmountBase = 0.0;
        $totalQuantity = 0;

        if (! empty($validated['items'])) {
            $productIds = collect($validated['items'])->pluck('productId')->unique()->values();
            $products = DB::table('products')->whereIn('id', $productIds)->get()->keyBy('id');

            foreach ($validated['items'] as $entry) {
                $product = $products->get($entry['productId']);
                if (! $product) {
                    return response()->json([
                        'error' => 'Uno de los productos seleccionados no existe.',
                        'code' => 'PRODUCT_UNAVAILABLE',
                    ], 422);
                }
                $qty = (int) $entry['quantity'];
                $unitPrice = round((float) $product->price, 2);
                $subtotal = round($unitPrice * $qty, 2);
                $totalAmountBase = round($totalAmountBase + $subtotal, 2);
                $totalQuantity += $qty;
                $lineItems[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'unit_price' => $unitPrice,
                    'quantity' => $qty,
                    'subtotal' => $subtotal,
                ];
            }
        } else {
            $totalAmountBase = Currency::convertToBase((float) ($validated['totalAmount'] ?? 0), $currency);
            $totalQuantity = 1;
        }

        if ($totalAmountBase < 0.01) {
            return response()->json([
                'error' => 'Agrega al menos un producto o un monto válido.',
            ], 422);
        }

        $idempotencyKey = WalletLedgerService::extractIdempotencyKey($request);
        if ($idempotencyKey !== null) {
            $existingTx = WalletTransaction::where('idempotency_key', $idempotencyKey)->first();
            if ($existingTx && $existingTx->order_id) {
                $existingOrder = DB::table('orders')->where('id', $existingTx->order_id)->first();
                if ($existingOrder) {
                    $existingDisplay = Currency::convertFromBase((float) $existingOrder->total_amount, $currency);

                    return response()->json([
                        'ok' => true,
                        'idempotentReplay' => true,
                        'currency' => Currency::meta($currency),
                        'code' => $existingOrder->code,
                        'studentName' => $existingOrder->student_name,
                        'totalAmount' => $existingDisplay,
                        'totalQuantity' => (int) $existingOrder->total_quantity,
                        'paymentMethod' => $existingOrder->payment_method,
                        'amountReceived' => $existingDisplay,
                        'changeAmount' => 0.0,
                        'items' => [],
                    ], 200);
                }
            }
        }

        if ($paymentMethod === 'monthly_charge') {
            if (! $student) {
                return response()->json([
                    'error' => 'Selecciona un estudiante para cobrar a mensualidad.',
                ], 422);
            }
            if (WalletLedgerService::ledgerBalance($student->id) < $totalAmountBase) {
                return response()->json([
                    'error' => 'Saldo disponible insuficiente en la cuenta del estudiante.',
                    'code' => 'LIMIT_EXCEEDED',
                ], 422);
            }
        }

        $code = 'POS-'.random_int(100000, 999999);
        $totalAmountDisplay = Currency::convertFromBase($totalAmountBase, $currency);
        $amountReceived = isset($validated['amountReceived'])
            ? round((float) $validated['amountReceived'], (int) $currency['decimals'])
            : $totalAmountDisplay;
        $changeAmount = $paymentMethod === 'cash'
            ? round(max(0, $amountReceived - $totalAmountDisplay), (int) $currency['decimals'])
            : 0.0;
        $requestId = $request->attributes->get('request_id');

        try {
            DB::transaction(function () use (
                $code,
                $institutionId,
                $cashier,
                $student,
                $totalAmountBase,
                $totalQuantity,
                $paymentMethod,
                $lineItems,
                $requestId,
                $request,
                $idempotencyKey
            ) {
                $orderId = DB::table('orders')->insertGetId([
                    'institution_id' => $institutionId,
                    'code' => $code,
                    'bar_id' => $cashier?->bar_id ?: 'bar-central',
                    'bar_name' => 'Bar central',
                    'student_id' => $student?->id,
                    'cashier_id' => $cashier?->id,
                    'delivered_by' => $cashier?->id,
                    'delivered_at' => now(),
                    'student_name' => $student?->name ?? 'Venta presencial',
                    'status' => 'delivered',
                    'total_amount' => $totalAmountBase,
                    'currency_code' => 'USD',
                    'total_quantity' => $totalQuantity,
                    'payment_method' => $paymentMethod,
                    'pickup_slot' => 'asap',
                    'pickup_label' => 'Mostrador',
                    'qr_token' => 'POS-'.Str::upper(Str::random(10)),
                    'channel' => 'pos',
                    'request_id' => $requestId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                foreach ($lineItems as $line) {
                    DB::table('order_items')->insert([
                        ...$line,
                        'order_id' => $orderId,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                if ($paymentMethod === 'monthly_charge' && $student) {
                    WalletLedgerService::debit(
                        student: $student,
                        amountUsd: $totalAmountBase,
                        type: 'purchase',
                        actorId: $cashier?->id,
                        guardianId: $student->guardian_id,
                        orderId: $orderId,
                        note: "Venta POS #{$code}",
                        request: $request,
                        idempotencyKey: $idempotencyKey,
                    );
                }

                AuditLogger::orderEvent(
                    orderId: $orderId,
                    fromStatus: null,
                    toStatus: 'delivered',
                    actorId: $cashier?->id,
                    note: 'Venta directa en caja POS',
                    request: $request,
                );
            });
        } catch (RuntimeException $e) {
            if ($e->getMessage() === 'INSUFFICIENT_BALANCE') {
                return response()->json([
                    'error' => 'Saldo disponible insuficiente en la cuenta del estudiante.',
                    'code' => 'LIMIT_EXCEEDED',
                ], 422);
            }
            throw $e;
        }

        if ($student && $student->guardian_id && ($student->notify_on_purchase ?? true)) {
            $displayAmount = Currency::format($totalAmountDisplay, $currency);
            PushNotificationService::sendToUser(
                (int) $student->guardian_id,
                "Consumo en bar — {$student->name}",
                "Ticket #{$code} por {$displayAmount}.",
                ['type' => 'pos_purchase', 'orderCode' => $code, 'studentId' => (string) $student->id]
            );
        }

        RealtimeBroadcaster::emit('orders', 'pos_sale', [
            'code' => $code,
            'studentId' => $student ? (string) $student->id : null,
            'totalAmount' => $totalAmountDisplay,
            'currencyCode' => $currency['code'],
        ]);

        return response()->json([
            'ok' => true,
            'currency' => Currency::meta($currency),
            'code' => $code,
            'studentName' => $student?->name ?? 'Venta presencial',
            'totalAmount' => $totalAmountDisplay,
            'totalQuantity' => $totalQuantity,
            'paymentMethod' => $paymentMethod,
            'amountReceived' => $amountReceived,
            'changeAmount' => $changeAmount,
            'items' => array_map(fn ($i) => [
                'productId' => $i['product_id'],
                'name' => $i['product_name'],
                'unitPrice' => Currency::convertFromBase((float) $i['unit_price'], $currency),
                'quantity' => $i['quantity'],
                'subtotal' => Currency::convertFromBase((float) $i['subtotal'], $currency),
            ], $lineItems),
        ], 201);
    }

    public function adminOverview(Request $request): JsonResponse
    {
        $currency = Currency::active($request);
        $orders = DB::table('orders')->orderByDesc('created_at')->get();
        $productsCount = DB::table('products')->count();
        $unavailableCount = DB::table('products')->where('is_available', false)->count();
        $bar = DB::table('bars')->where('id', 'bar-central')->first();

        $validOrders = $orders->where('status', '!=', 'cancelled');

        $topProducts = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status', '!=', 'cancelled')
            ->select(
                'order_items.product_id as productId',
                'order_items.product_name as name',
                DB::raw('SUM(order_items.quantity) as unitsSold'),
                DB::raw('SUM(order_items.subtotal) as revenue')
            )
            ->groupBy('order_items.product_id', 'order_items.product_name')
            ->orderByDesc('unitsSold')
            ->limit(5)
            ->get()
            ->map(fn ($row) => [
                'productId' => $row->productId,
                'name' => $row->name,
                'unitsSold' => (int) $row->unitsSold,
                'revenue' => Currency::convertFromBase((float) $row->revenue, $currency),
            ])
            ->values();

        $recentOrders = $orders->take(10)->map(fn ($order) => [
            'code' => $order->code,
            'studentName' => $order->student_name,
            'totalPrice' => Currency::convertFromBase((float) $order->total_amount, $currency),
            'totalQuantity' => (int) $order->total_quantity,
            'status' => $order->status,
            'paymentMethod' => $order->payment_method,
            'channel' => $order->channel,
            'createdAt' => $order->created_at,
        ])->values();

        return response()->json([
            'currency' => Currency::meta($currency),
            'revenueToday' => Currency::convertFromBase((float) $validOrders->sum('total_amount'), $currency),
            'cashRevenue' => Currency::convertFromBase((float) $validOrders->where('payment_method', 'cash')->sum('total_amount'), $currency),
            'monthlyRevenue' => Currency::convertFromBase((float) $validOrders->where('payment_method', 'monthly_charge')->sum('total_amount'), $currency),
            'salesCount' => $orders->count(),
            'appOrdersCount' => $orders->where('channel', 'app')->count(),
            'posOrdersCount' => $orders->where('channel', 'pos')->count(),
            'refundsCount' => $orders->where('status', 'cancelled')->count(),
            'activeOrdersCount' => $orders->whereIn('status', ['pending', 'accepted', 'ready'])->count(),
            'incidentsCount' => $unavailableCount,
            'totalProducts' => $productsCount,
            'bar' => $bar ? [
                'id' => $bar->id,
                'name' => $bar->name,
                'isOpen' => (bool) $bar->is_open,
                'nextPickupSlotLabel' => $bar->next_pickup_slot_label,
            ] : [
                'id' => 'bar-central',
                'name' => 'Bar central',
                'isOpen' => true,
                'nextPickupSlotLabel' => 'Recreo 10:30',
            ],
            'topProducts' => $topProducts,
            'recentOrders' => $recentOrders,
        ]);
    }

    public function adminUpdateBarStatus(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'isOpen' => ['required', 'boolean'],
            'nextPickupSlotLabel' => ['nullable', 'string', 'max:60'],
        ]);

        $update = [
            'is_open' => $validated['isOpen'],
            'updated_at' => now(),
        ];

        if (! empty($validated['nextPickupSlotLabel'])) {
            $update['next_pickup_slot_label'] = $validated['nextPickupSlotLabel'];
        }

        DB::table('bars')->where('id', 'bar-central')->update($update);

        $bar = DB::table('bars')->where('id', 'bar-central')->first();

        RealtimeBroadcaster::emit('bar', 'status_updated', [
            'isOpen' => (bool) ($bar?->is_open ?? $validated['isOpen']),
        ]);

        return response()->json([
            'ok' => true,
            'bar' => [
                'id' => $bar?->id ?? 'bar-central',
                'name' => $bar?->name ?? 'Bar central',
                'isOpen' => (bool) ($bar?->is_open ?? $validated['isOpen']),
                'nextPickupSlotLabel' => $bar?->next_pickup_slot_label ?? 'Recreo 10:30',
            ],
        ]);
    }

    public function adminCreateProduct(Request $request): JsonResponse
    {
        $currency = Currency::active($request);
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'category' => ['required', 'in:Combos,Bebidas,Frutas,Salados,Dulces'],
            'price' => ['required', 'numeric', 'min:'.$currency['min_amount'], 'max:'.$currency['max_amount']],
            'subtitle' => ['nullable', 'string', 'max:160'],
            'imageUrl' => ['nullable', 'string', 'max:500'],
        ]);

        $id = Str::slug($validated['name']).'-'.Str::lower(Str::random(4));
        $priceBase = Currency::convertToBase((float) $validated['price'], $currency);

        DB::table('products')->insert([
            'id' => $id,
            'bar_id' => 'bar-central',
            'category' => $validated['category'],
            'name' => trim($validated['name']),
            'subtitle' => $validated['subtitle'] ?? null,
            'price' => $priceBase,
            'currency_code' => 'USD',
            'image_url' => $validated['imageUrl'] ?: 'https://images.unsplash.com/photo-1504674900247-0877df9cc836?w=600&q=80',
            'is_suggested' => false,
            'is_featured_combo' => false,
            'is_available' => true,
            'tags' => json_encode([]),
            'preparation_minutes' => 5,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        RealtimeBroadcaster::emit('catalog', 'product_created', [
            'productId' => $id,
            'name' => trim($validated['name']),
        ]);

        return response()->json([
            'ok' => true,
            'currency' => Currency::meta($currency),
            'product' => [
                'id' => $id,
                'name' => trim($validated['name']),
                'category' => $validated['category'],
                'price' => Currency::convertFromBase($priceBase, $currency),
                'currencyCode' => $currency['code'],
                'isAvailable' => true,
            ],
        ], 201);
    }

    public function adminUpdateProduct(Request $request, string $productId): JsonResponse
    {
        $currency = Currency::active($request);
        $product = DB::table('products')->where('id', $productId)->first();

        if (! $product) {
            return response()->json(['error' => 'Producto no encontrado.'], 404);
        }

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'min:2', 'max:80'],
            'category' => ['sometimes', 'in:Combos,Bebidas,Frutas,Salados,Dulces'],
            'price' => ['sometimes', 'numeric', 'min:'.$currency['min_amount'], 'max:'.$currency['max_amount']],
            'isAvailable' => ['sometimes', 'boolean'],
        ]);

        $update = ['updated_at' => now()];
        if (array_key_exists('name', $validated)) {
            $update['name'] = trim($validated['name']);
        }
        if (array_key_exists('category', $validated)) {
            $update['category'] = $validated['category'];
        }
        if (array_key_exists('price', $validated)) {
            $update['price'] = Currency::convertToBase((float) $validated['price'], $currency);
        }
        if (array_key_exists('isAvailable', $validated)) {
            $update['is_available'] = $validated['isAvailable'];
        }

        DB::table('products')->where('id', $productId)->update($update);
        $fresh = DB::table('products')->where('id', $productId)->first();

        RealtimeBroadcaster::emit('catalog', 'product_updated', [
            'productId' => $fresh->id,
        ]);

        return response()->json([
            'ok' => true,
            'currency' => Currency::meta($currency),
            'product' => [
                'id' => $fresh->id,
                'name' => $fresh->name,
                'category' => $fresh->category,
                'price' => Currency::convertFromBase((float) $fresh->price, $currency),
                'currencyCode' => $currency['code'],
                'isAvailable' => (bool) $fresh->is_available,
            ],
        ]);
    }

    public function adminRefundOrder(Request $request, string $code): JsonResponse
    {
        $currency = Currency::active($request);
        $order = DB::table('orders')->where('code', $code)->first();

        if (! $order) {
            return response()->json(['error' => 'Orden no encontrada.'], 404);
        }

        if ($order->status === 'cancelled') {
            return response()->json(['error' => 'Esta orden ya fue anulada.'], 409);
        }

        $actor = $request->user();
        $previousStatus = $order->status;

        DB::transaction(function () use ($order, $actor, $previousStatus, $request) {
            DB::table('orders')->where('id', $order->id)->update([
                'status' => 'cancelled',
                'updated_at' => now(),
            ]);

            if ($order->payment_method === 'monthly_charge' && $order->student_id && (float) $order->total_amount > 0) {
                $student = User::find($order->student_id);
                if ($student) {
                    WalletLedgerService::credit(
                        student: $student,
                        amountUsd: (float) $order->total_amount,
                        type: 'refund',
                        actorId: $actor?->id,
                        guardianId: $student->guardian_id,
                        orderId: (int) $order->id,
                        note: "Reembolso por anulación #{$order->code}",
                        request: $request,
                    );
                }
            }

            AuditLogger::orderEvent(
                orderId: (int) $order->id,
                fromStatus: $previousStatus,
                toStatus: 'cancelled',
                actorId: $actor?->id,
                note: 'Orden anulada y reembolsada por administración',
                request: $request,
            );

            AuditLogger::log(
                institutionId: $order->institution_id ?? ($actor?->institution_id ?: 'demo-school'),
                actorId: $actor?->id,
                action: 'order_refunded',
                entityType: 'order',
                entityId: $order->code,
                beforeState: ['status' => $previousStatus],
                afterState: ['status' => 'cancelled', 'refundedAmountUsd' => (float) $order->total_amount],
                request: $request,
            );
        });

        $refundedDisplay = Currency::convertFromBase((float) $order->total_amount, $currency);

        RealtimeBroadcaster::emit('orders', 'refunded', [
            'code' => $order->code,
            'studentId' => (string) $order->student_id,
            'refundedAmount' => $refundedDisplay,
            'currencyCode' => $currency['code'],
        ]);

        return response()->json([
            'ok' => true,
            'currency' => Currency::meta($currency),
            'code' => $order->code,
            'refundedAmount' => $refundedDisplay,
            'status' => 'cancelled',
        ]);
    }
}
