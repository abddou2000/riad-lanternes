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
 * E-mail au client quand sa réservation change : confirmée, annulée, expirée, dates modifiées.
 * En file d'attente et envoyé seulement après le commit (jamais d'e-mail pour une opération annulée).
 */
final class BookingUpdated extends Notification implements ShouldQueue
{
    use Queueable;

    public const CONFIRMED = 'confirmed';

    public const CANCELLED = 'cancelled';

    public const EXPIRED = 'expired';

    public const DATES_CHANGED = 'dates_changed';

    public function __construct(public readonly Booking $booking, public readonly string $kind)
    {
        $this->afterCommit();
    }

    public static function dispatchFor(Booking $booking, string $kind): void
    {
        $booking->loadMissing('guest');
        if ($booking->guest->email === '') {
            return;
        }
        Notifier::route('mail', $booking->guest->email)->notify(new self($booking, $kind));
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $b = $this->booking->fresh(['guest', 'rooms']) ?? $this->booking;
        $s = app(Settings::class);
        $riad = $s->string('riad_name');
        $rooms = $b->rooms->pluck('room_name')->implode(', ');
        $dates = $b->check_in->format('d/m/Y').' → '.$b->check_out->format('d/m/Y');
        $link = route('booking.show', ['reference' => $b->reference, 't' => $b->public_token]);

        $mail = (new MailMessage)->greeting('Bonjour '.$b->guest->first_name.',');

        return match ($this->kind) {
            self::CONFIRMED => $mail
                ->subject("{$riad} · réservation {$b->reference} confirmée")
                ->line("Bonne nouvelle : votre séjour est confirmé. {$rooms}, {$dates}.")
                ->line('Total : '.$b->total()->format().'. Paiement sur place.')
                ->line('Arrivée à partir de '.$s->string('check_in_from').', départ avant '.$s->string('check_out_until').'.')
                ->action('Voir ma réservation', $link)
                ->salutation("À très vite au {$riad}"),
            self::DATES_CHANGED => $mail
                ->subject("{$riad} · nouvelles dates pour {$b->reference}")
                ->line("Vos dates ont été modifiées : {$dates} ({$rooms}).")
                ->line('Nouveau total : '.$b->total()->format().'.')
                ->action('Voir ma réservation', $link)
                ->salutation("À bientôt au {$riad}"),
            self::EXPIRED => $mail
                ->subject("{$riad} · demande {$b->reference} expirée")
                ->line("Votre demande pour {$dates} n'a pas pu être confirmée à temps et a expiré. Aucun montant n'est dû.")
                ->line('Écrivez-nous si vous souhaitez une autre date : '.$s->string('email').'.')
                ->salutation("L'équipe du {$riad}"),
            default => $mail
                ->subject("{$riad} · réservation {$b->reference} annulée")
                ->line("Votre réservation pour {$dates} ({$rooms}) est annulée. Aucun montant n'est dû.")
                ->line('Une question ? '.$s->string('email').'.')
                ->salutation("L'équipe du {$riad}"),
        };
    }
}
