<?php

namespace App\Policies;

use App\Models\RapportAudit;
use App\Models\User;
use App\Policies\Concerns\ChecksScope;

class RapportAuditPolicy
{
    use ChecksScope;

    public function viewAny(User $user): bool
    {
        return $user->can('rapports.view');
    }

    public function view(User $user, RapportAudit $rapport): bool
    {
        return $user->can('rapports.view')
            && $this->userHasAccessToAudit($user, $rapport->audit);
    }

    public function create(User $user): bool
    {
        return $user->can('rapports.create');
    }

    /**
     * Génération d'un rapport sur un audit donné (méthode custom).
     */
    public function genererPour(User $user, \App\Models\Audit $audit): bool
    {
        if (! $user->can('rapports.create')) {
            return false;
        }

        // Seuls les CAC affectés à l'audit peuvent générer son rapport
        if ($user->hasRole('cac')) {
            return $this->userIsCacOnAudit($user, $audit) && $audit->isPublieCac();
        }

        return false;
    }

    public function update(User $user, RapportAudit $rapport): bool
    {
        // Un rapport est essentiellement immuable une fois publié
        return false;
    }

    public function delete(User $user, RapportAudit $rapport): bool
    {
        return $user->hasRole('admin_it') && ! $rapport->isFinal();
    }
}