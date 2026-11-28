<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MenuCategory extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'parent_id',
        'name',
        'name_my',
        'slug',
        'description',
        'description_my',
        'image_url',
        'available_from',
        'available_until',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(MenuCategory::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(MenuCategory::class, 'parent_id')->orderBy('sort_order');
    }

    public function items(): HasMany
    {
        return $this->hasMany(MenuItem::class, 'category_id')->orderBy('sort_order');
    }

    /**
     * Check whether this category is available at the current hotel time.
     * Supports both standard windows (06:00-11:00) and overnight windows (23:00-06:00).
     */
    public function isCurrentlyAvailable(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if (! $this->available_from || ! $this->available_until) {
            return true;
        }

        $now = now()->format('H:i:s');

        if ($this->available_from <= $this->available_until) {
            return $now >= $this->available_from && $now <= $this->available_until;
        }

        // Overnight menu window (e.g., 23:00:00 to 06:00:00)
        return $now >= $this->available_from || $now <= $this->available_until;
    }
}
