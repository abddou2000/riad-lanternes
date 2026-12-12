<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

/**
 * Ressource réservée au rôle Administrateur (la Réception ne la voit pas).
 */
trait AdminOnly
{
    public static function canAccess(): bool
    {
        $u = Auth::user();

        return $u instanceof User && $u->isAdmin();
    }
}
