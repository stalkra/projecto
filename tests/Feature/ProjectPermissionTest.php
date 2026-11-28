<?php

namespace Tests\Feature;

use App\Enums\ProjectRole;
use App\Enums\TicketStatus;
use App\Models\Project;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectPermissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_viewer_can_read_but_not_create_or_edit_tickets(): void
    {
        [$project, $manager] = $this->projectWithManager();
        $viewer = User::factory()->viewer()->create();
        $this->addMember($project, $viewer, ProjectRole::Viewer);

        $ticket = Ticket::factory()->create([
            'project_id' => $project->id,
            'reporter_id' => $manager->id,
            'number' => 1,
            'key' => $project->key.'-001',
        ]);

        $this->actingAs($viewer)->get(route('projects.show', $project))->assertOk();
        $this->actingAs($viewer)->get(route('tickets.show', $ticket))->assertOk();

        $this->actingAs($viewer)
            ->post(route('projects.tickets.store', $project), [
                'title' => 'Viewer cannot create this',
                'type' => 'task',
                'priority' => 'medium',
                'status' => 'todo',
            ])
            ->assertForbidden();

        $this->actingAs($viewer)
            ->patch(route('tickets.update', $ticket), ['title' => 'Changed'])
            ->assertForbidden();

        $this->actingAs($viewer)
            ->patch(route('tickets.status', $ticket), ['status' => TicketStatus::Closed->value])
            ->assertForbidden();
    }

    public function test_a_developer_can_create_and_update_tickets(): void
    {
        [$project] = $this->projectWithManager();
        $developer = User::factory()->create();
        $this->addMember($project, $developer, ProjectRole::Developer);

        $this->actingAs($developer)
            ->post(route('projects.tickets.store', $project), [
                'title' => 'Add a documented endpoint',
                'type' => 'feature',
                'priority' => 'high',
                'status' => 'todo',
            ])
            ->assertRedirect();

        $ticket = $project->tickets()->firstOrFail();
        $this->assertSame($project->key.'-001', $ticket->key);
        $this->assertSame($developer->id, $ticket->reporter_id);

        $this->actingAs($developer)
            ->patch(route('tickets.update', $ticket), ['title' => 'Renamed endpoint'])
            ->assertRedirect(route('tickets.show', $ticket));

        $this->assertSame('Renamed endpoint', $ticket->refresh()->title);
    }

    public function test_only_project_managers_can_manage_members(): void
    {
        [$project] = $this->projectWithManager();
        $developer = User::factory()->create();
        $this->addMember($project, $developer, ProjectRole::Developer);
        $newcomer = User::factory()->create();

        $this->actingAs($developer)
            ->post(route('projects.members.store', $project), [
                'user_id' => $newcomer->id,
                'role' => ProjectRole::Developer->value,
            ])
            ->assertForbidden();

        $this->assertFalse($project->members()->whereKey($newcomer->id)->exists());
    }

    public function test_a_project_owner_keeps_manager_access_even_without_a_membership_row(): void
    {
        $owner = User::factory()->create();
        $project = Project::factory()->create(['owner_id' => $owner->id]);
        $project->projectMembers()->where('user_id', $owner->id)->delete();

        $this->assertSame(ProjectRole::Manager, $owner->roleFor($project));
        $this->actingAs($owner)->get(route('projects.members.index', $project))->assertOk();
    }

    public function test_a_global_admin_can_manage_every_project(): void
    {
        $admin = User::factory()->admin()->create();
        $project = Project::factory()->create();

        $this->actingAs($admin)->get(route('projects.show', $project))->assertOk();
        $this->actingAs($admin)->get(route('projects.members.index', $project))->assertOk();
    }

    /**
     * @return array{0: Project, 1: User}
     */
    private function projectWithManager(): array
    {
        $manager = User::factory()->projectManager()->create();
        $project = Project::factory()->create(['owner_id' => $manager->id]);

        return [$project, $manager];
    }

    private function addMember(Project $project, User $user, ProjectRole $role): void
    {
        $project->projectMembers()->create([
            'user_id' => $user->id,
            'role' => $role,
            'joined_at' => now(),
        ]);
    }
}
