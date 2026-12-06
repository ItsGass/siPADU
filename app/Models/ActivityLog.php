<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $user_id
 * @property string $actor_name
 * @property string $actor_role
 * @property string $action
 * @property string $description
 * @property string|null $subject_type
 * @property int|null $subject_id
 * @property array<string, mixed>|null $properties
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'user_id',
    'actor_name',
    'actor_role',
    'action',
    'description',
    'subject_type',
    'subject_id',
    'properties',
    'ip_address',
    'user_agent',
])]
class ActivityLog extends Model
{
    public const ACTION_LOGIN = 'login';

    public const ACTION_COMPLAINT_CREATED = 'complaint.created';

    public const ACTION_COMPLAINT_UPDATED = 'complaint.updated';

    public const ACTION_COMPLAINT_PROGRESS = 'complaint.progress';

    public const ACTION_COMPLAINT_SUBMITTED = 'complaint.submitted';

    public const ACTION_COMPLAINT_VALIDATED = 'complaint.validated';

    public const ACTION_COMPLAINT_RETURNED = 'complaint.returned';

    public const ACTION_SUGGESTION_CREATED = 'suggestion.created';

    public const ACTION_CONTACT_CREATED = 'contact.created';

    public const ACTION_USER_CREATED = 'user.created';

    public const ACTION_USER_UPDATED = 'user.updated';

    public const ACTION_USER_DELETED = 'user.deleted';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'properties' => 'array',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function actorRoleLabel(): string
    {
        return match ($this->actor_role) {
            User::ROLE_SUPERADMIN => 'Super Admin',
            User::ROLE_ADMIN => 'Admin',
            User::ROLE_USER => 'Mahasiswa / Pelapor',
            default => 'Sistem',
        };
    }

    public function actorRoleColor(): string
    {
        return match ($this->actor_role) {
            User::ROLE_SUPERADMIN => 'violet',
            User::ROLE_ADMIN => 'amber',
            User::ROLE_USER => 'blue',
            default => 'zinc',
        };
    }

    public function actionLabel(): string
    {
        return match ($this->action) {
            self::ACTION_LOGIN => 'Login',
            self::ACTION_COMPLAINT_CREATED => 'Pengaduan dibuat',
            self::ACTION_COMPLAINT_UPDATED => 'Pengaduan diperbarui',
            self::ACTION_COMPLAINT_PROGRESS => 'Progres penanganan',
            self::ACTION_COMPLAINT_SUBMITTED => 'Diajukan validasi',
            self::ACTION_COMPLAINT_VALIDATED => 'Pengaduan disetujui',
            self::ACTION_COMPLAINT_RETURNED => 'Pengaduan dikembalikan',
            self::ACTION_SUGGESTION_CREATED => 'Saran / kritik',
            self::ACTION_CONTACT_CREATED => 'Pesan kontak',
            self::ACTION_USER_CREATED => 'Akun dibuat',
            self::ACTION_USER_UPDATED => 'Akun diperbarui',
            self::ACTION_USER_DELETED => 'Akun dihapus',
            default => $this->action,
        };
    }

    public function actionColor(): string
    {
        return match ($this->action) {
            self::ACTION_LOGIN => 'zinc',
            self::ACTION_COMPLAINT_CREATED, self::ACTION_USER_CREATED => 'blue',
            self::ACTION_COMPLAINT_UPDATED, self::ACTION_COMPLAINT_PROGRESS => 'amber',
            self::ACTION_COMPLAINT_SUBMITTED => 'sky',
            self::ACTION_COMPLAINT_VALIDATED => 'green',
            self::ACTION_COMPLAINT_RETURNED, self::ACTION_USER_DELETED => 'red',
            self::ACTION_SUGGESTION_CREATED, self::ACTION_CONTACT_CREATED => 'violet',
            self::ACTION_USER_UPDATED => 'amber',
            default => 'zinc',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function actionOptions(): array
    {
        return [
            self::ACTION_LOGIN => 'Login',
            self::ACTION_COMPLAINT_CREATED => 'Pengaduan dibuat',
            self::ACTION_COMPLAINT_UPDATED => 'Pengaduan diperbarui',
            self::ACTION_COMPLAINT_PROGRESS => 'Progres penanganan',
            self::ACTION_COMPLAINT_SUBMITTED => 'Diajukan validasi',
            self::ACTION_COMPLAINT_VALIDATED => 'Pengaduan disetujui',
            self::ACTION_COMPLAINT_RETURNED => 'Pengaduan dikembalikan',
            self::ACTION_SUGGESTION_CREATED => 'Saran / kritik',
            self::ACTION_CONTACT_CREATED => 'Pesan kontak',
            self::ACTION_USER_CREATED => 'Akun dibuat',
            self::ACTION_USER_UPDATED => 'Akun diperbarui',
            self::ACTION_USER_DELETED => 'Akun dihapus',
        ];
    }
}
