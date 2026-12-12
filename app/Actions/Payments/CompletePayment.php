<?php

declare(strict_types=1);

namespace App\Actions\Payments;

use App\Actions\Booking\TransitionBooking;
use App\Domain\Payments\PaymentException;
use App\Enums\BookingStatus;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;

/**
 * Enregistre le résultat d'un paiement annoncé par la banque (déjà authentifié par signature).
 * Idempotent : un deuxième appel pour le même paiement ne change rien.
 * Acompte payé → la demande en attente est confirmée automatiquement.
 *
 * @param  array<string, mixed>  $payload
 */
final class CompletePayment
{
    public function __construct(private readonly TransitionBooking $transition) {}

    /** @param array<string, mixed> $payload */
    public function handle(string $orderId, bool $success, int $amountCents, ?string $providerRef, array $payload): Payment
    {
        return DB::transaction(function () use ($orderId, $success, $amountCents, $providerRef, $payload): Payment {
            /** @var Payment|null $p */
            $p = Payment::query()->where('order_id', $orderId)->lockForUpdate()->first();
            if ($p === null) {
                throw new PaymentException('Paiement inconnu.');
            }
            if ($p->status !== 'pending') {
                return $p; // déjà traité
            }
            if ($success && $amountCents !== $p->amount_cents) {
                throw new PaymentException('Montant différent du montant demandé.');
            }

            $p->forceFill([
                'status' => $success ? 'succeeded' : 'failed',
                'provider_ref' => $providerRef,
                'payload' => $payload,
                'paid_at' => $success ? now() : null,
            ])->save();

            if ($success) {
                $booking = $p->booking()->firstOrFail();
                $booking->history()->create([
                    'from_status' => $booking->status, 'to_status' => $booking->status, 'user_id' => null,
                    'comment' => 'Acompte payé en ligne : '.$p->amount()->format().' ('.strtoupper($p->provider).')',
                ]);
                if ($booking->status === BookingStatus::Pending) {
                    $this->transition->handle($booking, BookingStatus::Confirmed, null, 'Confirmation automatique : acompte payé');
                }
            }

            return $p;
        });
    }
}
