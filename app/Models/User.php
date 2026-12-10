<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'profile_photo_path', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_PEMILIK = 'pemilik';
    public const ROLE_SUPPLIER = 'supplier';
    public const ROLE_CUSTOMER = 'customer';

    public const ROLES = [
        self::ROLE_ADMIN,
        self::ROLE_PEMILIK,
        self::ROLE_SUPPLIER,
        self::ROLE_CUSTOMER,
    ];

    public const ROLE_LABELS = [
        self::ROLE_ADMIN => 'Admin',
        self::ROLE_PEMILIK => 'Pemilik UMKM',
        self::ROLE_SUPPLIER => 'Supplier',
        self::ROLE_CUSTOMER => 'Customer',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function supplier(): HasOne
    {
        return $this->hasOne(Supplier::class);
    }

    public function dashboardRoute(): string
    {
        return self::DASHBOARD_ROUTES[$this->role]
            ?? abort(403, 'Role akun tidak dikenali.');
    }

    public function roleLabel(): string
    {
        return self::ROLE_LABELS[$this->role] ?? ucfirst((string) $this->role);
    }

    public const DASHBOARD_ROUTES = [
        self::ROLE_ADMIN => 'admin.dashboard',
        self::ROLE_PEMILIK => 'pemilik.dashboard',
        self::ROLE_SUPPLIER => 'supplier.dashboard',
        self::ROLE_CUSTOMER => 'customer.dashboard',
    ];
}