<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoomOrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'room_order_id',
        'menu_item_id',
        'item_name',
        'pms_item_code',
        'kitchen_station',
        'unit_price',
        'modifiers_total',
        'quantity',
        'line_total',
        'selected_modifiers',
        'special_notes',
        'item_status',
    ];

    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'modifiers_total' => 'decimal:2',
            'quantity' => 'integer',
            'line_total' => 'decimal:2',
            'selected_modifiers' => 'array',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(RoomOrder::class, 'room_order_id');
    }

    public function menuItem(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class);
    }
}
