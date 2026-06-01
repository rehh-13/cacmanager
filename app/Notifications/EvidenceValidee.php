<?php

namespace App\Notifications;

use App\Models\Validation;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EvidenceValidee extends Notification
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

        $message = (new MailMessage)
            ->subject('[CAC Manager] Évidence validée — ' . $evidence->nom_original)
            ->greeting('Bonjour ' . ($notifiable->prenom ?? '') . ',')
            ->line('Votre évidence a été **validée** par l\'auditeur IT.')
            ->line('---')
            ->line('**Audit :** ' . $audit->reference_audit . ' — ' . $audit->filiale->nom_filiale)
            ->line('**Besoin :** ' . $besoin->intitule)
            ->line('**Fichier :** ' . $evidence->nom_original . ' (v' . $evidence->version . ')')
            ->line('**Validée par :** ' . $this->validation->validateur->full_name);

        if ($this->validation->commentaire) {
            $message->line('**Commentaire :** ' . $this->validation->commentaire);
        }

        return $message
            ->line('---')
            ->action('Voir le besoin', $url)
            ->line('Merci pour votre contribution à cet audit.')
            ->salutation('Cordialement,
L\'équipe NSIA CAC Manager');
    }
}
