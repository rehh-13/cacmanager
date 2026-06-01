<?php

namespace App\Notifications;

use App\Models\Evidence;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EvidenceSoumise extends Notification
{
    use Queueable;

    public function __construct(public Evidence $evidence) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $besoin = $this->evidence->besoin;
        $audit  = $besoin->audit;
        $url    = route('besoins.show', $besoin->id_besoin);

        return (new MailMessage)
            ->subject('[CAC Manager] Nouvelle évidence à valider — ' . $audit->reference_audit)
            ->greeting('Bonjour ' . ($notifiable->prenom ?? 'auditeur') . ',')
            ->line('Une nouvelle évidence vient d\'être soumise et attend votre validation.')
            ->line('---')
            ->line('**Audit :** ' . $audit->reference_audit . ' — ' . $audit->filiale->nom_filiale)
            ->line('**Besoin :** ' . $besoin->intitule)
            ->line('**Fichier :** ' . $this->evidence->nom_original . ' (v' . $this->evidence->version . ')')
            ->line('**Soumise par :** ' . $this->evidence->uploader->full_name)
            ->line('---')
            ->action('Voir et valider l\'évidence', $url)
            ->line('Merci de procéder à la validation dans les meilleurs délais.')
            ->salutation('Cordialement,
L\'équipe NSIA CAC Manager');
    }
}
