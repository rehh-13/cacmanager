<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Validation;
use App\Policies\Concerns\ChecksScope;

class ValidationPolicy
{
    use ChecksScope;

    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['admin_it', 'gestionnaire_audit', 'auditeur_it']);
    }

    public function view(User $user, Validation $validation): bool
    {
        return $this->userHasAccessToAudit($user, $validation->evidence->besoin->audit);
    }

    // Une validation est immuable - création gérée par EvidencePolicy::valider()
    public function create(User $user): bool { return false; }
    public function update(User $user, Validation $validation): bool { return false; }
    public function delete(User $user, Validation $validation): bool { return false; }
}