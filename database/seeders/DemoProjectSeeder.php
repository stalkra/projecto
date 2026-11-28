<?php

namespace Database\Seeders;

use App\Enums\ProjectRole;
use App\Enums\ProjectStatus;
use App\Enums\RelationType;
use App\Enums\SprintStatus;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Enums\TicketType;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\Sprint;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\CommentService;
use App\Services\TicketService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoProjectSeeder extends Seeder
{
    public function __construct(
        private readonly TicketService $tickets,
        private readonly CommentService $comments,
        private readonly ActivityLogger $activity,
    ) {}

    public function run(): void
    {
        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@projecto.test'],
            [
                'name' => 'Avery Admin',
                'password' => Hash::make('password'),
                'role' => UserRole::Admin,
                'title' => 'Head of Engineering',
                'avatar_color' => 'indigo',
                'is_dummy' => false,
                'is_active' => true,
            ],
        );

        $dummyUsers = collect([
            ['name' => 'Mara Manager', 'email' => 'mara@projecto.test', 'role' => UserRole::ProjectManager, 'title' => 'Delivery Lead', 'avatar_color' => 'violet'],
            ['name' => 'Devon Developer', 'email' => 'devon@projecto.test', 'role' => UserRole::Developer, 'title' => 'Backend Engineer', 'avatar_color' => 'sky'],
            ['name' => 'Priya Programmer', 'email' => 'priya@projecto.test', 'role' => UserRole::Developer, 'title' => 'Frontend Engineer', 'avatar_color' => 'emerald'],
            ['name' => 'Quinn Quality', 'email' => 'quinn@projecto.test', 'role' => UserRole::Qa, 'title' => 'QA Engineer', 'avatar_color' => 'amber'],
            ['name' => 'Val Viewer', 'email' => 'val@projecto.test', 'role' => UserRole::Viewer, 'title' => 'Stakeholder', 'avatar_color' => 'rose'],
        ])->mapWithKeys(fn (array $attributes): array => [
            $attributes['email'] => User::query()->updateOrCreate(
                ['email' => $attributes['email']],
                $attributes + [
                    'password' => Hash::make(bin2hex(random_bytes(16))),
                    'is_dummy' => true,
                    'is_active' => true,
                ],
            ),
        ]);

        $mara = $dummyUsers['mara@projecto.test'];
        $devon = $dummyUsers['devon@projecto.test'];
        $priya = $dummyUsers['priya@projecto.test'];
        $quinn = $dummyUsers['quinn@projecto.test'];
        $val = $dummyUsers['val@projecto.test'];

        $platform = Project::query()->updateOrCreate(
            ['key' => 'PLAT'],
            [
                'name' => 'Platform Modernization',
                'description' => 'Migrate the legacy monolith to a modular Laravel platform with a documented external API.',
                'start_date' => now()->subWeeks(6)->toDateString(),
                'target_date' => now()->addMonths(2)->toDateString(),
                'status' => ProjectStatus::Active,
                'owner_id' => $mara->id,
                'created_by' => $admin->id,
            ],
        );

        $portal = Project::query()->updateOrCreate(
            ['key' => 'CUST'],
            [
                'name' => 'Customer Portal',
                'description' => 'Self-service portal where customers manage subscriptions, invoices and support requests.',
                'start_date' => now()->subWeeks(3)->toDateString(),
                'target_date' => now()->addMonths(4)->toDateString(),
                'status' => ProjectStatus::Active,
                'owner_id' => $admin->id,
                'created_by' => $admin->id,
            ],
        );

        $mobile = Project::query()->updateOrCreate(
            ['key' => 'MOB'],
            [
                'name' => 'Mobile Companion App',
                'description' => 'Read-mostly mobile companion for the customer portal, planned for the next quarter.',
                'start_date' => now()->addWeeks(2)->toDateString(),
                'target_date' => now()->addMonths(6)->toDateString(),
                'status' => ProjectStatus::Active,
                'owner_id' => $priya->id,
                'created_by' => $admin->id,
            ],
        );

        $this->addMembers($platform, [$mara, $devon, $priya, $quinn, $val], [
            $mara->id => ProjectRole::Manager,
            $devon->id => ProjectRole::Developer,
            $priya->id => ProjectRole::Developer,
            $quinn->id => ProjectRole::Qa,
            $val->id => ProjectRole::Viewer,
        ]);

        $this->addMembers($portal, [$admin, $mara, $devon, $priya, $quinn], [
            $admin->id => ProjectRole::Manager,
            $mara->id => ProjectRole::Manager,
            $devon->id => ProjectRole::Developer,
            $priya->id => ProjectRole::Developer,
            $quinn->id => ProjectRole::Qa,
        ]);

        $this->addMembers($mobile, [$priya, $devon, $quinn], [
            $priya->id => ProjectRole::Manager,
            $devon->id => ProjectRole::Developer,
            $quinn->id => ProjectRole::Qa,
        ]);

        $platformSprint = Sprint::query()->updateOrCreate(
            ['project_id' => $platform->id, 'name' => 'Sprint 4 · API foundations'],
            [
                'description' => 'Ship the authenticated API surface and the first agent integration.',
                'start_date' => now()->subWeek()->toDateString(),
                'end_date' => now()->addWeek()->toDateString(),
                'status' => SprintStatus::Active,
                'position' => 1,
            ],
        );

        $portalSprint = Sprint::query()->updateOrCreate(
            ['project_id' => $portal->id, 'name' => 'Sprint 2 · Billing polish'],
            [
                'description' => 'Stabilize invoice history and subscription changes.',
                'start_date' => now()->toDateString(),
                'end_date' => now()->addWeeks(2)->toDateString(),
                'status' => SprintStatus::Active,
                'position' => 1,
            ],
        );

        if ($platform->tickets()->exists()) {
            $this->command?->info('Demo data already present; skipping ticket seeding.');

            return;
        }

        $epic = $this->tickets->create($mara, $platform, [
            'title' => 'Expose a scoped external agent API',
            'description' => "External agents must be able to read and update project work **without** sharing human sessions.\n\n- Bearer authentication\n- Scopes per capability\n- Project isolation",
            'type' => TicketType::Feature->value,
            'priority' => TicketPriority::High->value,
            'status' => TicketStatus::InProgress->value,
            'assignee_id' => $devon->id,
            'sprint_id' => $platformSprint->id,
            'due_date' => now()->addWeek()->toDateString(),
            'estimate' => 8,
            'acceptance_criteria' => [
                'Requests without a valid Bearer key return 401 JSON.',
                'A key scoped to one project cannot read another project.',
                'Every write is recorded in the activity timeline.',
            ],
            'labels' => ['api', 'security'],
        ]);

        $keysTicket = $this->tickets->create($mara, $platform, [
            'title' => 'Master API key lifecycle',
            'description' => 'Generate high-entropy keys, store only hashes, display plaintext once, and support rotate/revoke.',
            'type' => TicketType::Feature->value,
            'priority' => TicketPriority::Critical->value,
            'status' => TicketStatus::ForTesting->value,
            'assignee_id' => $devon->id,
            'sprint_id' => $platformSprint->id,
            'parent_id' => $epic->id,
            'estimate' => 3,
            'acceptance_criteria' => [
                'Plaintext is shown exactly once after creation.',
                'Rotating invalidates the previous secret immediately.',
            ],
            'labels' => ['api', 'security'],
        ]);

        $rateLimitTicket = $this->tickets->create($mara, $platform, [
            'title' => 'Rate limit and audit API requests',
            'description' => 'Throttle per key and record method, path, status and actor without storing headers or bodies.',
            'type' => TicketType::Task->value,
            'priority' => TicketPriority::Medium->value,
            'status' => TicketStatus::Todo->value,
            'assignee_id' => $priya->id,
            'sprint_id' => $platformSprint->id,
            'parent_id' => $epic->id,
            'estimate' => 2,
            'labels' => ['api', 'observability'],
        ]);

        $bug = $this->tickets->create($quinn, $platform, [
            'title' => 'Kanban card stays in old column after a failed status update',
            'description' => 'When the status request fails, the card visually moves but the server keeps the old status.',
            'type' => TicketType::Bug->value,
            'priority' => TicketPriority::High->value,
            'status' => TicketStatus::Todo->value,
            'assignee_id' => $priya->id,
            'sprint_id' => $platformSprint->id,
            'expected_behavior' => 'A failed update rolls the card back to its original column.',
            'actual_behavior' => 'The card remains in the new column until a page refresh.',
            'steps_to_reproduce' => "1. Open the board\n2. Stop the network\n3. Drag a card to another column",
            'due_date' => now()->addDays(3)->toDateString(),
            'labels' => ['board', 'frontend'],
        ]);

        $docsTicket = $this->tickets->create($mara, $platform, [
            'title' => 'Document the API v1 contract',
            'description' => 'Publish request/response examples, error envelope and scope matrix.',
            'type' => TicketType::Task->value,
            'priority' => TicketPriority::Low->value,
            'status' => TicketStatus::Todo->value,
            'assignee_id' => $mara->id,
            'labels' => ['docs'],
        ]);

        $backlogTicket = $this->tickets->create($devon, $platform, [
            'title' => 'Evaluate background processing for activity digests',
            'description' => 'Compare queue options and decide whether digests belong in this module.',
            'type' => TicketType::Task->value,
            'priority' => TicketPriority::Low->value,
            'status' => TicketStatus::Todo->value,
            'labels' => ['research'],
        ]);

        $this->tickets->addRelation($devon, $keysTicket, $rateLimitTicket, RelationType::Blocks);
        $this->tickets->addRelation($priya, $bug, $docsTicket, RelationType::RelatesTo);

        $this->comments->create($devon, $epic, "Implementation is split into key lifecycle and request auditing.\n\n> Rotation must invalidate the old secret in the same transaction.");
        $reply = $this->comments->create($mara, $epic, 'Agreed. Please add a test that proves the old secret returns 401 after rotation.', $epic->comments()->latest('id')->first());
        $this->comments->create($quinn, $epic, 'I will cover the cross-project isolation cases from the QA side.', $reply);

        $this->comments->create($quinn, $bug, 'Reproduced on Chrome. The optimistic move should be reverted in the catch block.');
        $this->comments->create($priya, $bug, 'Fix is in progress; I am also adding a small toast so the failure is visible.');

        $this->comments->create($mara, $keysTicket, 'Remember that the plaintext key is flashed once through the session and never persisted.');
        $this->comments->create($devon, $rateLimitTicket, 'Rate limiting is registered in `AppServiceProvider` using the `api-key` limiter.');

        $this->activity->log($epic, $mara, 'commented', meta: ['note' => 'Seeded demo discussion']);

        $billingBug = $this->tickets->create($quinn, $portal, [
            'title' => 'Invoice PDF download returns 500 for archived subscriptions',
            'description' => 'Archived subscriptions have no active price record, so the PDF renderer throws.',
            'type' => TicketType::Bug->value,
            'priority' => TicketPriority::Critical->value,
            'status' => TicketStatus::InProgress->value,
            'assignee_id' => $devon->id,
            'sprint_id' => $portalSprint->id,
            'expected_behavior' => 'Archived invoices still download using their stored snapshot.',
            'actual_behavior' => 'HTTP 500 with a missing price exception.',
            'steps_to_reproduce' => "1. Archive a subscription\n2. Open invoice history\n3. Download the PDF",
            'due_date' => now()->addDays(2)->toDateString(),
            'labels' => ['billing', 'bug'],
        ]);

        $this->tickets->create($mara, $portal, [
            'title' => 'Allow customers to update their billing email',
            'description' => 'Add a validated billing contact form with an audit trail.',
            'type' => TicketType::Feature->value,
            'priority' => TicketPriority::Medium->value,
            'status' => TicketStatus::Todo->value,
            'assignee_id' => $priya->id,
            'sprint_id' => $portalSprint->id,
            'estimate' => 5,
            'acceptance_criteria' => [
                'Billing email must be a valid address.',
                'Changes are recorded in the activity timeline.',
            ],
            'labels' => ['billing'],
        ]);

        $this->tickets->create($admin, $portal, [
            'title' => 'Audit portal accessibility on the invoice table',
            'description' => 'Check keyboard navigation, focus states and screen-reader labels.',
            'type' => TicketType::Task->value,
            'priority' => TicketPriority::Medium->value,
            'status' => TicketStatus::ForTesting->value,
            'assignee_id' => $quinn->id,
            'labels' => ['accessibility'],
        ]);

        $this->comments->create($devon, $billingBug, 'Root cause confirmed: the renderer resolves the current price instead of the invoice snapshot.');
        $this->comments->create($quinn, $billingBug, 'I added the archived-subscription fixture to the regression suite.');

        $this->tickets->create($priya, $mobile, [
            'title' => 'Define mobile information architecture',
            'description' => 'Decide which portal sections are read-only on mobile for the first release.',
            'type' => TicketType::Task->value,
            'priority' => TicketPriority::Medium->value,
            'status' => TicketStatus::Todo->value,
            'assignee_id' => $priya->id,
            'labels' => ['design', 'mobile'],
        ]);

        $this->command?->info('Seeded demo projects, dummy users, sprints, tickets and discussions.');
    }

    /**
     * @param  array<int, User>  $users
     * @param  array<int, ProjectRole>  $roles
     */
    private function addMembers(Project $project, array $users, array $roles): void
    {
        foreach ($users as $user) {
            $project->projectMembers()->updateOrCreate(
                ['user_id' => $user->id],
                ['role' => $roles[$user->id] ?? ProjectRole::Developer, 'joined_at' => now()],
            );
        }
    }
}
