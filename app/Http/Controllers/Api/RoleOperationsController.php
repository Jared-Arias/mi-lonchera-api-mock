<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\RealtimeBroadcaster;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RoleOperationsController extends Controller
{
    public function guardianOverview(Request $request): JsonResponse
    {
        /** @var User $guardian */
        $guardian = $request->user();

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

        $children = $childModels->map(function (User $child) use ($orders) {
            $childOrders = $orders->where('student_id', $child->id);
            $spentToday = (int) $childOrders
                ->where('status', '!=', 'cancelled')
                ->sum('total_amount');

            return [
                'id' => (string) $child->id,
                'name' => $child->name,
                'course' => $child->course,
                'shift' => $child->shift,
                'purchaseStatus' => $child->purchase_status,
                'dailyLimit' => $child->daily_limit,
                'availableBalance' => $child->available_balance,
                'spentToday' => $spentToday,
                'ordersCount' => $childOrders->count(),
                'restrictions' => $child->restrictions ?? [],
            ];
        })->values();

        $recentOrders = $orders->take(20)->map(function ($order) {
            $items = DB::table('order_items')->where('order_id', $order->id)->get();
            $summary = $items->map(fn ($i) => "{$i->quantity}x {$i->product_name}")->implode(' + ');

            return [
                'id' => (string) $order->id,
                'code' => $order->code,
                'studentId' => (string) $order->student_id,
                'studentName' => $order->student_name,
                'barName' => $order->bar_name,
                'status' => $order->status,
                'totalPrice' => (int) $order->total_amount,
                'totalQuantity' => (int) $order->total_quantity,
                'paymentMethod' => $order->payment_method,
                'pickupLabel' => $order->pickup_label,
                'itemsSummary' => $summary ?: 'Consumo escolar',
                'createdAt' => $order->created_at,
            ];
        })->values();

        $alerts = [];
        foreach ($children as $child) {
            if ($child['availableBalance'] < 5000) {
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

        $familyBalance = $children->sum('availableBalance');
        $totalSpentToday = $children->sum('spentToday');

        return response()->json([
            'familyBalance' => $familyBalance,
            'totalSpentToday' => $totalSpentToday,
            'children' => $children,
            'recentOrders' => $recentOrders,
            'alerts' => $alerts,
        ]);
    }

    public function topUpChildBalance(Request $request, int $childId): JsonResponse
    {
        $child = User::where('id', $childId)->where('role', 'student')->first();

        if (! $child) {
            return response()->json(['error' => 'Estudiante no encontrado.'], 404);
        }

        $validated = $request->validate([
            'amount' => ['required', 'integer', 'min:1000', 'max:500000'],
        ]);

        $child->increment('available_balance', $validated['amount']);
        $child->refresh();

        RealtimeBroadcaster::emit('balance', 'topup', [
            'studentId' => (string) $child->id,
            'studentName' => $child->name,
            'amount' => (int) $validated['amount'],
            'availableBalance' => $child->available_balance,
        ]);

        return response()->json([
            'ok' => true,
            'amount' => (int) $validated['amount'],
            'child' => [
                'id' => (string) $child->id,
                'name' => $child->name,
                'availableBalance' => $child->available_balance,
            ],
        ]);
    }

    public function updateChildControls(Request $request, int $childId): JsonResponse
    {
        $child = User::where('id', $childId)->where('role', 'student')->first();

        if (! $child) {
            return response()->json(['error' => 'Estudiante no encontrado.'], 404);
        }

        $validated = $request->validate([
            'dailyLimit' => ['sometimes', 'integer', 'min:0', 'max:500000'],
            'purchaseStatus' => ['sometimes', 'in:enabled,paused,suspended'],
            'restrictions' => ['sometimes', 'array'],
        ]);

        if (array_key_exists('dailyLimit', $validated)) {
            $child->daily_limit = $validated['dailyLimit'];
        }
        if (array_key_exists('purchaseStatus', $validated)) {
            $child->purchase_status = $validated['purchaseStatus'];
        }
        if (array_key_exists('restrictions', $validated)) {
            $child->restrictions = $validated['restrictions'];
        }

        $child->save();

        RealtimeBroadcaster::emit('balance', 'controls_updated', [
            'studentId' => (string) $child->id,
            'purchaseStatus' => $child->purchase_status,
            'dailyLimit' => $child->daily_limit,
        ]);

        return response()->json([
            'child' => [
                'id' => (string) $child->id,
                'name' => $child->name,
                'course' => $child->course,
                'purchaseStatus' => $child->purchase_status,
                'dailyLimit' => $child->daily_limit,
                'availableBalance' => $child->available_balance,
                'restrictions' => $child->restrictions ?? [],
            ],
        ]);
    }

    public function barQueue(): JsonResponse
    {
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

        $list = $orders->map(function ($order) {
            $items = DB::table('order_items')->where('order_id', $order->id)->get();
            $summary = $items->map(fn ($i) => "{$i->quantity}x {$i->product_name}")->implode(' + ');

            return [
                'code' => $order->code,
                'student' => $order->student_name,
                'slot' => $order->pickup_label,
                'status' => $order->status,
                'totalPrice' => (int) $order->total_amount,
                'itemsSummary' => $summary,
                'createdAt' => $order->created_at,
            ];
        })->values();

        return response()->json([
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

        $updated = DB::table('orders')
            ->where('code', $code)
            ->update([
                'status' => $validated['status'],
                'updated_at' => now(),
            ]);

        if (! $updated) {
            return response()->json(['error' => 'Orden no encontrada.'], 404);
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

        DB::table('orders')->where('id', $order->id)->update([
            'status' => 'delivered',
            'updated_at' => now(),
        ]);

        RealtimeBroadcaster::emit('orders', 'delivered', [
            'code' => $order->code,
            'studentId' => (string) $order->student_id,
            'studentName' => $order->student_name,
            'status' => 'delivered',
        ]);

        return response()->json([
            'ok' => true,
            'code' => $order->code,
            'studentName' => $order->student_name,
            'totalAmount' => (int) $order->total_amount,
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

    public function posOverview(): JsonResponse
    {
        $todayOrders = DB::table('orders')->orderByDesc('created_at')->get();

        $recentTickets = $todayOrders->take(8)->map(function ($order) {
            $itemsCount = (int) $order->total_quantity;
            return [
                'code' => $order->code,
                'studentName' => $order->student_name,
                'totalAmount' => (int) $order->total_amount,
                'totalQuantity' => $itemsCount,
                'paymentMethod' => $order->payment_method,
                'channel' => $order->channel,
                'createdAt' => $order->created_at,
            ];
        })->values();

        return response()->json([
            'cashierName' => 'Ana Gómez',
            'openedAt' => '07:05',
            'totalSales' => (int) $todayOrders->sum('total_amount'),
            'ticketsCount' => $todayOrders->count(),
            'cashSales' => (int) $todayOrders->where('payment_method', 'cash')->sum('total_amount'),
            'monthlySales' => (int) $todayOrders->where('payment_method', 'monthly_charge')->sum('total_amount'),
            'recentTickets' => $recentTickets,
        ]);
    }

    public function posStudents(Request $request): JsonResponse
    {
        $q = strtolower(trim((string) $request->query('q', '')));

        $students = User::where('role', 'student')
            ->when($q !== '', function ($query) use ($q) {
                $like = "%{$q}%";
                $query->where(function ($sub) use ($like) {
                    $sub->whereRaw('LOWER(name) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(course) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(username) LIKE ?', [$like]);
                });
            })
            ->get()
            ->map(fn (User $s) => [
                'id' => (string) $s->id,
                'name' => $s->name,
                'course' => $s->course,
                'purchaseStatus' => $s->purchase_status,
                'availableBalance' => $s->available_balance,
            ])
            ->values();

        return response()->json(['students' => $students]);
    }

    public function posCreateSale(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'studentId' => ['nullable', 'integer'],
            'totalAmount' => ['nullable', 'integer', 'min:100'],
            'paymentMethod' => ['nullable', 'in:cash,monthly_charge'],
            'amountReceived' => ['nullable', 'integer', 'min:0'],
            'items' => ['nullable', 'array'],
            'items.*.productId' => ['required_with:items', 'string'],
            'items.*.quantity' => ['required_with:items', 'integer', 'min:1', 'max:50'],
        ]);

        $student = isset($validated['studentId'])
            ? User::find($validated['studentId'])
            : null;

        $paymentMethod = $validated['paymentMethod'] ?? 'cash';

        if ($student && $student->purchase_status !== 'enabled' && $paymentMethod === 'monthly_charge') {
            return response()->json([
                'error' => 'Las compras de este estudiante están pausadas por su tutor.',
                'code' => 'PURCHASES_PAUSED',
            ], 422);
        }

        $lineItems = [];
        $totalAmount = 0;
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
                $subtotal = (int) $product->price * $qty;
                $totalAmount += $subtotal;
                $totalQuantity += $qty;
                $lineItems[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'unit_price' => (int) $product->price,
                    'quantity' => $qty,
                    'subtotal' => $subtotal,
                ];
            }
        } else {
            $totalAmount = (int) ($validated['totalAmount'] ?? 0);
            $totalQuantity = 1;
        }

        if ($totalAmount < 100) {
            return response()->json([
                'error' => 'Agrega al menos un producto o un monto válido.',
            ], 422);
        }

        if ($paymentMethod === 'monthly_charge') {
            if (! $student) {
                return response()->json([
                    'error' => 'Selecciona un estudiante para cobrar a mensualidad.',
                ], 422);
            }
            if ($student->available_balance < $totalAmount) {
                return response()->json([
                    'error' => 'Saldo disponible insuficiente en la cuenta del estudiante.',
                    'code' => 'LIMIT_EXCEEDED',
                ], 422);
            }
        }

        $code = 'POS-'.random_int(100000, 999999);
        $amountReceived = isset($validated['amountReceived']) ? (int) $validated['amountReceived'] : $totalAmount;
        $changeAmount = $paymentMethod === 'cash' ? max(0, $amountReceived - $totalAmount) : 0;

        DB::transaction(function () use (
            $code,
            $student,
            $totalAmount,
            $totalQuantity,
            $paymentMethod,
            $lineItems
        ) {
            $orderId = DB::table('orders')->insertGetId([
                'code' => $code,
                'bar_id' => 'bar-central',
                'bar_name' => 'Bar central',
                'student_id' => $student?->id,
                'student_name' => $student?->name ?? 'Venta presencial',
                'status' => 'delivered',
                'total_amount' => $totalAmount,
                'total_quantity' => $totalQuantity,
                'payment_method' => $paymentMethod,
                'pickup_slot' => 'asap',
                'pickup_label' => 'Mostrador',
                'qr_token' => 'POS-'.Str::upper(Str::random(10)),
                'channel' => 'pos',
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
                $student->decrement('available_balance', $totalAmount);
            }
        });

        RealtimeBroadcaster::emit('orders', 'pos_sale', [
            'code' => $code,
            'studentId' => $student ? (string) $student->id : null,
            'totalAmount' => $totalAmount,
        ]);

        return response()->json([
            'ok' => true,
            'code' => $code,
            'studentName' => $student?->name ?? 'Venta presencial',
            'totalAmount' => $totalAmount,
            'totalQuantity' => $totalQuantity,
            'paymentMethod' => $paymentMethod,
            'amountReceived' => $amountReceived,
            'changeAmount' => $changeAmount,
            'items' => array_map(fn ($i) => [
                'productId' => $i['product_id'],
                'name' => $i['product_name'],
                'unitPrice' => $i['unit_price'],
                'quantity' => $i['quantity'],
                'subtotal' => $i['subtotal'],
            ], $lineItems),
        ], 201);
    }

    public function adminOverview(): JsonResponse
    {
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
                'revenue' => (int) $row->revenue,
            ])
            ->values();

        $recentOrders = $orders->take(10)->map(fn ($order) => [
            'code' => $order->code,
            'studentName' => $order->student_name,
            'totalPrice' => (int) $order->total_amount,
            'totalQuantity' => (int) $order->total_quantity,
            'status' => $order->status,
            'paymentMethod' => $order->payment_method,
            'channel' => $order->channel,
            'createdAt' => $order->created_at,
        ])->values();

        return response()->json([
            'revenueToday' => (int) $validOrders->sum('total_amount'),
            'cashRevenue' => (int) $validOrders->where('payment_method', 'cash')->sum('total_amount'),
            'monthlyRevenue' => (int) $validOrders->where('payment_method', 'monthly_charge')->sum('total_amount'),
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
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'category' => ['required', 'in:Combos,Bebidas,Frutas,Salados,Dulces'],
            'price' => ['required', 'integer', 'min:100', 'max:500000'],
            'subtitle' => ['nullable', 'string', 'max:160'],
            'imageUrl' => ['nullable', 'string', 'max:500'],
        ]);

        $id = Str::slug($validated['name']).'-'.Str::lower(Str::random(4));

        DB::table('products')->insert([
            'id' => $id,
            'bar_id' => 'bar-central',
            'category' => $validated['category'],
            'name' => trim($validated['name']),
            'subtitle' => $validated['subtitle'] ?? null,
            'price' => $validated['price'],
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
            'product' => [
                'id' => $id,
                'name' => trim($validated['name']),
                'category' => $validated['category'],
                'price' => (int) $validated['price'],
                'isAvailable' => true,
            ],
        ], 201);
    }

    public function adminUpdateProduct(Request $request, string $productId): JsonResponse
    {
        $product = DB::table('products')->where('id', $productId)->first();

        if (! $product) {
            return response()->json(['error' => 'Producto no encontrado.'], 404);
        }

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'min:2', 'max:80'],
            'category' => ['sometimes', 'in:Combos,Bebidas,Frutas,Salados,Dulces'],
            'price' => ['sometimes', 'integer', 'min:100', 'max:500000'],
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
            $update['price'] = $validated['price'];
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
            'product' => [
                'id' => $fresh->id,
                'name' => $fresh->name,
                'category' => $fresh->category,
                'price' => (int) $fresh->price,
                'isAvailable' => (bool) $fresh->is_available,
            ],
        ]);
    }

    public function adminRefundOrder(string $code): JsonResponse
    {
        $order = DB::table('orders')->where('code', $code)->first();

        if (! $order) {
            return response()->json(['error' => 'Orden no encontrada.'], 404);
        }

        if ($order->status === 'cancelled') {
            return response()->json(['error' => 'Esta orden ya fue anulada.'], 409);
        }

        DB::transaction(function () use ($order) {
            DB::table('orders')->where('id', $order->id)->update([
                'status' => 'cancelled',
                'updated_at' => now(),
            ]);

            if ($order->payment_method === 'monthly_charge' && $order->student_id) {
                User::where('id', $order->student_id)
                    ->increment('available_balance', (int) $order->total_amount);
            }
        });

        RealtimeBroadcaster::emit('orders', 'refunded', [
            'code' => $order->code,
            'studentId' => (string) $order->student_id,
            'refundedAmount' => (int) $order->total_amount,
        ]);

        return response()->json([
            'ok' => true,
            'code' => $order->code,
            'refundedAmount' => (int) $order->total_amount,
            'status' => 'cancelled',
        ]);
    }
}
