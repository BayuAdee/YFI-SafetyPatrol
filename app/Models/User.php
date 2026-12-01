<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'nik', 'email', 'password', 'dept_id', 'role', 'active'])]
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
            'active' => 'boolean',
            'dept_id' => 'integer',
        ];
    }

    protected function nik(): Attribute
    {
        return Attribute::make(
            set: function (?string $value): ?string {
                $trimmed = trim((string) $value);

                return $trimmed === '' ? null : $trimmed;
            },
        );
    }

    protected function isAdmin(): Attribute
    {
        return Attribute::get(
            fn (): bool => in_array($this->role, ['admin', 'superadmin'], true),
        );
    }
}
