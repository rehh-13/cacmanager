<?php

namespace App\Observers;

use App\Models\Observation;
use App\Models\User;
use App\Notifications\ObservationCritique;
use Illuminate\Support\Facades\Notification;

class ObservationObserver
{
    /**
     * Déclenchée automatiquement après chaque création d'observation.
     */
    public function created(Observation $observation): void
    {
        // Ne notifier que pour les observations critiques ou élevées
        if (! in_array($observation->niveau_risque, ['eleve', 'critique'])) {
            return;
        }

        $observation->load('audit.filiale', 'createur');

        // Destinataires :
        // 1. Tous les gestionnaires audit (vue d'ensemble)
        // 2. Les IT filiales rattachés à cette filiale (action concrète)
        $gestionnaires = User::role('gestionnaire_audit')
            ->where('statut_compte', 'actif')
            ->get();

        $itFiliales = User::role('it_filiale')
            ->where('statut_compte', 'actif')
            ->whereHas('filiales', fn($q) => $q->where('filiales.id_filiale', $observation->audit->id_filiale))
            ->get();

        $destinataires = $gestionnaires->merge($itFiliales)->unique('id');

        if ($destinataires->isNotEmpty()) {
            Notification::send($destinataires, new ObservationCritique($observation));
        }
    }
}