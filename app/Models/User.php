<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password', 'role'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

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
            'role' => UserRole::class,
        ];
    }

    /**
     * Determine if the user has the specified role(s).
     *
     * @param  UserRole|string|array<int, UserRole|string>  $roles
     */
    public function hasRole(UserRole|string|array $roles): bool
    {
        $roleList = is_array($roles) ? $roles : [$roles];

        foreach ($roleList as $role) {
            $expected = $role instanceof UserRole ? $role : UserRole::tryFromFlexible((string) $role);

            if ($expected !== null && $this->role === $expected) {
                return true;
            }
        }

        return false;
    }

    /**
     * Determine if the user is an administrator or superadmin.
     */
    public function isAdmin(): bool
    {
        return $this->hasRole([UserRole::Admin, UserRole::Superadmin]);
    }

    /**
     * Determine if the user is a superadmin.
     */
    public function isSuperAdmin(): bool
    {
        return $this->hasRole(UserRole::Superadmin);
    }

    /**
     * Girls (beneficiaries) created by this user.
     *
     * @return HasMany<Girl, $this>
     */
    public function girls(): HasMany
    {
        return $this->hasMany(Girl::class, 'created_by');
    }

    /**
     * Girls assigned to this champion user.
     *
     * A champion may have many girls, while each girl belongs to one champion.
     *
     * @return HasMany<Girl, $this>
     */
    public function assignedGirls(): HasMany
    {
        return $this->hasMany(Girl::class, 'champion_id');
    }

    /**
     * Consent documents uploaded by this Admin/superadmin.
     *
     * @return HasMany<ConsentForm, $this>
     */
    public function uploadedConsentForms(): HasMany
    {
        return $this->hasMany(ConsentForm::class, 'uploaded_by');
    }
}
