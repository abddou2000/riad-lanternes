<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\ExperienceBooking;
use App\Support\Settings;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as Notifier;

/** E-mails d'une réservation d'expérience : reçue (client + réception), confirmée, annulée. */
final class ExperienceBookingNotice extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly ExperienceBooking $booking, public readonly string $kind)
    {
        $this->afterCommit();
    }

    public static function dispatchReceived(ExperienceBooking $b): void
    {
        $b->loadMissing('guest');
        Notifier::route('mail', $b->guest->email)->notify((new self($b, 'received'))->locale(self::loc($b)));
        Notifier::route('mail', app(Settings::class)->string('email'))->notify((new self($b, 'reception'))->locale('fr'));
    }

    public static function dispatchStatus(ExperienceBooking $b): void
    {
        $b->loadMissing('guest');
        Notifier::route('mail', $b->guest->email)->notify((new self($b, $b->status))->locale(self::loc($b)));
    }

    private static function loc(ExperienceBooking $b): string
    {
        return in_array($b->guest->locale, ['fr', 'en'], true) ? (string) $b->guest->locale : 'fr';
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $b = $this->booking->fresh(['guest', 'experience']) ?? $this->booking;
        $riad = app(Settings::class)->string('riad_name');
        $title = $b->experience->title; // traduit selon la langue de l'e-mail
        $when = $b->date->format('d/m/Y').($b->time_slot ? ' · '.$b->time_slot : '');
        $link = lroute('experience-booking.show', ['reference' => $b->reference, 't' => $b->public_token]);

        if ($this->kind === 'reception') {
            return (new MailMessage)
                ->subject("Nouvelle demande d'expérience {$b->reference} · {$b->label} · {$when}")
                ->line("{$b->guest->full_name} · {$b->guest->email} · {$b->guest->phone}")
                ->line("{$b->label} · {$when} · {$b->people} pers. · ".$b->total()->format())
                ->action('Ouvrir dans l\'admin', url('/admin/experience-bookings'));
        }

        $mail = (new MailMessage)->greeting(__('Bonjour :name,', ['name' => $b->guest->first_name]));

        return match ($this->kind) {
            'confirmed' => $mail->subject(__(':riad · :title confirmé le :date', ['riad' => $riad, 'title' => $title, 'date' => $when]))
                ->line(__(':title est confirmé pour :n personne(s), le :date.', ['title' => $title, 'n' => $b->people, 'date' => $when]))
                ->line(__('Total : :total. Paiement sur place.', ['total' => $b->total()->format()]))
                ->action(__('Voir ma réservation'), $link)->salutation(__('À très vite au :riad', ['riad' => $riad])),
            'cancelled' => $mail->subject(__(':riad · demande :ref annulée', ['riad' => $riad, 'ref' => $b->reference]))
                ->line(__('Votre demande pour :title le :date est annulée. Aucun montant n\'est dû.', ['title' => $title, 'date' => $when]))
                ->salutation(__('L\'équipe du :riad', ['riad' => $riad])),
            default => $mail->subject(__(':riad · demande :ref bien reçue', ['riad' => $riad, 'ref' => $b->reference]))
                ->line(__('Votre demande pour :title le :date (:n personne(s)) est bien reçue.', ['title' => $title, 'date' => $when, 'n' => $b->people]))
                ->line(__('La réception vous confirme en moins de 2 h (7 h – 23 h).'))
                ->action(__('Suivre ma demande'), $link)->salutation(__('À bientôt au :riad', ['riad' => $riad])),
        };
    }
}
