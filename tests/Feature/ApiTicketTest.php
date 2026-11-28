<?php

namespace Tests\Feature;

use App\Enums\ApiScope;
use App\Enums\ProjectRole;
use App\Enums\TicketStatus;
use App\Models\Project;
use App\Models\Sprint;
use App\Models\Ticket;
use App\Models\User;
use App\Services\ApiKeyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiTicketTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_key_can_list_tickets_within_its_scope(): void
    {
        [$project, $developer, $token] = $this->scenario([
            ApiScope::TicketsRead,
        ]);

        $this->ticket($project, $developer, 1);
        $this->ticket($project, $developer, 2);

        $this->withToken($token)
            ->getJson('/api/v1/tickets')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.project_id', $project->id);
    }

    public function test_a_key_can_create_a_ticket(): void
    {
        [$project, $developer, $token] = $this->scenario([
            ApiScope::TicketsRead,
            ApiScope::TicketsWrite,
        ]);

        $sprint = Sprint::factory()->create(['project_id' => $project->id]);

        $response = $this->withToken($token)->postJson('/api/v1/tickets', [
            'project_id' => $project->id,
            'title' => 'Created by an agent',
            'description' => 'From the external automation.',
            'type' => 'task',
            'priority' => 'high',
            'status' => 'todo',
            'assignee_id' => $developer->id,
            'sprint_id' => $sprint->id,
            'acceptance_criteria' => ['First', 'Second'],
            'labels' => ['agent'],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.title', 'Created by an agent')
            ->assertJsonPath('data.key', $project->key.'-001');

        $this->assertDatabaseHas('tickets', [
            'project_id' => $project->id,
            'title' => 'Created by an agent',
            'reporter_id' => $developer->id,
        ]);
    }

    public function test_a_key_cannot_create_a_ticket_in_another_project(): void
    {
        [$project, $developer, $token] = $this->scenario([
            ApiScope::TicketsWrite,
        ], scopeToProject: true);

        $other = Project::factory()->create();

        $this->withToken($token)->postJson('/api/v1/tickets', [
            'project_id' => $other->id,
            'title' => 'Cross project attempt',
        ])->assertNotFound();
    }

    public function test_a_key_can_change_status_and_the_change_is_logged(): void
    {
        [$project, $developer, $token] = $this->scenario([
            ApiScope::TicketsRead,
            ApiScope::TicketsWrite,
            ApiScope::ActivityRead,
        ]);

        $ticket = $this->ticket($project, $developer, 1);

        $this->withToken($token)
            ->patchJson('/api/v1/tickets/'.$ticket->key.'/status', [
                'status' => TicketStatus::InProgress->value,
            ])
            ->assertOk()
            ->assertJsonPath('data.status', TicketStatus::InProgress->value);

        $this->withToken($token)
            ->getJson('/api/v1/tickets/'.$ticket->key.'/activity')
            ->assertOk()
            ->assertJsonPath('data.0.action', 'status_changed');
    }

    public function test_a_key_can_create_a_sub_ticket(): void
    {
        [$project, $developer, $token] = $this->scenario([
            ApiScope::TicketsRead,
            ApiScope::TicketsWrite,
        ]);

        $parent = $this->ticket($project, $developer, 1);

        $this->withToken($token)
            ->postJson('/api/v1/tickets/'.$parent->key.'/sub-tickets', [
                'title' => 'Agent-created child',
                'type' => 'task',
                'priority' => 'medium',
            ])
            ->assertCreated()
            ->assertJsonPath('data.parent.id', $parent->id);
    }

    public function test_a_key_can_post_a_threaded_comment(): void
    {
        [$project, $developer, $token] = $this->scenario([
            ApiScope::TicketsRead,
            ApiScope::CommentsRead,
            ApiScope::CommentsWrite,
        ]);

        $ticket = $this->ticket($project, $developer, 1);

        $root = $this->withToken($token)
            ->postJson('/api/v1/tickets/'.$ticket->key.'/comments', ['body' => 'Root from agent'])
            ->assertCreated()
            ->json('data');

        $this->withToken($token)
            ->postJson('/api/v1/tickets/'.$ticket->key.'/comments', [
                'body' => 'Reply from agent',
                'parent_id' => $root['id'],
            ])
            ->assertCreated()
            ->assertJsonPath('data.parent_id', $root['id']);

        $this->withToken($token)
            ->getJson('/api/v1/tickets/'.$ticket->key.'/comments')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.replies.0.body', 'Reply from agent');
    }

    public function test_a_key_can_create_and_remove_a_relation(): void
    {
        [$project, $developer, $token] = $this->scenario([
            ApiScope::TicketsRead,
            ApiScope::TicketsWrite,
        ]);

        $first = $this->ticket($project, $developer, 1);
        $second = $this->ticket($project, $developer, 2);

        $relation = $this->withToken($token)
            ->postJson('/api/v1/tickets/'.$first->key.'/relations', [
                'related_ticket_key' => $second->key,
                'type' => 'blocks',
            ])
            ->assertCreated()
            ->json('data');

        $this->withToken($token)
            ->deleteJson('/api/v1/tickets/'.$first->key.'/relations/'.$relation['id'])
            ->assertNoContent();

        $this->assertDatabaseCount('ticket_relations', 0);
    }

    public function test_a_read_only_key_cannot_write(): void
    {
        [$project, $developer, $token] = $this->scenario([ApiScope::TicketsRead]);
        $ticket = $this->ticket($project, $developer, 1);

        $this->withToken($token)
            ->patchJson('/api/v1/tickets/'.$ticket->key, ['title' => 'Nope'])
            ->assertForbidden();
    }

    public function test_invalid_payloads_return_validation_errors(): void
    {
        [$project, , $token] = $this->scenario([ApiScope::TicketsWrite]);

        $this->withToken($token)
            ->postJson('/api/v1/tickets', ['project_id' => $project->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('title');
    }

    /**
     * @param  array<int, ApiScope>  $scopes
     * @return array{0: Project, 1: User, 2: string}
     */
    private function scenario(array $scopes, bool $scopeToProject = false): array
    {
        $developer = User::factory()->create();
        $project = Project::factory()->create(['owner_id' => $developer->id]);

        $project->projectMembers()->updateOrCreate(
            ['user_id' => $developer->id],
            ['role' => ProjectRole::Manager, 'joined_at' => now()],
        );

        $result = app(ApiKeyService::class)->generate(
            $developer,
            'Agent',
            array_map(fn (ApiScope $scope): string => $scope->value, $scopes),
            $scopeToProject ? $project : null,
        );

        return [$project, $developer, $result['plaintext']];
    }

    private function ticket(Project $project, User $reporter, int $number): Ticket
    {
        return Ticket::factory()->create([
            'project_id' => $project->id,
            'reporter_id' => $reporter->id,
            'number' => $number,
            'key' => $project->key.'-'.str_pad((string) $number, 3, '0', STR_PAD_LEFT),
        ]);
    }
}
