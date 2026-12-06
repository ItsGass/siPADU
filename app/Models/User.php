<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string|null $nim
 * @property string|null $program_studi
 * @property string|null $no_hp
 * @property string $email
 * @property string $role
 * @property string|null $bidang
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'nim', 'program_studi', 'no_hp', 'email', 'password', 'role', 'bidang'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

    public const ROLE_SUPERADMIN = 'superadmin';

    public const ROLE_ADMIN = 'admin';

    public const ROLE_USER = 'user';

    /**
     * Daftar role internal yang dapat mengakses panel pengelola.
     *
     * @return array<int, string>
     */
    public static function internalRoles(): array
    {
        return [self::ROLE_SUPERADMIN, self::ROLE_ADMIN];
    }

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
        ];
    }

    /**
     * @return HasMany<Complaint, $this>
     */
    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class);
    }

    /**
     * @return HasMany<Suggestion, $this>
     */
    public function suggestions(): HasMany
    {
        return $this->hasMany(Suggestion::class);
    }

    /**
     * Pengaduan yang ditangani oleh admin ini.
     *
     * @return HasMany<Complaint, $this>
     */
    public function assignedComplaints(): HasMany
    {
        return $this->hasMany(Complaint::class, 'petugas_id');
    }

    public function isSuperadmin(): bool
    {
        return $this->role === self::ROLE_SUPERADMIN;
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, self::internalRoles(), true);
    }

    public function isUser(): bool
    {
        return $this->role === self::ROLE_USER;
    }

    public function isPelapor(): bool
    {
        return $this->isUser();
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            self::ROLE_SUPERADMIN => 'Super Admin / Penanggung Jawab',
            self::ROLE_ADMIN => 'Admin Kampus',
            default => 'Mahasiswa / Pelapor',
        };
    }

    /**
     * Nama route dashboard utama sesuai role pengguna.
     */
    public function dashboardRouteName(): string
    {
        return match ($this->role) {
            self::ROLE_SUPERADMIN => 'superadmin.dashboard',
            self::ROLE_ADMIN => 'admin.dashboard',
            default => 'pelapor.dashboard',
        };
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        $initials = Str::initials($this->name, true);

        return Str::length($initials) > 1
            ? Str::substr($initials, 0, 1).Str::substr($initials, -1)
            : $initials;
    }
}
