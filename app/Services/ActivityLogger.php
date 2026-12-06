<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class ActivityLogger
{
    /**
     * Catat aktivitas penting ke tabel activity_logs.
     *
     * @param  array<string, mixed>  $properties
     */
    public static function log(
        string $action,
        string $description,
        ?Model $subject = null,
        ?User $actor = null,
        ?string $actorRole = null,
        array $properties = [],
        ?string $actorName = null,
    ): ActivityLog {
        if (! $actor instanceof User) {
            $current = auth()->user();
            $actor = $current instanceof User ? $current : null;
        }

        $runningInConsole = app()->runningInConsole();

        $resolvedName = $actorName ?? ($actor instanceof User ? $actor->name : 'Sistem');
        $resolvedRole = $actorRole ?? ($actor instanceof User ? $actor->role : 'system');

        return ActivityLog::query()->create([
            'user_id' => $actor?->id,
            'actor_name' => $resolvedName,
            'actor_role' => $resolvedRole,
            'action' => $action,
            'description' => $description,
            'subject_type' => $subject !== null ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'properties' => $properties === [] ? null : $properties,
            'ip_address' => $runningInConsole ? null : request()->ip(),
            'user_agent' => $runningInConsole ? null : request()->userAgent(),
        ]);
    }
}
