<?php

namespace App\Policies;

use App\Models\Audit;
use App\Models\User;
use App\Policies\Concerns\ChecksScope;

class AuditPolicy
{
    use ChecksScope;

    public function viewAny(User $user): bool
    {
        return $user->can('audits.view');
    }

    public function view(User $user, Audit $audit): bool
    {
        return $user->can('audits.view')
            && $this->userHasAccessToAudit($user, $audit);
    }

    public function create(User $user): bool
{
    return $user->hasAnyRole(['admin_it', 'gestionnaire_audit']);
}

    public function update(User $user, Audit $audit): bool
    {
        if ($audit->isReadOnly()) {
            return false;
        }

        return $user->can('audits.manage')
            && $this->userHasAccessToAudit($user, $audit);
    }

    public function publier(User $user, Audit $audit): bool
    {
        // Publication désormais 100% automatique
        return false;
    }

    public function cloturer(User $user, Audit $audit): bool
    {
        return $user->can('audits.manage')
            && in_array($audit->statut_audit, ['approuve', 'non_conforme']);
    }

    public function delete(User $user, Audit $audit): bool
    {
        // Personne ne supprime un audit (soft delete réservé à l'admin)
        return $user->hasRole('admin_it') && ! $audit->isReadOnly();
    }
}