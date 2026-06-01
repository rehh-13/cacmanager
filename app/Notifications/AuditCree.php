<?php

namespace App\Notifications;

use App\Models\Audit;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AuditCree extends Notification
{
    use Queueable;

    public function __construct(public Audit $audit) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = route('audits.show', $this->audit->id_audit);

        return (new MailMessage)
            ->subject('[CAC Manager] Nouvel audit assigné — ' . $this->audit->reference_audit)
            ->greeting('Bonjour ' . ($notifiable->prenom ?? '') . ',')
            ->line('Un nouvel audit vous a été assigné. Veuillez définir les besoins afin que le responsable IT puisse soumettre les évidences correspondantes.')
            ->line('---')
            ->line('**Référence :** ' . $this->audit->reference_audit)
            ->line('**Filiale :** ' . $this->audit->filiale->nom_filiale)
            ->line('**Période :** ' . $this->audit->periode->libelle_periode)
            ->line('**Cabinet :** ' . $this->audit->equipeCac->entrepriseCac->raison_sociale)
            ->line('---')
            ->action('Accéder à l\'audit', $url)
            ->line('Connectez-vous sur la plateforme pour commencer à définir les besoins de cet audit.')
            ->salutation('Cordialement,
L\'équipe NSIA CAC Manager');
    }
}
