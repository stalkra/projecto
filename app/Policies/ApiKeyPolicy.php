<?php

namespace App\Policies;

use App\Models\ApiKey;
use App\Models\Project;
use App\Models\User;

class ApiKeyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, ApiKey $apiKey): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $apiKey->project !== null
            && ($user->roleFor($apiKey->project)?->canManageApiKeys() ?? false);
    }

    public function create(User $user, Project $project): bool
    {
        return $user->roleFor($project)?->canManageApiKeys() ?? false;
    }

    public function rotate(User $user, ApiKey $apiKey): bool
    {
        return $this->view($user, $apiKey);
    }

    public function revoke(User $user, ApiKey $apiKey): bool
    {
        return $this->view($user, $apiKey);
    }
}
