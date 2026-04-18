<?php

namespace App\Helpers;

use App\Models\User;
use Spatie\Activitylog\Facades\CauserResolver;

class AuditHelper
{
    /**
     * Définit l'utilisateur "causer" pour les logs Spatie dans un contexte non-HTTP
     * (commandes, seeders, jobs).
     */
    public static function actAs(User $user, callable $callback): mixed
    {
        CauserResolver::setCauser($user);
        try {
            return $callback();
        } finally {
            CauserResolver::setCauser(null);
        }
    }
}