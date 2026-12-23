<?php

namespace App\Models;

use App\Enums\Role;
use App\Support\Notify;
use App\Support\Phone;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'role',
        'company_name',
        'city',
        'is_active',
        'email_alerts',
        'mobile_alerts',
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
            'role' => Role::class,
            'is_active' => 'boolean',
            'email_alerts' => 'boolean',
            'mobile_alerts' => 'boolean',
            'is_super_admin' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Numéro de connexion : 9 chiffres, tenu à jour avec le téléphone saisi.
        static::saving(function (User $user) {
            if ($user->isDirty('phone')) {
                $user->login_phone = Phone::normalize($user->phone);
            }
        });
    }

    /** Valeur par défaut aussi connue avant de relire la base. */
    protected $attributes = ['is_active' => true, 'email_alerts' => true, 'mobile_alerts' => true];

    public function sendPasswordResetNotification($token): void
    {
        Notify::passwordReset($this, $token);
    }

    public function shop(): HasOne
    {
        return $this->hasOne(Shop::class);
    }

    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'buyer_id');
    }

    /** Messages où des coordonnées ont été masquées : sert à repérer les récidives. */
    public function maskedMessages(): HasMany
    {
        return $this->hasMany(Message::class, 'sender_id')->where('was_masked', true);
    }

    public function quoteRequests(): HasMany
    {
        return $this->hasMany(QuoteRequest::class, 'buyer_id');
    }

    public function hasRole(Role ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    /** Règle les paiements. Jamais rempli par un formulaire : seulement par la commande admin:super. */
    public function isSuperAdmin(): bool
    {
        return $this->isAdmin() && $this->is_super_admin && $this->is_active;
    }

    public function isSupplier(): bool
    {
        return $this->role === Role::Supplier;
    }

    public function isBuyer(): bool
    {
        return $this->role === Role::Buyer;
    }
}
