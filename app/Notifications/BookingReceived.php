<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Booking;
use App\Support\Settings;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as Notifier;

/**
 * E-mail « demande reçue » au client et alerte à la réception.
 * En file d'attente, envoyé après le commit de la transaction.
 */
final class BookingReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Booking $booking, public readonly bool $forGuest)
    {
        $this->afterCommit();
    }

    public static function dispatchFor(Booking $booking): void
    {
        $settings = app(Settings::class);
        $booking->loadMissing('guest');
        Notifier::route('mail', $booking->guest->email)->notify(new self($booking, true));
        Notifier::route('mail', $settings->string('email'))->notify(new self($booking, false));
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $b = $this->booking->loadMissing(['guest', 'rooms']);
        $riad = app(Settings::class)->string('riad_name');
        $rooms = $b->rooms->pluck('room_name')->implode(', ');
        $dates = $b->check_in->format('d/m/Y').' → '.$b->check_out->format('d/m/Y');

        if ($this->forGuest) {
            return (new MailMessage)
                ->subject("{$riad} · demande {$b->reference} bien reçue")
                ->greeting('Bonjour '.$b->guest->first_name.',')
                ->line("Votre demande pour {$rooms} ({$dates}) est bien reçue. La chambre est bloquée pour vous.")
                ->line('Total : '.$b->total()->format().'. Paiement sur place.')
                ->line('La réception vous confirme en moins de 2 h (7 h – 23 h).')
                ->action('Suivre ma demande', route('booking.show', ['reference' => $b->reference, 't' => $b->public_token]))
                ->salutation("À bientôt au {$riad}");
        }

        return (new MailMessage)
            ->subject("Nouvelle demande {$b->reference} · {$rooms} · {$dates}")
            ->line("{$b->guest->full_name} · {$b->guest->email} · {$b->guest->phone}")
            ->line("{$rooms} · {$dates} · {$b->adults} adulte(s), {$b->children} enfant(s)")
            ->line('Total : '.$b->total()->format())
            ->line('À confirmer avant le '.$b->expires_at?->format('d/m/Y H:i').' sinon la demande expire.')
            ->action('Ouvrir dans l\'admin', url('/admin/bookings/'.$b->id));
    }
}
