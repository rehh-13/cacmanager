<?php

namespace App\Notifications;

use App\Models\Validation;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EvidenceRejetee extends Notification
{
    use Queueable;

    public function __construct(public Validation $validation) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $evidence = $this->validation->evidence;
        $besoin   = $evidence->besoin;
        $audit    = $besoin->audit;
        $url      = route('besoins.show', $besoin->id_besoin);

        return (new MailMessage)
            ->subject('[CAC Manager] Évidence rejetée — ' . $evidence->nom_original)
            ->greeting('Bonjour ' . ($notifiable->prenom ?? '') . ',')
            ->line('Votre évidence a été **rejetée** par l\'auditeur IT et nécessite une correction.')
            ->line('---')
            ->line('**Audit :** ' . $audit->reference_audit . ' — ' . $audit->filiale->nom_filiale)
            ->line('**Besoin :** ' . $besoin->intitule)
            ->line('**Fichier :** ' . $evidence->nom_original . ' (v' . $evidence->version . ')')
            ->line('**Rejetée par :** ' . $this->validation->validateur->full_name)
            ->line('**Motif du rejet :**')
            ->line('> ' . $this->validation->commentaire)
            ->line('---')
            ->action('Corriger et soumettre une nouvelle version', $url)
            ->line('Merci de prendre en compte le motif de rejet et de soumettre une version corrigée dans les meilleurs délais.')
            ->salutation('Cordialement,
L\'équipe NSIA CAC Manager');
    }
}
