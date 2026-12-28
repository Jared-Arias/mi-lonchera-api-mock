<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Currency;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CatalogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $currency = Currency::active($request);
        $category = $request->query('category');
        $search = trim((string) $request->query('q', ''));
        $includeUnavailable = $request->boolean('include_unavailable', false);
        $institutionId = $this->resolveInstitutionId($request);

        $query = DB::table('products')
            ->where('institution_id', $institutionId)
            ->orderBy('category')
            ->orderBy('name');

        if (! $includeUnavailable) {
            $query->where('is_available', true);
        }

        if ($category && $category !== 'Todos') {
            $query->where('category', $category);
        }

        if ($search !== '') {
            $like = '%'.strtolower($search).'%';
            $query->whereRaw('LOWER(name) LIKE ?', [$like]);
        }

        $rows = $query->get();

        $items = $rows->map(fn ($row) => $this->formatProduct($row, $currency))->values();
        $featured = $rows->firstWhere('is_featured_combo', 1);
        $featuredPrice = $featured
            ? Currency::convertFromBase((float) $featured->price, $currency)
            : 0.0;

        return response()->json([
            'currency' => Currency::meta($currency),
            'categories' => ['Todos', 'Combos', 'Bebidas', 'Frutas', 'Salados', 'Dulces'],
            'featuredCombo' => $featured ? [
                'id' => $featured->id,
                'title' => $featured->name,
                'subtitle' => $featured->subtitle ?? '',
                'price' => $featuredPrice,
                'priceFormatted' => Currency::format($featuredPrice, $currency),
                'currencyCode' => $currency['code'],
                'imageUrl' => $featured->image_url,
            ] : null,
            'items' => $items,
            'total' => $items->count(),
        ]);
    }

    public function bars(Request $request): JsonResponse
    {
        $currency = Currency::active($request);
        $institutionId = $this->resolveInstitutionId($request);
        $bars = DB::table('bars')
            ->where('institution_id', $institutionId)
            ->get()
            ->map(fn ($bar) => [
                'id' => $bar->id,
                'name' => $bar->name,
                'currencyCode' => $bar->currency_code ?? $currency['code'],
                'isOpen' => (bool) $bar->is_open,
                'nextPickupSlotLabel' => $bar->next_pickup_slot_label,
            ]);

        $slots = DB::table('recess_slots')
            ->where('institution_id', $institutionId)
            ->where('is_active', true)
            ->orderBy('id')
            ->get()
            ->map(fn ($s) => ['id' => $s->code, 'label' => $s->label])
            ->values()
            ->all();

        if (empty($slots)) {
            $slots = [
                ['id' => 'asap', 'label' => 'Lo antes posible'],
                ['id' => 'recreo', 'label' => 'Recreo 10:30'],
                ['id' => 'almuerzo', 'label' => 'Almuerzo 12:45'],
            ];
        }

        return response()->json([
            'currency' => Currency::meta($currency),
            'bars' => $bars,
            'pickupSlots' => $slots,
            'paymentMethods' => [
                ['code' => 'cash', 'label' => 'Efectivo'],
                ['code' => 'monthly_charge', 'label' => 'Mensualidad'],
            ],
        ]);
    }

    private function resolveInstitutionId(Request $request): string
    {
        if ($request->user()?->institution_id) {
            return (string) $request->user()->institution_id;
        }
        $bearer = $request->bearerToken();
        if ($bearer) {
            $pat = \Laravel\Sanctum\PersonalAccessToken::findToken($bearer);
            if ($pat?->tokenable?->institution_id) {
                return (string) $pat->tokenable->institution_id;
            }
        }

        return trim((string) $request->query('institution_id', 'demo-school')) ?: 'demo-school';
    }

    private function formatProduct(object $row, array $currency): array
    {
        $price = Currency::convertFromBase((float) $row->price, $currency);

        return [
            'id' => $row->id,
            'barId' => $row->bar_id,
            'category' => $row->category,
            'name' => $row->name,
            'subtitle' => $row->subtitle,
            'price' => $price,
            'priceFormatted' => Currency::format($price, $currency),
            'currencyCode' => $currency['code'],
            'imageUrl' => $row->image_url,
            'isSuggested' => (bool) $row->is_suggested,
            'isFeaturedCombo' => (bool) $row->is_featured_combo,
            'isAvailable' => (bool) $row->is_available,
            'tags' => json_decode($row->tags ?? '[]', true) ?: [],
            'preparationMinutes' => (int) $row->preparation_minutes,
        ];
    }
}
