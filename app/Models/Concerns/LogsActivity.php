<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Journal « qui a modifié quoi et quand ».
 */
trait LogsActivity
{
    public static function bootLogsActivity(): void
    {
        static::created(fn (Model $m) => self::writeLog($m, 'created', $m->getAttributes()));
        static::updated(fn (Model $m) => self::writeLog($m, 'updated', [
            'old' => array_intersect_key($m->getOriginal(), $m->getChanges()),
            'new' => $m->getChanges(),
        ]));
        static::deleted(fn (Model $m) => self::writeLog($m, 'deleted', null));
    }

    /** @param array<string,mixed>|null $changes */
    private static function writeLog(Model $m, string $event, ?array $changes): void
    {
        if ($changes !== null) {
            unset($changes['updated_at'], $changes['old']['updated_at'], $changes['new']['updated_at'], $changes['public_token'], $changes['idempotency_key']);
        }
        ActivityLog::create([
            'user_id' => Auth::id(),
            'event' => $event,
            'subject_type' => $m->getMorphClass(),
            'subject_id' => $m->getKey(),
            'changes' => $changes,
        ]);
    }
}
