<?php

namespace App\Notifications;

use App\Models\Besoin;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RappelEcheanceBesoin extends Notification
{
    use Queueable;

    public function __construct(
        public Besoin $besoin,
        public int $joursRestants
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $audit = $this->besoin->audit;
        $url   = route('besoins.show', $this->besoin->id_besoin);

        if ($this->joursRestants > 0) {
            $urgenceTexte = $this->joursRestants === 1
                ? 'demain'
                : 'dans ' . $this->joursRestants . ' jours';
            $sujet = 'Rappel d\'échéance : besoin à fournir ' . $urgenceTexte;
            $intro = 'Le besoin suivant arrive à échéance **' . $urgenceTexte . '**.';
            $actionLabel = 'Charger / mettre à jour l\'évidence';
        } else {
            $joursRetard = abs($this->joursRestants);
            $sujet = 'Échéance dépassée — action requise';
            $intro = 'Le besoin suivant a une échéance **dépassée depuis '
                . $joursRetard . ' jour' . ($joursRetard > 1 ? 's' : '') . '**.';
            $actionLabel = 'Prendre les mesures nécessaires';
        }

        $message = (new MailMessage)
            ->subject('[CAC Manager] ' . $sujet . ' — ' . $audit->reference_audit)
            ->greeting('Bonjour ' . ($notifiable->prenom ?? '') . ',')
            ->line($intro)
            ->line('---')
            ->line('**Audit :** ' . $audit->reference_audit . ' — ' . $audit->filiale->nom_filiale)
            ->line('**Besoin :** ' . $this->besoin->intitule)
            ->line('**Référence :** ' . $this->besoin->reference_besoin)
            ->line('**Date d\'échéance :** ' . $this->besoin->date_echeance->format('d/m/Y'))
            ->line('**Description :**')
            ->line('> ' . \Illuminate\Support\Str::limit($this->besoin->description, 300));

        $evidenceActive = $this->besoin->evidences()->where('is_active', true)->first();
        if ($evidenceActive) {
            $statutLabel = match($evidenceActive->statut_evidence) {
                'brouillon' => 'Brouillon (à soumettre)',
                'soumise'   => 'Soumise (en attente de validation)',
                'rejetee'   => 'Rejetée (à corriger)',
                default     => $evidenceActive->statut_evidence,
            };
            $message->line('**Statut actuel :** ' . $statutLabel);
        } else {
            $message->line('**Statut actuel :** Aucune évidence chargée');
        }

        return $message
            ->line('---')
            ->action($actionLabel, $url)
            ->line('Merci de prendre les actions nécessaires sans tarder.')
            ->salutation('Cordialement,
L\'équipe NSIA CAC Manager');
    }
}
