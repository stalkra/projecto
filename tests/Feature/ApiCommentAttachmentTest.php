<?php

namespace Tests\Feature;

use App\Enums\ApiScope;
use App\Enums\ProjectRole;
use App\Models\Project;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\User;
use App\Services\ApiKeyService;
use App\Services\AttachmentService;
use App\Services\CommentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApiCommentAttachmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_a_key_can_upload_list_and_download_an_attachment(): void
    {
        [$project, $owner, $token] = $this->scenario([
            ApiScope::TicketsRead,
            ApiScope::TicketsWrite,
        ]);

        $ticket = $this->ticket($project, $owner);

        $upload = $this->withToken($token)->post("/api/v1/tickets/{$ticket->key}/attachments", [
            'file' => UploadedFile::fake()->create('spec.pdf', 12, 'application/pdf'),
        ]);

        $upload->assertCreated()
            ->assertJsonPath('data.original_name', 'spec.pdf')
            ->assertJsonPath('data.ticket_id', $ticket->id);

        $attachmentId = $upload->json('data.id');

        $this->withToken($token)
            ->getJson("/api/v1/tickets/{$ticket->key}/attachments")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $attachmentId);

        $this->withToken($token)
            ->getJson("/api/v1/tickets/{$ticket->key}/attachments/{$attachmentId}")
            ->assertOk()
            ->assertJsonPath('data.id', $attachmentId);

        $this->withToken($token)
            ->get("/api/v1/tickets/{$ticket->key}/attachments/{$attachmentId}/download")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->assertDatabaseHas('ticket_activity_logs', [
            'ticket_id' => $ticket->id,
            'action' => 'attachment_uploaded',
        ]);
    }

    public function test_attachment_routes_are_project_isolated(): void
    {
        [, $owner, $token] = $this->scenario([
            ApiScope::TicketsRead,
            ApiScope::TicketsWrite,
        ], scopeToProject: true);

        $otherProject = Project::factory()->create();
        $otherTicket = $this->ticket($otherProject, $owner);

        $attachment = app(AttachmentService::class)->store(
            $otherTicket,
            $owner,
            UploadedFile::fake()->create('private.txt', 1, 'text/plain'),
        );

        $this->withToken($token)
            ->getJson("/api/v1/tickets/{$otherTicket->key}/attachments")
            ->assertNotFound();

        $this->withToken($token)
            ->getJson("/api/v1/tickets/{$otherTicket->key}/attachments/{$attachment->id}")
            ->assertNotFound();

        $this->withToken($token)
            ->get("/api/v1/tickets/{$otherTicket->key}/attachments/{$attachment->id}/download")
            ->assertNotFound();
    }

    public function test_uploading_an_attachment_requires_the_write_scope(): void
    {
        [$project, $owner, $token] = $this->scenario([ApiScope::TicketsRead]);
        $ticket = $this->ticket($project, $owner);

        $this->withToken($token)->post("/api/v1/tickets/{$ticket->key}/attachments", [
            'file' => UploadedFile::fake()->create('notes.txt', 1, 'text/plain'),
        ])->assertForbidden();

        $this->assertDatabaseCount('ticket_attachments', 0);
    }

    public function test_a_key_can_edit_and_delete_its_own_comment(): void
    {
        [$project, $owner, $token] = $this->scenario([
            ApiScope::CommentsRead,
            ApiScope::CommentsWrite,
        ]);

        $ticket = $this->ticket($project, $owner);
        $comment = app(CommentService::class)->create($owner, $ticket, 'Original body');

        $this->withToken($token)
            ->patchJson("/api/v1/comments/{$comment->id}", ['body' => 'Edited body'])
            ->assertOk()
            ->assertJsonPath('data.body', 'Edited body');

        $this->assertNotNull($comment->refresh()->edited_at);

        $this->withToken($token)
            ->deleteJson("/api/v1/comments/{$comment->id}")
            ->assertNoContent();

        $this->assertSoftDeleted('ticket_comments', ['id' => $comment->id]);
    }

    public function test_a_developer_cannot_edit_another_developers_comment(): void
    {
        [$project, $owner] = $this->scenario([ApiScope::CommentsWrite]);

        $developer = User::factory()->create();
        $project->projectMembers()->create([
            'user_id' => $developer->id,
            'role' => ProjectRole::Developer,
            'joined_at' => now(),
        ]);

        $token = $this->keyFor($developer, [ApiScope::CommentsRead, ApiScope::CommentsWrite]);

        $ticket = $this->ticket($project, $owner);
        $comment = app(CommentService::class)->create($owner, $ticket, 'Owner comment');

        $this->withToken($token)
            ->patchJson("/api/v1/comments/{$comment->id}", ['body' => 'Hijacked'])
            ->assertForbidden();

        $this->withToken($token)
            ->deleteJson("/api/v1/comments/{$comment->id}")
            ->assertForbidden();

        $this->assertSame('Owner comment', $comment->refresh()->body);
    }

    public function test_a_project_manager_can_moderate_comments(): void
    {
        [$project, $owner, $token] = $this->scenario([
            ApiScope::CommentsRead,
            ApiScope::CommentsWrite,
        ]);

        $developer = User::factory()->create();
        $project->projectMembers()->create([
            'user_id' => $developer->id,
            'role' => ProjectRole::Developer,
            'joined_at' => now(),
        ]);

        $ticket = $this->ticket($project, $developer);
        $comment = app(CommentService::class)->create($developer, $ticket, 'Needs moderation');

        $this->withToken($token)
            ->patchJson("/api/v1/comments/{$comment->id}", ['body' => 'Moderated body'])
            ->assertOk()
            ->assertJsonPath('data.body', 'Moderated body');
    }

    public function test_comment_modification_requires_the_write_scope(): void
    {
        [$project, $owner, $token] = $this->scenario([ApiScope::CommentsRead]);
        $ticket = $this->ticket($project, $owner);
        $comment = app(CommentService::class)->create($owner, $ticket, 'Read only');

        $this->withToken($token)
            ->patchJson("/api/v1/comments/{$comment->id}", ['body' => 'Nope'])
            ->assertForbidden();

        $this->withToken($token)
            ->deleteJson("/api/v1/comments/{$comment->id}")
            ->assertForbidden();
    }

    public function test_an_attachment_can_only_be_read_through_its_ticket(): void
    {
        [$project, $owner, $token] = $this->scenario([
            ApiScope::TicketsRead,
            ApiScope::TicketsWrite,
        ]);

        $first = $this->ticket($project, $owner, 1);
        $second = $this->ticket($project, $owner, 2);

        $attachment = app(AttachmentService::class)->store(
            $first,
            $owner,
            UploadedFile::fake()->create('notes.txt', 1, 'text/plain'),
        );

        $this->withToken($token)
            ->getJson("/api/v1/tickets/{$second->key}/attachments/{$attachment->id}")
            ->assertNotFound();

        $this->assertInstanceOf(TicketAttachment::class, $attachment);
    }

    /**
     * @param  array<int, ApiScope>  $scopes
     * @return array{0: Project, 1: User, 2: string}
     */
    private function scenario(array $scopes, bool $scopeToProject = false): array
    {
        $owner = User::factory()->projectManager()->create();
        $project = Project::factory()->create(['owner_id' => $owner->id]);

        $project->projectMembers()->updateOrCreate(
            ['user_id' => $owner->id],
            ['role' => ProjectRole::Manager, 'joined_at' => now()],
        );

        $token = $this->keyFor($owner, $scopes, $scopeToProject ? $project : null);

        return [$project, $owner, $token];
    }

    /**
     * @param  array<int, ApiScope>  $scopes
     */
    private function keyFor(User $owner, array $scopes, ?Project $project = null): string
    {
        return app(ApiKeyService::class)->generate(
            $owner,
            'Test agent',
            array_map(fn (ApiScope $scope): string => $scope->value, $scopes),
            $project,
        )['plaintext'];
    }

    private function ticket(Project $project, User $reporter, int $number = 1): Ticket
    {
        return Ticket::factory()->create([
            'project_id' => $project->id,
            'reporter_id' => $reporter->id,
            'number' => $number,
            'key' => $project->key.'-'.str_pad((string) $number, 3, '0', STR_PAD_LEFT),
        ]);
    }
}
