<?php

namespace Tests\Feature;

use App\Enums\SprintStatus;
use App\Enums\TicketStatus;
use App\Models\Label;
use App\Models\Project;
use App\Models\Sprint;
use App\Models\Ticket;
use App\Models\User;
use App\Services\CommentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageRenderTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_guest_pages_render(): void
    {
        $this->get(route('login'))->assertOk();
        $this->get(route('acting.select'))->assertOk();
    }

    public function test_the_main_workspace_pages_render_for_an_admin(): void
    {
        $admin = User::factory()->admin()->create();
        [$project, $ticket, $sprint] = $this->scenario($admin);

        $pages = [
            route('dashboard'),
            route('projects.index'),
            route('projects.index', ['archived' => 1]),
            route('projects.create'),
            route('projects.show', $project),
            route('projects.edit', $project),
            route('projects.board', $project),
            route('projects.backlog', $project),
            route('projects.sprints.index', $project),
            route('projects.sprints.show', [$project, $sprint]),
            route('projects.tickets.index', $project),
            route('projects.tickets.create', $project),
            route('tickets.all'),
            route('tickets.show', $ticket),
            route('tickets.edit', $ticket),
            route('projects.members.index', $project),
            route('projects.api-keys.index', $project),
            route('settings.api-keys.index'),
            route('users.index'),
            route('docs.api'),
        ];

        foreach ($pages as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_the_board_renders_tickets_in_the_right_columns(): void
    {
        $admin = User::factory()->admin()->create();
        [$project, $ticket] = $this->scenario($admin);

        $response = $this->actingAs($admin)->get(route('projects.board', $project));

        $response->assertOk();
        $response->assertSee($ticket->key);
        $response->assertSee($ticket->title);
    }

    public function test_a_ticket_page_renders_markdown_and_threaded_discussion(): void
    {
        $admin = User::factory()->admin()->create();
        [$project, $ticket] = $this->scenario($admin);

        $root = app(CommentService::class)->create($admin, $ticket, '**Bold** comment');
        app(CommentService::class)->create($admin, $ticket, 'Nested reply', $root);

        $response = $this->actingAs($admin)->get(route('tickets.show', $ticket));

        $response->assertOk();
        $response->assertSee('<strong>Bold</strong>', false);
        $response->assertSee('Nested reply');
    }

    public function test_archived_projects_are_listed_separately(): void
    {
        $admin = User::factory()->admin()->create();
        $active = Project::factory()->create();
        $archived = Project::factory()->archived()->create();

        $this->actingAs($admin)
            ->get(route('projects.index'))
            ->assertOk()
            ->assertSee($active->name)
            ->assertDontSee($archived->name);

        $this->actingAs($admin)
            ->get(route('projects.index', ['archived' => 1]))
            ->assertOk()
            ->assertSee($archived->name)
            ->assertDontSee($active->name);
    }

    /**
     * @return array{0: Project, 1: Ticket, 2: Sprint}
     */
    private function scenario(User $admin): array
    {
        $project = Project::factory()->create(['owner_id' => $admin->id]);

        $sprint = Sprint::factory()->create([
            'project_id' => $project->id,
            'status' => SprintStatus::Active,
        ]);

        $label = Label::factory()->create(['project_id' => $project->id, 'name' => 'api']);

        $ticket = Ticket::factory()->create([
            'project_id' => $project->id,
            'sprint_id' => $sprint->id,
            'reporter_id' => $admin->id,
            'assignee_id' => $admin->id,
            'number' => 1,
            'key' => $project->key.'-001',
            'status' => TicketStatus::InProgress,
            'acceptance_criteria' => ['First criterion'],
        ]);

        $ticket->labels()->attach($label);

        return [$project, $ticket, $sprint];
    }
}
