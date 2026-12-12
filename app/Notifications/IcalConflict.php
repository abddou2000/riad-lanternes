<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\IcalFeed;
use App\Support\Settings;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as Notifier;

/**
 * Alerte réception : une réservation externe tombe sur des nuits déjà occupées (surréservation à régler).
 */
final class IcalConflict extends Notification implements ShouldQueue
{
    use Queueable;

    /** @param list<string> $periods */
    public function __construct(public readonly IcalFeed $feed, public readonly array $periods)
    {
        $this->afterCommit();
    }

    /** @param list<string> $periods */
    public static function dispatchFor(IcalFeed $feed, array $periods): void
    {
        Notifier::route('mail', app(Settings::class)->string('email'))->notify(new self($feed, $periods));
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $feed = $this->feed->loadMissing('unit.room');
        $where = ($feed->unit->room->name ?? '').' · unité '.$feed->unit->code;

        return (new MailMessage)
            ->subject("⚠ Double réservation possible · {$feed->name} · {$where}")
            ->line("Le calendrier « {$feed->name} » contient des réservations sur des nuits déjà occupées sur le site ({$where}) :")
            ->lines($this->periods)
            ->line('Rien n\'a été écrasé. Vérifiez et déplacez un des clients (changer d\'unité) ou annulez sur la plateforme.')
            ->action('Ouvrir le planning', url('/admin/planning'));
    }
}
