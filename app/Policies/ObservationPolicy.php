<?php

namespace App\Policies;

use App\Models\Observation;
use App\Models\User;
use App\Policies\Concerns\ChecksScope;

class ObservationPolicy
{
    use ChecksScope;

    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['admin_it', 'gestionnaire_audit', 'auditeur_it', 'cac']);
    }

    public function view(User $user, Observation $observation): bool
    {
        return $this->userHasAccessToAudit($user, $observation->audit);
    }

    public function create(User $user): bool
    {
        return $user->can('observations.create');
    }

    public function update(User $user, Observation $observation): bool
    {
        // Seul le CAC créateur peut modifier sa propre observation
        // tant que l'audit n'est pas clôturé
        if ($observation->audit->isReadOnly()) {
            return false;
        }

        return $observation->created_by === $user->id
            || $user->hasRole('admin_it');
    }

    public function delete(User $user, Observation $observation): bool
    {
        if ($observation->audit->isReadOnly()) {
            return false;
        }

        return $observation->created_by === $user->id
            || $user->hasRole('admin_it');
    }
}