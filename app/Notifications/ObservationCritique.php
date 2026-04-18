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
        $url = url('/audits/' . $audit->id_audit);

        $typeLabels = [
            'remarque'        => 'Remarque',
            'recommandation'  => 'Recommandation',
            'non_conformite'  => 'Non-conformité',
        ];

        $niveauLabels = [
            'eleve'    => '🟠 Élevé',
            'critique' => '🔴 CRITIQUE',
        ];

        return (new MailMessage)
            ->subject('⚠️ ' . strtoupper($typeLabels[$this->observation->type_observation] ?? '') . ' ' . ($niveauLabels[$this->observation->niveau_risque] ?? '') . ' — ' . $audit->reference_audit)
            ->greeting('Bonjour ' . ($notifiable->prenom ?? '') . ',')
            ->line('Une observation de niveau **' . ($niveauLabels[$this->observation->niveau_risque] ?? $this->observation->niveau_risque) . '** vient d\'être enregistrée par un commissaire aux comptes.')
            ->line('**Audit :** ' . $audit->reference_audit . ' — ' . $audit->filiale->nom_filiale)
            ->line('**Type :** ' . ($typeLabels[$this->observation->type_observation] ?? $this->observation->type_observation))
            ->line('**Niveau de risque :** ' . ($niveauLabels[$this->observation->niveau_risque] ?? $this->observation->niveau_risque))
            ->line('**Titre :** ' . $this->observation->titre)
            ->line('**Description :**')
            ->line('> ' . $this->observation->description)
            ->line('**Créée par :** ' . $this->observation->createur->full_name)
            ->action('Voir l\'audit complet', $url)
            ->line('Cette observation requiert une attention particulière. Merci de prendre les actions nécessaires.')
            ->salutation('— L\'équipe CAC Manager');
    }
}