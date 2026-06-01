<?php

namespace App\Notifications;

use App\Models\Audit;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AuditPublie extends Notification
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
        $besoinsCount = $this->audit->besoins()->count();
        $evidencesCount = \App\Models\Evidence::whereIn(
            'id_besoin',
            $this->audit->besoins()->pluck('id_besoin')
        )->where('statut_evidence', 'validee')->count();

        return (new MailMessage)
            ->subject('[CAC Manager] Audit publié — ' . $this->audit->reference_audit)
            ->greeting('Bonjour ' . ($notifiable->prenom ?? '') . ',')
            ->line('L\'audit auquel vous êtes affecté(e) vient d\'être **publié** et est désormais accessible depuis votre espace CAC.')
            ->line('---')
            ->line('**Référence :** ' . $this->audit->reference_audit)
            ->line('**Filiale :** ' . $this->audit->filiale->nom_filiale)
            ->line('**Période :** ' . $this->audit->periode->libelle_periode)
            ->line('**Cabinet :** ' . $this->audit->equipeCac->entrepriseCac->raison_sociale)
            ->line('**Besoins définis :** ' . $besoinsCount)
            ->line('**Évidences validées :** ' . $evidencesCount)
            ->line('---')
            ->action('Accéder à l\'audit', $url)
            ->line('Vous pouvez désormais consulter les évidences, créer des observations et rédiger votre rapport.')
            ->salutation('Cordialement,
L\'équipe NSIA CAC Manager');
    }
}
