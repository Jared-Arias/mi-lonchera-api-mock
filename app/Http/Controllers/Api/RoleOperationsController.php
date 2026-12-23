<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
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

        $children = User::where('role', 'student')
            ->when(
                User::where('guardian_id', $guardian->id)->exists(),
                fn ($q) => $q->where('guardian_id', $guardian->id)
            )
            ->get()
            ->map(fn (User $child) => [
                'id' => (string) $child->id,
                'name' => $child->name,
                'course' => $child->course,
                'shift' => $child->shift,
                'purchaseStatus' => $child->purchase_status,
                'dailyLimit' => $child->daily_limit,
                'availableBalance' => $child->available_balance,
                'restrictions' => $child->restrictions ?? [],
            ])
            ->values();

        $familyBalance = $children->sum('availableBalance');

        return response()->json([
            'familyBalance' => $familyBalance,
            'children' => $children,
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

        return response()->json([
            'id' => $productId,
            'isAvailable' => $next,
        ]);
    }

    public function posOverview(): JsonResponse
    {
        $todayOrders = DB::table('orders')->get();

        return response()->json([
            'cashierName' => 'Ana Gómez',
            'openedAt' => '07:05',
            'totalSales' => (int) $todayOrders->sum('total_amount'),
            'ticketsCount' => $todayOrders->count(),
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
            'totalAmount' => ['required', 'integer', 'min:100'],
            'paymentMethod' => ['nullable', 'in:cash,monthly_charge'],
        ]);

        $student = isset($validated['studentId'])
            ? User::find($validated['studentId'])
            : null;

        $code = 'POS-'.random_int(100000, 999999);

        DB::table('orders')->insert([
            'code' => $code,
            'bar_id' => 'bar-central',
            'bar_name' => 'Bar central',
            'student_id' => $student?->id,
            'student_name' => $student?->name ?? 'Venta presencial',
            'status' => 'delivered',
            'total_amount' => $validated['totalAmount'],
            'total_quantity' => 1,
            'payment_method' => $validated['paymentMethod'] ?? 'cash',
            'pickup_slot' => 'asap',
            'pickup_label' => 'Mostrador',
            'qr_token' => 'POS-'.Str::upper(Str::random(10)),
            'channel' => 'pos',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'ok' => true,
            'code' => $code,
            'totalAmount' => $validated['totalAmount'],
        ], 201);
    }

    public function adminOverview(): JsonResponse
    {
        $orders = DB::table('orders')->get();
        $productsCount = DB::table('products')->count();
        $unavailableCount = DB::table('products')->where('is_available', false)->count();

        return response()->json([
            'revenueToday' => (int) $orders->where('status', '!=', 'cancelled')->sum('total_amount'),
            'salesCount' => $orders->count(),
            'refundsCount' => $orders->where('status', 'cancelled')->count(),
            'activeOrdersCount' => $orders->whereIn('status', ['pending', 'accepted', 'ready'])->count(),
            'incidentsCount' => $unavailableCount,
            'totalProducts' => $productsCount,
        ]);
    }
}
