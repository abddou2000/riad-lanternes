<?php

declare(strict_types=1);

namespace App\Domain\Payments;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Support\Settings;

/**
 * Choix du prestataire (réglage) + calcul de l'acompte. Rien n'est actif tant que les clés ne sont pas dans .env.
 */
final class PaymentService
{
    public function __construct(private readonly Settings $settings) {}

    public function provider(): ?string
    {
        $p = $this->settings->string('payment_provider');

        return match ($p) {
            'cmi' => CmiGateway::fromConfig()->isConfigured() ? 'cmi' : null,
            'stripe' => StripeGateway::fromConfig()->isConfigured() ? 'stripe' : null,
            default => null,
        };
    }

    public function depositCents(Booking $booking): int
    {
        $pct = max(0, min(100, (int) $this->settings->get('deposit_percent', 30)));
        $cents = (int) ceil($booking->total_cents * $pct / 100 / 100) * 100; // arrondi au dirham supérieur

        return min($booking->total_cents, $cents);
    }

    public function canPay(Booking $booking): bool
    {
        return $this->provider() !== null
            && in_array($booking->status, [BookingStatus::Pending, BookingStatus::Confirmed], true)
            && $this->depositCents($booking) > 0
            && ! $booking->payments()->where('status', 'succeeded')->exists();
    }
}
