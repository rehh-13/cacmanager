<?php

namespace App\Notifications;

use App\Models\Observation;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ObservationCritique extends Notification
{
    use Queueable;

    public function __construct(public Observation $observation) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $audit = $this->observation->audit;
        $url = route('audits.show', $audit->id_audit);

        $typeLabels = [
            'remarque'       => 'Remarque',
            'recommandation' => 'Recommandation',
            'non_conformite' => 'Non-conformité',
        ];

        $niveauLabels = [
            'eleve'    => 'Élevé',
            'critique' => 'CRITIQUE',
        ];

        $niveauLibelle = $niveauLabels[$this->observation->niveau_risque] ?? $this->observation->niveau_risque;
        $typeLibelle   = $typeLabels[$this->observation->type_observation] ?? $this->observation->type_observation;

        return (new MailMessage)
            ->subject('[CAC Manager] Observation ' . $niveauLibelle . ' — ' . $audit->reference_audit)
            ->greeting('Bonjour ' . ($notifiable->prenom ?? '') . ',')
            ->line('Une observation de niveau **' . $niveauLibelle . '** vient d\'être enregistrée par un commissaire aux comptes et requiert votre attention.')
            ->line('---')
            ->line('**Audit :** ' . $audit->reference_audit . ' — ' . $audit->filiale->nom_filiale)
            ->line('**Type :** ' . $typeLibelle)
            ->line('**Niveau de risque :** ' . $niveauLibelle)
            ->line('**Titre :** ' . $this->observation->titre)
            ->line('**Description :**')
            ->line('> ' . $this->observation->description)
            ->line('**Enregistrée par :** ' . $this->observation->createur->full_name)
            ->line('---')
            ->action('Voir l\'audit complet', $url)
            ->line('Merci de prendre les actions correctives nécessaires dans les meilleurs délais.')
            ->salutation('Cordialement,
L\'équipe NSIA CAC Manager');
    }
}
