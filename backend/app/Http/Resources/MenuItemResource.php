<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MenuItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'category_id' => $this->category_id,
            'sku' => $this->sku,
            'name' => $this->name,
            'slug' => $this->slug,
            'short_description' => $this->short_description,
            'description' => $this->description,
            'price' => (float) $this->price,
            'currency' => $this->currency,
            'image_url' => $this->image_url,
            'preparation_time_minutes' => $this->preparation_time_minutes,
            'calories' => $this->calories,
            'kitchen_station' => $this->kitchen_station?->value ?? $this->kitchen_station,
            'dietary_tags' => $this->dietary_tags ?? [],
            'allergens' => $this->allergens ?? [],
            'modifier_groups' => $this->modifier_groups ?? [],
            'is_available' => (bool) $this->is_available,
            'is_featured' => (bool) $this->is_featured,
            'is_alcoholic' => (bool) $this->is_alcoholic,
            'sort_order' => $this->sort_order,
        ];
    }
}
