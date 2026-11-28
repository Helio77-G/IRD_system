<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'employee_code',
        'telegram_chat_id',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function assignedChefOrders(): HasMany
    {
        return $this->hasMany(RoomOrder::class, 'assigned_chef_id');
    }

    public function assignedButlerOrders(): HasMany
    {
        return $this->hasMany(RoomOrder::class, 'assigned_butler_id');
    }

    public function initiatedPmsFolioLogs(): HasMany
    {
        return $this->hasMany(PmsFolioLog::class, 'initiated_by_user_id');
    }
}
