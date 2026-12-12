<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

trait ReceptionCannotDelete
{
    public static function canDelete(Model $record): bool
    {
        $u = Auth::user();

        return $u instanceof User && $u->isAdmin();
    }

    public static function canDeleteAny(): bool
    {
        $u = Auth::user();

        return $u instanceof User && $u->isAdmin();
    }
}
