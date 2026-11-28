<?php

namespace App\Services;

use App\Enums\ProjectRole;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProjectService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $actor, array $data): Project
    {
        return DB::transaction(function () use ($actor, $data): Project {
            $ownerId = $data['owner_id'] ?? $actor->id;
            $owner = User::query()->whereKey($ownerId)->where('is_active', true)->firstOrFail();

            $project = Project::create([
                'name' => $data['name'],
                'key' => strtoupper($data['key']),
                'description' => $data['description'] ?? null,
                'start_date' => $data['start_date'] ?? null,
                'target_date' => $data['target_date'] ?? null,
                'status' => $data['status'] ?? ProjectStatus::Active,
                'owner_id' => $owner->id,
                'created_by' => $actor->id,
            ]);

            $this->addMember($project, $owner, ProjectRole::Manager);

            return $project->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Project $project, array $data): Project
    {
        $project->fill([
            'name' => $data['name'] ?? $project->name,
            'key' => isset($data['key']) ? strtoupper($data['key']) : $project->key,
            'description' => $data['description'] ?? $project->description,
            'start_date' => $data['start_date'] ?? $project->start_date,
            'target_date' => $data['target_date'] ?? $project->target_date,
            'status' => $data['status'] ?? $project->status,
            'owner_id' => $data['owner_id'] ?? $project->owner_id,
        ]);

        if ($project->status === ProjectStatus::Archived && $project->archived_at === null) {
            $project->archived_at = now();
        }

        if ($project->status !== ProjectStatus::Archived) {
            $project->archived_at = null;
        }

        $project->save();

        if ($project->wasChanged('owner_id')) {
            $this->addMember($project, $project->owner, ProjectRole::Manager);
        }

        return $project->refresh();
    }

    public function archive(Project $project): void
    {
        $project->forceFill([
            'status' => ProjectStatus::Archived,
            'archived_at' => now(),
        ])->save();
    }

    public function addMember(Project $project, User $user, ProjectRole $role): ProjectMember
    {
        return ProjectMember::updateOrCreate(
            ['project_id' => $project->id, 'user_id' => $user->id],
            ['role' => $role, 'joined_at' => now()],
        );
    }

    public function updateMemberRole(ProjectMember $member, ProjectRole $role): ProjectMember
    {
        if ($member->role === ProjectRole::Manager && $role !== ProjectRole::Manager) {
            $this->ensureAnotherManagerExists($member->project);
        }

        $member->update(['role' => $role]);

        return $member->refresh();
    }

    public function removeMember(ProjectMember $member): void
    {
        $project = $member->project;

        if ($project->owner_id === $member->user_id) {
            throw ValidationException::withMessages([
                'member' => 'The project owner cannot be removed. Transfer ownership first.',
            ]);
        }

        if ($member->role === ProjectRole::Manager) {
            $this->ensureAnotherManagerExists($project);
        }

        $member->delete();
    }

    private function ensureAnotherManagerExists(Project $project): void
    {
        $managers = $project->projectMembers()->where('role', ProjectRole::Manager)->count();

        if ($managers <= 1) {
            throw ValidationException::withMessages([
                'member' => 'A project must keep at least one manager.',
            ]);
        }
    }
}
