<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Documents imprimables (bouton « Imprimer / PDF » du navigateur).
 */
final class PrintController extends Controller
{
    /** Facture : équipe connectée seulement. */
    public function invoice(Invoice $invoice): View
    {
        $u = Auth::user();
        abort_unless($u instanceof User && $u->is_active, 403);

        return view('print.invoice', ['invoice' => $invoice]);
    }

    /** Confirmation de séjour pour le client (lien secret). */
    public function confirmation(Request $request, string $reference): View
    {
        $booking = Booking::query()->where('reference', $reference)->with(['guest', 'rooms', 'extras'])->firstOrFail();
        abort_unless(is_string($t = $request->query('t')) && hash_equals($booking->public_token, $t), 404);

        return view('print.confirmation', ['booking' => $booking]);
    }
}
