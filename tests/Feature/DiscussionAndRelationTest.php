<?php

namespace Tests\Feature;

use App\Enums\ProjectRole;
use App\Enums\RelationType;
use App\Models\Project;
use App\Models\Ticket;
use App\Models\User;
use App\Services\CommentService;
use App\Services\TicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DiscussionAndRelationTest extends TestCase
{
    use RefreshDatabase;

    public function test_comments_support_threaded_replies(): void
    {
        [$project, $developer] = $this->scenario();
        $ticket = $this->ticket($project, $developer);

        $this->actingAs($developer)
            ->post(route('tickets.comments.store', $ticket), ['body' => 'Root comment'])
            ->assertRedirect();

        $root = $ticket->comments()->firstOrFail();

        $this->actingAs($developer)
            ->post(route('tickets.comments.store', $ticket), [
                'body' => 'First reply',
                'parent_id' => $root->id,
            ])
            ->assertRedirect();

        $reply = $ticket->comments()->where('parent_id', $root->id)->firstOrFail();

        $this->assertSame(1, $reply->depth());
        $this->assertDatabaseHas('ticket_activity_logs', [
            'ticket_id' => $ticket->id,
            'action' => 'comment_added',
        ]);
    }

    public function test_thread_depth_is_limited(): void
    {
        [$project, $developer] = $this->scenario();
        $ticket = $this->ticket($project, $developer);

        $parent = null;
        for ($depth = 0; $depth <= CommentService::MAX_DEPTH; $depth++) {
            $parent = app(CommentService::class)->create(
                $developer,
                $ticket,
                'Depth '.$depth,
                $parent,
            );
        }

        $this->expectException(ValidationException::class);

        app(CommentService::class)->create($developer, $ticket, 'Too deep', $parent);
    }

    public function test_only_the_author_or_a_manager_can_edit_a_comment(): void
    {
        [$project, $developer, $manager] = $this->scenario();
        $ticket = $this->ticket($project, $developer);

        $comment = app(CommentService::class)->create($developer, $ticket, 'Original');
        $otherDeveloper = User::factory()->create();
        $project->projectMembers()->create([
            'user_id' => $otherDeveloper->id,
            'role' => ProjectRole::Developer,
            'joined_at' => now(),
        ]);

        $this->actingAs($otherDeveloper)
            ->patch(route('comments.update', $comment), ['body' => 'Hijacked'])
            ->assertForbidden();

        $this->actingAs($manager)
            ->patch(route('comments.update', $comment), ['body' => 'Moderated'])
            ->assertRedirect();

        $comment->refresh();
        $this->assertSame('Moderated', $comment->body);
        $this->assertNotNull($comment->edited_at);
    }

    public function test_a_viewer_cannot_comment(): void
    {
        [$project, $developer] = $this->scenario();
        $viewer = User::factory()->viewer()->create();
        $project->projectMembers()->create([
            'user_id' => $viewer->id,
            'role' => ProjectRole::Viewer,
            'joined_at' => now(),
        ]);

        $ticket = $this->ticket($project, $developer);

        $this->actingAs($viewer)
            ->post(route('tickets.comments.store', $ticket), ['body' => 'Read only'])
            ->assertForbidden();
    }

    public function test_relations_are_directional_and_only_stored_once(): void
    {
        [$project, $developer] = $this->scenario();
        $first = $this->ticket($project, $developer, ['number' => 1, 'key' => $project->key.'-001']);
        $second = $this->ticket($project, $developer, ['number' => 2, 'key' => $project->key.'-002']);

        $this->actingAs($developer)
            ->post(route('tickets.relations.store', $first), [
                'related_ticket_id' => $second->id,
                'type' => RelationType::Blocks->value,
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('ticket_relations', 1);

        $labels = collect($first->refresh()->allRelations())->pluck('type')->all();
        $this->assertContains('Blocks', $labels);

        $inverse = collect($second->refresh()->allRelations())->pluck('type')->all();
        $this->assertContains('Is blocked by', $inverse);

        $this->actingAs($developer)
            ->post(route('tickets.relations.store', $second), [
                'related_ticket_id' => $first->id,
                'type' => RelationType::RelatesTo->value,
            ])
            ->assertSessionHasErrors('related_ticket_id');

        $this->assertDatabaseCount('ticket_relations', 1);
    }

    public function test_relations_cannot_cross_projects(): void
    {
        [$project, $developer] = $this->scenario();
        $otherProject = Project::factory()->create();

        $first = $this->ticket($project, $developer, ['number' => 1, 'key' => $project->key.'-001']);
        $foreign = Ticket::factory()->create([
            'project_id' => $otherProject->id,
            'reporter_id' => $developer->id,
            'number' => 1,
            'key' => $otherProject->key.'-001',
        ]);

        $this->expectException(ValidationException::class);

        app(TicketService::class)->addRelation($developer, $first, $foreign, RelationType::RelatesTo);
    }

    public function test_removing_a_relation_is_recorded_on_both_tickets(): void
    {
        [$project, $developer] = $this->scenario();
        $first = $this->ticket($project, $developer, ['number' => 1, 'key' => $project->key.'-001']);
        $second = $this->ticket($project, $developer, ['number' => 2, 'key' => $project->key.'-002']);

        $relation = app(TicketService::class)->addRelation($developer, $first, $second, RelationType::RelatesTo);

        $this->actingAs($developer)
            ->delete(route('tickets.relations.destroy', $relation))
            ->assertRedirect();

        $this->assertDatabaseCount('ticket_relations', 0);
        $this->assertDatabaseHas('ticket_activity_logs', [
            'ticket_id' => $first->id,
            'action' => 'relation_removed',
        ]);
        $this->assertDatabaseHas('ticket_activity_logs', [
            'ticket_id' => $second->id,
            'action' => 'relation_removed',
        ]);
    }

    /**
     * @return array{0: Project, 1: User, 2: User}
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

        return [$project, $developer, $manager];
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
        ], $attributes));
    }
}
