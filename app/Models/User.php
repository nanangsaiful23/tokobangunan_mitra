<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const PERAN = [
        'pemilik' => 'Pemilik',
        'kasir' => 'Kasir',
        'gudang' => 'Gudang / Pengiriman',
    ];

    protected $guarded = [];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function isPemilik(): bool
    {
        return $this->peran === 'pemilik';
    }

    public function getPeranLabelAttribute(): string
    {
        return self::PERAN[$this->peran] ?? $this->peran;
    }
}
