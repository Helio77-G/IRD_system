<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MenuCategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'parent_id' => $this->parent_id,
            'name' => $this->name,
            'name_my' => $this->name_my,
            'slug' => $this->slug,
            'description' => $this->description,
            'description_my' => $this->description_my,
            'image_url' => $this->image_url,
            'available_from' => $this->available_from,
            'available_until' => $this->available_until,
            'is_currently_available' => $this->isCurrentlyAvailable(),
            'sort_order' => $this->sort_order,
            'items' => MenuItemResource::collection($this->whenLoaded('items')),
        ];
    }
}
