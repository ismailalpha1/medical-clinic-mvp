<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'is_active', 'must_change_password', 'commission_rate_basis_points'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
        ];
    }

    public function outboundLeads(): HasMany
    {
        return $this->hasMany(OutboundLead::class, 'owner_id');
    }

    public function leadActivities(): HasMany
    {
        return $this->hasMany(OutboundLeadActivity::class);
    }

    public function outboundSales(): HasMany
    {
        return $this->hasMany(OutboundSale::class, 'seller_id');
    }

    public function monthlySalesTargets(): HasMany
    {
        return $this->hasMany(SellerMonthlyTarget::class, 'seller_id');
    }
}
