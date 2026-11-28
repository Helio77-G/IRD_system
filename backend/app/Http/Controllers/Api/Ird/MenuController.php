<?php

namespace App\Http\Controllers\Api\Ird;

use App\Http\Controllers\Controller;
use App\Http\Resources\MenuCategoryResource;
use App\Models\MenuCategory;
use Illuminate\Http\JsonResponse;

class MenuController extends Controller
{
    /**
     * GET /api/ird/menu
     * Return active categories and items (explicitly including is_sold_out and stock_quantity).
     */
    public function index(): JsonResponse
    {
        $categories = MenuCategory::query()
            ->where('is_active', true)
            ->whereNull('parent_id')
            ->with(['items' => fn ($query) => $query->orderBy('sort_order')])
            ->orderBy('sort_order')
            ->get();

        return response()->json([
            'hotel' => [
                'name' => config('ird.hotel_name'),
                'currency' => config('ird.currency'),
                'service_charge_rate' => config('ird.service_charge_rate'),
                'tax_rate' => config('ird.tax_rate'),
                'delivery_fee' => config('ird.delivery_fee'),
            ],
            'categories' => MenuCategoryResource::collection($categories),
        ]);
    }
}
