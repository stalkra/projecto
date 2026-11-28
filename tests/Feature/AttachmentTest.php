<?php

namespace Tests\Feature;

use App\Enums\ProjectRole;
use App\Models\Project;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AttachmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_a_project_member_can_upload_and_download_an_attachment(): void
    {
        [$project, $developer] = $this->scenario();
        $ticket = $this->ticket($project, $developer);

        $this->actingAs($developer)
            ->post(route('tickets.attachments.store', $ticket), [
                'file' => UploadedFile::fake()->create('spec.pdf', 120, 'application/pdf'),
            ])
            ->assertRedirect();

        $attachment = $ticket->attachments()->firstOrFail();

        Storage::disk('local')->assertExists($attachment->path);
        $this->assertSame('spec.pdf', $attachment->original_name);

        $this->actingAs($developer)
            ->get(route('attachments.download', $attachment))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->assertDatabaseHas('ticket_activity_logs', [
            'ticket_id' => $ticket->id,
            'action' => 'attachment_uploaded',
        ]);
    }

    public function test_a_viewer_cannot_upload_an_attachment(): void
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
            ->post(route('tickets.attachments.store', $ticket), [
                'file' => UploadedFile::fake()->create('notes.txt', 5, 'text/plain'),
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('ticket_attachments', 0);
    }

    public function test_outsiders_cannot_download_an_attachment(): void
    {
        [$project, $developer] = $this->scenario();
        $ticket = $this->ticket($project, $developer);

        $this->actingAs($developer)->post(route('tickets.attachments.store', $ticket), [
            'file' => UploadedFile::fake()->create('notes.txt', 5, 'text/plain'),
        ]);

        $attachment = $ticket->attachments()->firstOrFail();
        $outsider = User::factory()->create();

        $this->actingAs($outsider)
            ->get(route('attachments.download', $attachment))
            ->assertForbidden();
    }

    public function test_disallowed_file_types_are_rejected(): void
    {
        [$project, $developer] = $this->scenario();
        $ticket = $this->ticket($project, $developer);

        $this->actingAs($developer)
            ->post(route('tickets.attachments.store', $ticket), [
                'file' => UploadedFile::fake()->create('payload.exe', 10, 'application/octet-stream'),
            ])
            ->assertSessionHasErrors('file');

        $this->assertDatabaseCount('ticket_attachments', 0);
    }

    public function test_deleting_an_attachment_removes_the_stored_file(): void
    {
        [$project, $developer] = $this->scenario();
        $ticket = $this->ticket($project, $developer);

        $this->actingAs($developer)->post(route('tickets.attachments.store', $ticket), [
            'file' => UploadedFile::fake()->create('notes.txt', 5, 'text/plain'),
        ]);

        $attachment = $ticket->attachments()->firstOrFail();
        $path = $attachment->path;

        $this->actingAs($developer)
            ->delete(route('attachments.destroy', $attachment))
            ->assertRedirect();

        Storage::disk('local')->assertMissing($path);
        $this->assertDatabaseCount('ticket_attachments', 0);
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

    private function ticket(Project $project, User $reporter): Ticket
    {
        return Ticket::factory()->create([
            'project_id' => $project->id,
            'reporter_id' => $reporter->id,
            'number' => 1,
            'key' => $project->key.'-001',
        ]);
    }
}
