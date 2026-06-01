<?php

namespace App\Policies;

use App\Models\Evidence;
use App\Models\User;
use App\Policies\Concerns\ChecksScope;

class EvidencePolicy
{
    use ChecksScope;

    public function viewAny(User $user): bool
    {
        return $user->can('evidences.view');
    }

    public function view(User $user, Evidence $evidence): bool
    {
        $audit = $evidence->besoin->audit;

        // CAC : voit les évidences dès que l'audit est publié (et toutes les phases suivantes)
        if ($user->hasRole('cac')) {
            $statesVisibleByCac = ['publie_cac', 'approuve', 'non_conforme', 'cloture'];

            return in_array($audit->statut_audit, $statesVisibleByCac)
                && $this->userIsCacOnAudit($user, $audit);
        }

        return $user->can('evidences.view')
            && $this->userHasAccessToAudit($user, $audit);
    }

    public function download(User $user, Evidence $evidence): bool
    {
        return $this->view($user, $evidence);
    }

    public function upload(User $user, Evidence $evidence): bool
    {
        // Pour create on n'a pas encore l'instance, on vérifie juste la permission
        return $user->can('evidences.upload');
    }

    public function update(User $user, Evidence $evidence): bool
    {
        // Une évidence validée ou rejetée est immuable
        if ($evidence->isReadOnly()) {
            return false;
        }

        // Seul l'uploader peut modifier sa propre évidence en brouillon/soumise
        return $evidence->uploaded_by === $user->id
            || $user->hasRole('admin_it');
    }

    /**
     * Validation par un auditeur IT (avec règle anti-auto-validation).
     */
    public function valider(User $user, Evidence $evidence): bool
    {
        if (! $user->can('evidences.valider')) {
            return false;
        }

        // Pas d'auto-validation
        if ($evidence->uploaded_by === $user->id) {
            return false;
        }

        // L'évidence doit être en attente de validation
        if ($evidence->statut_evidence !== 'soumise') {
            return false;
        }

        return $this->userHasAccessToAudit($user, $evidence->besoin->audit);
    }

    public function rejeter(User $user, Evidence $evidence): bool
    {
        // Mêmes règles que valider
        return $this->valider($user, $evidence)
            && $user->can('evidences.rejeter');
    }

    public function delete(User $user, Evidence $evidence): bool
    {
        // Très restrictif : admin uniquement, et seulement si pas validée
        return $user->hasRole('admin_it') && ! $evidence->isReadOnly();
    }
}