<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MenuItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $isSoldOut = (bool) $this->is_sold_out
            || ! (bool) $this->is_available
            || ($this->stock_quantity !== null && $this->stock_quantity <= 0);

        return [
            'id' => $this->id,
            'category_id' => $this->category_id,
            'sku' => $this->sku,
            'name' => $this->name,
            'name_my' => $this->name_my,
            'slug' => $this->slug,
            'short_description' => $this->short_description,
            'short_description_my' => $this->short_description_my,
            'description' => $this->description,
            'description_my' => $this->description_my,
            'price' => (float) $this->price,
            'currency' => $this->currency,
            'image_url' => $this->image_url,
            'preparation_time_minutes' => $this->preparation_time_minutes,
            'calories' => $this->calories,
            'kitchen_station' => $this->kitchen_station?->value ?? $this->kitchen_station,
            'dietary_tags' => $this->dietary_tags ?? [],
            'allergens' => $this->allergens ?? [],
            'modifier_groups' => $this->modifier_groups ?? [],
            'stock_quantity' => $this->stock_quantity,
            'is_sold_out' => $isSoldOut,
            'is_available' => ! $isSoldOut,
            'is_featured' => (bool) $this->is_featured,
            'is_alcoholic' => (bool) $this->is_alcoholic,
            'sort_order' => $this->sort_order,
        ];
    }
}
