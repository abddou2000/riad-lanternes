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
        Notifier::route('mail', $booking->guest->email)
            ->notify((new self($booking, $kind))->locale(in_array($booking->guest->locale, ['fr', 'en'], true) ? $booking->guest->locale : 'fr'));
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
        $link = lroute('booking.show', ['reference' => $b->reference, 't' => $b->public_token]);

        $mail = (new MailMessage)->greeting(__('Bonjour :name,', ['name' => $b->guest->first_name]));

        return match ($this->kind) {
            self::CONFIRMED => $mail
                ->subject(__(':riad · réservation :ref confirmée', ['riad' => $riad, 'ref' => $b->reference]))
                ->line(__('Bonne nouvelle : votre séjour est confirmé. :rooms, :dates.', ['rooms' => $rooms, 'dates' => $dates]))
                ->line(__('Total : :total. Paiement sur place.', ['total' => $b->total()->format()]))
                ->line(__('Arrivée à partir de :in, départ avant :out.', ['in' => $s->string('check_in_from'), 'out' => $s->string('check_out_until')]))
                ->action(__('Voir ma réservation'), $link)
                ->salutation(__('À très vite au :riad', ['riad' => $riad])),
            self::DATES_CHANGED => $mail
                ->subject(__(':riad · nouvelles dates pour :ref', ['riad' => $riad, 'ref' => $b->reference]))
                ->line(__('Vos dates ont été modifiées : :dates (:rooms).', ['dates' => $dates, 'rooms' => $rooms]))
                ->line(__('Nouveau total : :total.', ['total' => $b->total()->format()]))
                ->action(__('Voir ma réservation'), $link)
                ->salutation(__('À bientôt au :riad', ['riad' => $riad])),
            self::EXPIRED => $mail
                ->subject(__(':riad · demande :ref expirée', ['riad' => $riad, 'ref' => $b->reference]))
                ->line(__('Votre demande pour :dates n\'a pas pu être confirmée à temps et a expiré. Aucun montant n\'est dû.', ['dates' => $dates]))
                ->line(__('Écrivez-nous si vous souhaitez une autre date : :email.', ['email' => $s->string('email')]))
                ->salutation(__('L\'équipe du :riad', ['riad' => $riad])),
            default => $mail
                ->subject(__(':riad · réservation :ref annulée', ['riad' => $riad, 'ref' => $b->reference]))
                ->line(__('Votre réservation pour :dates (:rooms) est annulée. Aucun montant n\'est dû.', ['dates' => $dates, 'rooms' => $rooms]))
                ->line(__('Une question ? :email.', ['email' => $s->string('email')]))
                ->salutation(__('L\'équipe du :riad', ['riad' => $riad])),
        };
    }
}
