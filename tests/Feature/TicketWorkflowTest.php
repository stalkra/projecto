<?php

namespace Tests\Feature;

use App\Enums\ProjectRole;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Project;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TicketWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_ticket_numbers_and_keys_are_sequential_per_project(): void
    {
        [$project, $developer] = $this->scenario();

        $this->actingAs($developer)->post(route('projects.tickets.store', $project), [
            'title' => 'First ticket',
            'type' => 'task',
            'priority' => 'medium',
            'status' => 'todo',
        ])->assertRedirect();

        $this->actingAs($developer)->post(route('projects.tickets.store', $project), [
            'title' => 'Second ticket',
            'type' => 'bug',
            'priority' => 'high',
            'status' => 'todo',
        ])->assertRedirect();

        $keys = $project->tickets()->orderBy('number')->pluck('key')->all();

        $this->assertSame([$project->key.'-001', $project->key.'-002'], $keys);
    }

    public function test_creating_a_ticket_records_an_activity_entry(): void
    {
        [$project, $developer] = $this->scenario();

        $ticket = app(TicketService::class)->create($developer, $project, [
            'title' => 'Track me',
            'type' => 'task',
            'priority' => 'low',
            'status' => 'todo',
        ]);

        $this->assertDatabaseHas('ticket_activity_logs', [
            'ticket_id' => $ticket->id,
            'actor_id' => $developer->id,
            'action' => 'created',
        ]);
    }

    public function test_changing_status_records_history_and_closes_the_ticket(): void
    {
        [$project, $developer] = $this->scenario();
        $ticket = $this->ticket($project, $developer);

        $this->actingAs($developer)
            ->patch(route('tickets.status', $ticket), ['status' => TicketStatus::Closed->value])
            ->assertRedirect();

        $ticket->refresh();
        $this->assertSame(TicketStatus::Closed, $ticket->status);
        $this->assertNotNull($ticket->closed_at);

        $this->assertDatabaseHas('ticket_activity_logs', [
            'ticket_id' => $ticket->id,
            'action' => 'status_changed',
            'field' => 'status',
            'old_value' => TicketStatus::Todo->value,
            'new_value' => TicketStatus::Closed->value,
        ]);
    }

    public function test_reopening_a_closed_ticket_clears_closed_at(): void
    {
        [$project, $developer] = $this->scenario();
        $ticket = $this->ticket($project, $developer, ['status' => TicketStatus::Closed, 'closed_at' => now()]);

        $this->actingAs($developer)
            ->patch(route('tickets.status', $ticket), ['status' => TicketStatus::InProgress->value])
            ->assertRedirect();

        $this->assertNull($ticket->refresh()->closed_at);
    }

    public function test_a_ticket_cannot_be_its_own_ancestor(): void
    {
        [$project, $developer] = $this->scenario();
        $parent = $this->ticket($project, $developer, ['number' => 1, 'key' => $project->key.'-001']);
        $child = $this->ticket($project, $developer, ['number' => 2, 'key' => $project->key.'-002', 'parent_id' => $parent->id]);

        $this->expectException(ValidationException::class);

        app(TicketService::class)->update($developer, $parent, ['parent_id' => $child->id]);
    }

    public function test_sub_tickets_can_be_created_from_the_ticket_page(): void
    {
        [$project, $developer] = $this->scenario();
        $parent = $this->ticket($project, $developer);

        $this->actingAs($developer)
            ->post(route('projects.tickets.store', $project), [
                'title' => 'Child work',
                'type' => 'task',
                'priority' => 'medium',
                'status' => 'todo',
                'parent_id' => $parent->id,
            ])
            ->assertRedirect();

        $child = $project->tickets()->where('parent_id', $parent->id)->firstOrFail();

        $this->assertSame($parent->id, $child->parent_id);
        $this->assertDatabaseHas('ticket_activity_logs', [
            'ticket_id' => $parent->id,
            'action' => 'sub_ticket_created',
        ]);
    }

    public function test_updating_fields_records_the_changes(): void
    {
        [$project, $developer] = $this->scenario();
        $ticket = $this->ticket($project, $developer);

        $this->actingAs($developer)
            ->patch(route('tickets.update', $ticket), [
                'title' => 'Updated title',
                'priority' => 'critical',
                'acceptance_criteria' => ['First criterion', 'Second criterion'],
            ])
            ->assertRedirect();

        $ticket->refresh();
        $this->assertSame('Updated title', $ticket->title);
        $this->assertSame(['First criterion', 'Second criterion'], $ticket->acceptance_criteria);

        $this->assertDatabaseHas('ticket_activity_logs', [
            'ticket_id' => $ticket->id,
            'action' => 'priority_changed',
            'new_value' => 'critical',
        ]);
    }

    public function test_assignees_must_belong_to_the_project(): void
    {
        [$project, $developer] = $this->scenario();
        $outsider = User::factory()->create();

        $this->actingAs($developer)
            ->post(route('projects.tickets.store', $project), [
                'title' => 'Invalid assignee',
                'assignee_id' => $outsider->id,
            ])
            ->assertSessionHasErrors('assignee_id');

        $this->assertSame(0, $project->tickets()->count());
    }

    public function test_archiving_and_restoring_a_ticket_is_recorded(): void
    {
        [$project, $developer] = $this->scenario();
        $ticket = $this->ticket($project, $developer);

        $this->actingAs($developer)->post(route('tickets.archive', $ticket))->assertRedirect();
        $this->assertNotNull($ticket->refresh()->archived_at);

        $this->actingAs($developer)->post(route('tickets.restore', $ticket))->assertRedirect();
        $this->assertNull($ticket->refresh()->archived_at);
    }

    /**
     * @return array{0: Project, 1: User}
     */
    private function scenario(): array
    {
        $manager = User::factory()->projectManager()->create();
        $project = Project::factory()->create(['owner_id' => $manager->id]);

        $developer = User::factory()->create();
        $project->projectMembers()->create([
            'user_id' => $developer->id,
            'role' => ProjectRole::Developer,
            'joined_at' => now(),
        ]);

        return [$project, $developer];
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function ticket(Project $project, User $reporter, array $attributes = []): Ticket
    {
        $number = $attributes['number'] ?? 1;

        return Ticket::factory()->create(array_merge([
            'project_id' => $project->id,
            'reporter_id' => $reporter->id,
            'number' => $number,
            'key' => $project->key.'-'.str_pad((string) $number, 3, '0', STR_PAD_LEFT),
            'priority' => TicketPriority::Medium,
        ], $attributes));
    }
}
