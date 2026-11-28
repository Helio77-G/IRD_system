<?php

namespace App\Http\Controllers\Api\V1\Guest;

use App\Http\Controllers\Controller;
use App\Http\Resources\MenuCategoryResource;
use App\Models\MenuCategory;
use Illuminate\Http\JsonResponse;

class GuestMenuController extends Controller
{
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
