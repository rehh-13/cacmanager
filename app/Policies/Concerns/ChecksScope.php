<?php

namespace App\Policies\Concerns;

use App\Models\Audit;
use App\Models\Filiale;
use App\Models\User;

trait ChecksScope
{
    /**
     * L'utilisateur a-t-il accès à cette filiale via son périmètre ?
     */
    protected function userHasAccessToFiliale(User $user, Filiale|int $filiale): bool
    {
        $idFiliale = $filiale instanceof Filiale ? $filiale->id_filiale : $filiale;

        // Admin et Gestionnaire Audit voient tout
        if ($user->hasAnyRole(['admin_it', 'gestionnaire_audit'])) {
            return true;
        }

        // IT Filiale : vérifier dans utilisateur_filiale
        if ($user->hasRole('it_filiale')) {
            return $user->filiales()
                ->where('filiales.id_filiale', $idFiliale)
                ->exists();
        }

        // Auditeur IT : tous les périmètres internes (à ajuster si besoin)
        if ($user->hasRole('auditeur_it')) {
            return true;
        }

        return false;
    }

    /**
     * L'utilisateur (CAC) est-il membre de l'équipe affectée à cet audit ?
     */
    protected function userIsCacOnAudit(User $user, Audit $audit): bool
    {
        if (! $user->hasRole('cac')) {
            return false;
        }

        return $audit->equipeCac
            ->membres()
            ->where('users.id', $user->id)
            ->exists();
    }

    /**
     * L'utilisateur a-t-il accès à cet audit (selon son profil et son périmètre) ?
     */
    protected function userHasAccessToAudit(User $user, Audit $audit): bool
    {
        // Admin / Gestionnaire / Auditeur IT : accès global
        if ($user->hasAnyRole(['admin_it', 'gestionnaire_audit', 'auditeur_it'])) {
            return true;
        }

        // IT Filiale : seulement les audits de SES filiales
        if ($user->hasRole('it_filiale')) {
            return $this->userHasAccessToFiliale($user, $audit->id_filiale);
        }

        // CAC : accès dès qu'il est membre de l'équipe (indépendamment du statut de publication)
        if ($user->hasRole('cac')) {
            return $this->userIsCacOnAudit($user, $audit);
        }

        return false;
    }
}