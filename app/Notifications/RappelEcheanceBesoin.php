<?php

namespace App\Notifications;

use App\Models\Besoin;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RappelEcheanceBesoin extends Notification
{
    use Queueable;

    /**
     * @param Besoin $besoin
     * @param int $joursRestants Nombre de jours restants avant échéance (négatif si dépassée)
     */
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
        $url = url('/besoins/' . $this->besoin->id_besoin);

        // Adapter le sujet et le ton selon l'urgence
        if ($this->joursRestants > 0) {
            $emoji = $this->joursRestants <= 1 ? '🚨' : '⏰';
            $urgenceTexte = $this->joursRestants === 1
                ? 'demain'
                : 'dans ' . $this->joursRestants . ' jours';
            $sujet = $emoji . ' Rappel : besoin à fournir ' . $urgenceTexte;
            $intro = 'Le besoin suivant arrive à échéance **' . $urgenceTexte . '**.';
        } else {
            $sujet = '🔴 Échéance DÉPASSÉE — action requise';
            $joursRetard = abs($this->joursRestants);
            $intro = 'Le besoin suivant a une échéance **dépassée depuis '
                . $joursRetard . ' jour' . ($joursRetard > 1 ? 's' : '') . '**.';
        }

        $message = (new MailMessage)
            ->subject($sujet . ' — ' . $audit->reference_audit)
            ->greeting('Bonjour ' . ($notifiable->prenom ?? '') . ',')
            ->line($intro)
            ->line('**Audit :** ' . $audit->reference_audit . ' — ' . $audit->filiale->nom_filiale)
            ->line('**Besoin :** ' . $this->besoin->intitule)
            ->line('**Référence :** ' . $this->besoin->reference_besoin)
            ->line('**Date d\'échéance :** ' . $this->besoin->date_echeance->format('d/m/Y'))
            ->line('**Description :**')
            ->line('> ' . \Illuminate\Support\Str::limit($this->besoin->description, 300));

        // Statut actuel des évidences
        $evidenceActive = $this->besoin->evidences()->where('is_active', true)->first();
        if ($evidenceActive) {
            $statutLabel = match($evidenceActive->statut_evidence) {
                'brouillon' => '📝 Brouillon (à soumettre)',
                'soumise'   => '⏳ Soumise (en attente de validation)',
                'rejetee'   => '❌ Rejetée (à corriger)',
                default     => $evidenceActive->statut_evidence,
            };
            $message->line('**Statut actuel :** ' . $statutLabel);
        } else {
            $message->line('**Statut actuel :** ⚠️ Aucune évidence chargée');
        }

        return $message
            ->action($this->joursRestants > 0 ? 'Charger / mettre à jour l\'évidence' : '⚡ Action urgente requise', $url)
            ->line('Merci de prendre les actions nécessaires sans tarder.')
            ->salutation('— L\'équipe CAC Manager');
    }
}