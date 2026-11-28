<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Project $project): bool
    {
        return $user->roleFor($project) !== null;
    }

    public function create(User $user): bool
    {
        return $user->role->canCreateProjects();
    }

    public function update(User $user, Project $project): bool
    {
        return $user->roleFor($project)?->canManageProject() ?? false;
    }

    public function archive(User $user, Project $project): bool
    {
        return $this->update($user, $project);
    }

    public function manageMembers(User $user, Project $project): bool
    {
        return $user->roleFor($project)?->canManageMembers() ?? false;
    }

    public function manageSprints(User $user, Project $project): bool
    {
        return $user->roleFor($project)?->canManageSprints() ?? false;
    }

    public function manageApiKeys(User $user, Project $project): bool
    {
        return $user->roleFor($project)?->canManageApiKeys() ?? false;
    }

    public function createTicket(User $user, Project $project): bool
    {
        return $user->roleFor($project)?->canCreateTicket() ?? false;
    }
}
