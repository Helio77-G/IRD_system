<?php

namespace App\Models;

use App\Enums\KitchenStation;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MenuItem extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'category_id',
        'sku',
        'pms_item_code',
        'name',
        'slug',
        'short_description',
        'description',
        'price',
        'currency',
        'image_url',
        'preparation_time_minutes',
        'calories',
        'kitchen_station',
        'dietary_tags',
        'allergens',
        'modifier_groups',
        'is_available',
        'is_featured',
        'is_alcoholic',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'preparation_time_minutes' => 'integer',
            'calories' => 'integer',
            'kitchen_station' => KitchenStation::class,
            'dietary_tags' => 'array',
            'allergens' => 'array',
            'modifier_groups' => 'array',
            'is_available' => 'boolean',
            'is_featured' => 'boolean',
            'is_alcoholic' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(MenuCategory::class, 'category_id');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(RoomOrderItem::class);
    }
}
