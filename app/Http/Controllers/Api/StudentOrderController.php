<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Support\AuditLogger;
use App\Support\Currency;
use App\Support\PushNotificationService;
use App\Support\RealtimeBroadcaster;
use App\Support\WalletLedgerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class StudentOrderController extends Controller
{
    private const PICKUP_LABELS = [
        'asap' => 'Lo antes posible',
        'recreo' => 'Recreo 10:30',
        'almuerzo' => 'Almuerzo 12:45',
    ];

    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $currency = Currency::active($request);

        $page = max(1, (int) $request->query('page', 1));
        $perPage = min(100, max(1, (int) $request->query('per_page', 15)));
        $statusFilter = trim((string) $request->query('status', ''));

        $activeRaw = DB::table('orders')
            ->where('student_id', $user->id)
            ->whereIn('status', ['pending', 'accepted', 'ready'])
            ->orderByDesc('created_at')
            ->first();

        $activeOrder = $activeRaw ? $this->serializeOrder($activeRaw, $currency) : null;

        $baseQuery = DB::table('orders')
            ->where('student_id', $user->id)
            ->when($statusFilter === 'active', function ($q) {
                $q->whereIn('status', ['pending', 'accepted', 'ready']);
            })
            ->when($statusFilter === 'delivered', function ($q) {
                $q->whereIn('status', ['delivered', 'cancelled']);
            });

        $total = (clone $baseQuery)->count();
        $lastPage = max(1, (int) ceil($total / $perPage));

        $orders = $baseQuery
            ->orderByDesc('created_at')
            ->forPage($page, $perPage)
            ->get()
            ->map(fn ($order) => $this->serializeOrder($order, $currency))
            ->values();

        return response()->json([
            'currency' => Currency::meta($currency),
            'activeOrder' => $activeOrder,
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

    public function store(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $currency = Currency::active($request);

        if ($user->purchase_status === 'paused' || $user->purchase_status === 'suspended') {
            return response()->json([
                'error' => 'Tus compras están pausadas por el tutor.',
                'code' => 'PURCHASES_PAUSED',
            ], 422);
        }

        $validated = $request->validate([
            'pickupSlot' => ['nullable', 'string'],
            'paymentMethod' => ['nullable', 'in:cash,monthly_charge'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.productId' => ['required', 'string'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:20'],
        ]);

        $pickupSlot = $validated['pickupSlot'] ?? 'asap';
        $pickupLabel = self::PICKUP_LABELS[$pickupSlot] ?? 'Lo antes posible';
        $paymentMethod = $validated['paymentMethod'] ?? 'cash';

        $institutionId = $user->institution_id ?: 'demo-school';
        $productIds = collect($validated['items'])->pluck('productId')->unique()->values();
        $products = DB::table('products')
            ->where('institution_id', $institutionId)
            ->whereIn('id', $productIds)
            ->get()
            ->keyBy('id');

        $totalAmount = 0.0;
        $totalQuantity = 0;
        $lineItems = [];

        foreach ($validated['items'] as $entry) {
            $product = $products->get($entry['productId']);
            if (! $product || ! $product->is_available) {
                return response()->json([
                    'error' => 'Uno de los productos ya no está disponible.',
                    'code' => 'PRODUCT_UNAVAILABLE',
                ], 422);
            }
            $qty = (int) $entry['quantity'];
            $unitPrice = round((float) $product->price, 2);
            $subtotal = round($unitPrice * $qty, 2);
            $totalAmount = round($totalAmount + $subtotal, 2);
            $totalQuantity += $qty;
            $lineItems[] = [
                'product_id' => $product->id,
                'product_name' => $product->name,
                'unit_price' => $unitPrice,
                'quantity' => $qty,
                'subtotal' => $subtotal,
            ];
        }

        $idempotencyKey = WalletLedgerService::extractIdempotencyKey($request);
        if ($idempotencyKey !== null) {
            $existingTx = WalletTransaction::where('idempotency_key', $idempotencyKey)->first();
            if ($existingTx && $existingTx->order_id) {
                $existingOrder = DB::table('orders')->where('id', $existingTx->order_id)->first();
                if ($existingOrder) {
                    return response()->json([
                        'currency' => Currency::meta($currency),
                        'order' => $this->serializeOrder($existingOrder, $currency),
                        'idempotentReplay' => true,
                    ], 200);
                }
            }
        }

        if ($paymentMethod === 'monthly_charge' && WalletLedgerService::ledgerBalance($user->id) < $totalAmount) {
            return response()->json([
                'error' => 'Saldo disponible insuficiente para este pedido.',
                'code' => 'LIMIT_EXCEEDED',
            ], 422);
        }

        $code = 'ML-'.random_int(100000, 999999);
        $qrToken = 'QR-'.Str::upper(Str::random(12));
        $requestId = $request->attributes->get('request_id');

        try {
            $orderId = DB::transaction(function () use (
                $user,
                $institutionId,
                $code,
                $qrToken,
                $totalAmount,
                $totalQuantity,
                $paymentMethod,
                $pickupSlot,
                $pickupLabel,
                $lineItems,
                $requestId,
                $request,
                $idempotencyKey
            ) {
                $id = DB::table('orders')->insertGetId([
                    'institution_id' => $institutionId,
                    'code' => $code,
                    'bar_id' => 'bar-central',
                    'bar_name' => 'Bar central',
                    'student_id' => $user->id,
                    'student_name' => $user->name,
                    'status' => 'ready',
                    'total_amount' => $totalAmount,
                    'currency_code' => 'USD',
                    'total_quantity' => $totalQuantity,
                    'payment_method' => $paymentMethod,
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
                        'order_id' => $id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                if ($paymentMethod === 'monthly_charge') {
                    WalletLedgerService::debit(
                        student: $user,
                        amountUsd: $totalAmount,
                        type: 'purchase',
                        actorId: $user->id,
                        guardianId: $user->guardian_id,
                        orderId: $id,
                        note: "Pedido #{$code}",
                        request: $request,
                        idempotencyKey: $idempotencyKey,
                    );
                }

                AuditLogger::orderEvent(
                    orderId: $id,
                    fromStatus: null,
                    toStatus: 'ready',
                    actorId: $user->id,
                    note: 'Pedido creado desde app estudiante',
                    request: $request,
                );

                return $id;
            });
        } catch (RuntimeException $e) {
            if ($e->getMessage() === 'INSUFFICIENT_BALANCE') {
                return response()->json([
                    'error' => 'Saldo disponible insuficiente para este pedido.',
                    'code' => 'LIMIT_EXCEEDED',
                ], 422);
            }
            throw $e;
        }

        // Notify guardian via Push if enabled or low balance reached
        if ($user->guardian_id && ($user->notify_on_purchase ?? true)) {
            $displayAmount = Currency::format(Currency::convertFromBase($totalAmount, $currency), $currency);
            PushNotificationService::sendToUser(
                (int) $user->guardian_id,
                "Compra de {$user->name}",
                "Pedido #{$code} por {$displayAmount} ({$pickupLabel}).",
                ['type' => 'student_purchase', 'orderCode' => $code, 'studentId' => (string) $user->id]
            );
        }
        if (
            $paymentMethod === 'monthly_charge'
            && $user->guardian_id
            && (float) $user->available_balance <= (float) ($user->low_balance_threshold ?? 5.0)
        ) {
            $balDisplay = Currency::format(Currency::convertFromBase((float) $user->available_balance, $currency), $currency);
            PushNotificationService::sendToUser(
                (int) $user->guardian_id,
                "Saldo bajo — {$user->name}",
                "El saldo disponible bajó a {$balDisplay}. Recarga cuando gustes desde Mi Lonchera.",
                ['type' => 'low_balance', 'studentId' => (string) $user->id]
            );
        }

        $order = DB::table('orders')->where('id', $orderId)->first();

        RealtimeBroadcaster::emit('orders', 'created', [
            'code' => $code,
            'studentId' => (string) $user->id,
            'studentName' => $user->name,
            'status' => 'ready',
            'totalAmount' => Currency::convertFromBase($totalAmount, $currency),
            'currencyCode' => $currency['code'],
        ]);

        return response()->json([
            'currency' => Currency::meta($currency),
            'order' => $this->serializeOrder($order, $currency),
        ], 201);
    }

    public function show(Request $request, string $code): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $currency = Currency::active($request);
        $order = DB::table('orders')
            ->where('code', $code)
            ->where('student_id', $user->id)
            ->first();

        if (! $order) {
            return response()->json(['error' => 'Orden no encontrada.'], 404);
        }

        return response()->json([
            'currency' => Currency::meta($currency),
            'order' => $this->serializeOrder($order, $currency),
        ]);
    }

    private function serializeOrder(object $order, array $currency): array
    {
        $items = DB::table('order_items')
            ->where('order_id', $order->id)
            ->get()
            ->map(fn ($item) => [
                'id' => $item->product_id,
                'name' => $item->product_name,
                'price' => Currency::convertFromBase((float) $item->unit_price, $currency),
                'quantity' => (int) $item->quantity,
                'subtotal' => Currency::convertFromBase((float) $item->subtotal, $currency),
            ])
            ->values()
            ->all();

        $payload = [
            'type' => 'MI_LONCHERA_ORDER',
            'order_code' => $order->code,
            'qr_token' => $order->qr_token,
            'pickup' => $order->pickup_slot,
            'payment' => $order->payment_method,
            'items' => array_map(fn ($i) => [
                'product_id' => $i['id'],
                'quantity' => $i['quantity'],
            ], $items),
        ];

        return [
            'id' => (string) $order->id,
            'orderId' => $order->code,
            'code' => $order->code,
            'barId' => $order->bar_id,
            'barName' => $order->bar_name,
            'studentName' => $order->student_name,
            'status' => $order->status,
            'totalPrice' => Currency::convertFromBase((float) $order->total_amount, $currency),
            'currencyCode' => $currency['code'],
            'totalQuantity' => (int) $order->total_quantity,
            'paymentMethod' => $order->payment_method,
            'pickupSlot' => $order->pickup_slot,
            'pickupLabel' => $order->pickup_label,
            'qrToken' => $order->qr_token,
            'payloadString' => json_encode($payload),
            'items' => $items,
            'createdAt' => $order->created_at,
        ];
    }
}
