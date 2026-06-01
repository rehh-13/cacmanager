<?php

namespace App\Services;

use App\Models\Audit;
use App\Models\Besoin;
use App\Models\Evidence;
use App\Models\Filiale;
use App\Models\Observation;
use App\Models\Pays;
use App\Models\Recommandation;
use App\Models\RapportAudit;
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
            'approuve'       => 'Approuvé',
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
     * 5 dernières activités du journal, filtrées par périmètre utilisateur.
     */
    public function getRecentActivity(int $limit = 8): array
    {
        $query = Activity::query()
            ->where('log_name', 'cac')
            ->with('causer');

        if (! $this->user->hasAnyRole(['admin_it', 'gestionnaire_audit'])) {
            $auditIds   = $this->scopedAuditsQuery()->pluck('id_audit');
            $besoinIds  = Besoin::whereIn('id_audit', $auditIds)->pluck('id_besoin');
            $evidenceIds = Evidence::whereIn('id_besoin', $besoinIds)->pluck('id_evidence');
            $rapportIds = RapportAudit::whereIn('id_audit', $auditIds)->pluck('id_rapport');

            $query->where(function ($q) use ($auditIds, $besoinIds, $evidenceIds, $rapportIds) {
                $q->where('causer_id', $this->user->id)
                  ->orWhere(function ($q2) use ($auditIds) {
                      $q2->where('subject_type', 'App\\Models\\Audit')
                         ->whereIn('subject_id', $auditIds);
                  })
                  ->orWhere(function ($q2) use ($besoinIds) {
                      $q2->where('subject_type', 'App\\Models\\Besoin')
                         ->whereIn('subject_id', $besoinIds);
                  })
                  ->orWhere(function ($q2) use ($evidenceIds) {
                      $q2->where('subject_type', 'App\\Models\\Evidence')
                         ->whereIn('subject_id', $evidenceIds);
                  })
                  ->orWhere(function ($q2) use ($rapportIds) {
                      $q2->where('subject_type', 'App\\Models\\RapportAudit')
                         ->whereIn('subject_id', $rapportIds);
                  });
            });
        }

        return $query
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
     * Répartition des audits par pays pour la carte Afrique de l'Ouest.
     */
    public function getAuditsByCountry(): array
    {
        $query = $this->user->hasRole('it_filiale')
            ? Audit::query()->whereIn('id_filiale', $this->user->filiales()->pluck('filiales.id_filiale'))
            : Audit::query();

        $auditsByFiliale = $query
            ->with('filiale')
            ->get()
            ->groupBy(fn($a) => $a->filiale?->id_pays);

        return Pays::where('statut', 'actif')
            ->get()
            ->map(function ($pays) use ($auditsByFiliale) {
                $audits = $auditsByFiliale->get($pays->id_pays, collect());
                return [
                    'code_iso' => $pays->code_iso,
                    'libelle'  => $pays->libelle,
                    'total'    => $audits->count(),
                    'en_cours' => $audits->whereNotIn('statut_audit', ['cloture', 'approuve'])->count(),
                    'statuts'  => $audits->groupBy('statut_audit')
                        ->map(fn($g) => $g->count())
                        ->toArray(),
                ];
            })
            ->values()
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