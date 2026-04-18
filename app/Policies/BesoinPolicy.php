<?php

namespace App\Policies;

use App\Models\Besoin;
use App\Models\User;
use App\Policies\Concerns\ChecksScope;

class BesoinPolicy
{
    use ChecksScope;

    public function viewAny(User $user): bool
    {
        return $user->can('besoins.view');
    }

    public function view(User $user, Besoin $besoin): bool
    {
        return $user->can('besoins.view')
            && $this->userHasAccessToAudit($user, $besoin->audit);
    }

    public function create(User $user, ?Besoin $besoin = null): bool
    {
        // Seuls les CAC créent des besoins (sur leurs audits)
        if (! $user->can('besoins.create')) {
            return false;
        }

        // Si on crée un besoin sur un audit spécifique, vérifier l'accès
        if ($besoin && $besoin->audit) {
            return $this->userHasAccessToAudit($user, $besoin->audit);
        }

        // Pour la création générale, vérifier que l'utilisateur est CAC
        return $user->hasRole('cac');
    }

    public function update(User $user, Besoin $besoin): bool
    {
        // Verrouillé après validation
        if (! $besoin->isModifiable()) {
            return false;
        }

        // Le créateur (CAC) ou un admin peut modifier tant que c'est en brouillon
        if ($user->hasRole('admin_it')) {
            return true;
        }

        if ($user->hasRole('cac') && $besoin->created_by === $user->id) {
            return $this->userHasAccessToAudit($user, $besoin->audit);
        }

        return false;
    }

    public function delete(User $user, Besoin $besoin): bool
    {
        return $user->hasRole('admin_it') && $besoin->isModifiable();
    }
}