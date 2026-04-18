<?php

namespace App\Services;

use App\Models\Audit;
use App\Models\Evidence;
use App\Models\Observation;
use App\Models\Recommandation;
use App\Models\User;
use Spatie\Activitylog\Models\Activity;

class DashboardService
{
    public function __construct(protected User $user) {}

    /**
     * Statistiques principales adaptées au profil de l'utilisateur.
     */
    public function getStats(): array
    {
        return [
            'audits' => $this->getAuditsStats(),
            'evidences_en_attente' => $this->getEvidencesEnAttente(),
            'observations_critiques' => $this->getObservationsCritiques(),
            'recommandations_en_retard' => $this->getRecommandationsEnRetard(),
        ];
    }

    /**
     * Stats audits : total + répartition par statut, avec filtre périmètre.
     */
    protected function getAuditsStats(): array
    {
        $query = $this->scopedAuditsQuery();

        $total = (clone $query)->count();
        $enCours = (clone $query)->whereNotIn('statut_audit', ['cloture', 'approuve', 'non_conforme'])->count();
        $publies = (clone $query)->where('statut_audit', 'publie_cac')->count();
        $cloturesNonConformes = (clone $query)->where('statut_audit', 'non_conforme')->count();

        return [
            'total'                  => $total,
            'en_cours'               => $enCours,
            'publies_cac'            => $publies,
            'non_conformes'          => $cloturesNonConformes,
        ];
    }

    /**
     * Évidences soumises mais pas encore validées (visible pour les valideurs).
     */
    protected function getEvidencesEnAttente(): int
    {
        if (! $this->user->hasAnyRole(['admin_it', 'gestionnaire_audit', 'auditeur_it'])) {
            return 0;
        }

        return Evidence::query()
            ->where('statut_evidence', 'soumise')
            ->where('is_active', true)
            ->count();
    }

    /**
     * Nombre d'observations critiques (élevé + critique) accessibles à l'utilisateur.
     */
    protected function getObservationsCritiques(): int
    {
        $auditIds = $this->scopedAuditsQuery()->pluck('id_audit');

        return Observation::query()
            ->whereIn('id_audit', $auditIds)
            ->whereIn('niveau_risque', ['eleve', 'critique'])
            ->count();
    }

    /**
     * Recommandations en retard (date d'échéance dépassée et pas appliquées).
     */
    protected function getRecommandationsEnRetard(): int
    {
        $query = Recommandation::query()
            ->whereIn('statut', ['ouverte', 'en_cours'])
            ->whereDate('date_echeance', '<', now());

        // Filtrer pour l'IT filiale : uniquement ses recommandations
        if ($this->user->hasRole('it_filiale')) {
            $query->where('responsable_id', $this->user->id);
        } elseif ($this->user->hasRole('cac')) {
            // Le CAC voit les recommandations de ses audits
            $query->whereHas('rapport.audit', fn($q) =>
                $q->whereIn('id_equipe_cac', $this->user->equipesCac()->pluck('equipes_cac.id_equipe_cac'))
            );
        }

        return $query->count();
    }

    /**
     * Répartition par statut pour graphique camembert.
     */
    public function getAuditsByStatus(): array
    {
        $rows = $this->scopedAuditsQuery()
            ->selectRaw('statut_audit, COUNT(*) as total')
            ->groupBy('statut_audit')
            ->pluck('total', 'statut_audit')
            ->toArray();

        $labels = [
            'en_preparation' => 'En préparation',
            'en_validation'  => 'En validation',
            'publie_cac'     => 'Publié CAC',
            'conforme'       => 'Conforme',
            'non_conforme'   => 'Non conforme',
            'cloture'        => 'Clôturé',
        ];

        $result = [];
        foreach ($labels as $key => $label) {
            $result[] = [
                'statut' => $key,
                'label'  => $label,
                'count'  => $rows[$key] ?? 0,
            ];
        }

        return $result;
    }

    /**
     * 5 derniers audits accessibles à l'utilisateur.
     */
    public function getRecentAudits(int $limit = 5): array
    {
        return $this->scopedAuditsQuery()
            ->with(['filiale', 'periode'])
            ->latest()
            ->limit($limit)
            ->get()
            ->map(fn($a) => [
                'id'         => $a->id_audit,
                'reference'  => $a->reference_audit,
                'filiale'    => $a->filiale->nom_filiale,
                'periode'    => $a->periode->libelle_periode,
                'statut'     => $a->statut_audit,
                'created_at' => $a->created_at->diffForHumans(),
            ])
            ->toArray();
    }

    /**
     * 5 dernières activités du journal.
     */
    public function getRecentActivity(int $limit = 8): array
    {
        return Activity::query()
            ->where('log_name', 'cac')
            ->with('causer')
            ->latest()
            ->limit($limit)
            ->get()
            ->map(fn($log) => [
                'id'           => $log->id,
                'description'  => $log->description,
                'event'        => $log->event,
                'subject_type' => class_basename($log->subject_type),
                'causer'       => $log->causer
                    ? ($log->causer->prenom . ' ' . $log->causer->nom)
                    : 'Système',
                'created_at'   => $log->created_at->diffForHumans(),
            ])
            ->toArray();
    }

    /**
     * Query de base sur les audits avec filtrage périmètre.
     */
    protected function scopedAuditsQuery()
    {
        $query = Audit::query();

        if ($this->user->hasRole('it_filiale')) {
            $query->whereIn('id_filiale', $this->user->filiales()->pluck('filiales.id_filiale'));
        } elseif ($this->user->hasRole('cac')) {
            $query->whereIn('id_equipe_cac', $this->user->equipesCac()->pluck('equipes_cac.id_equipe_cac'))
                  ->whereIn('statut_audit', ['publie_cac', 'approuve', 'non_conforme']);
        }

        return $query;
    }
}