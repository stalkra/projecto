<?php

namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Models\Project;
use App\Models\Ticket;
use App\Models\TicketActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        /** @var User $actor */
        $actor = $request->user();

        $projects = Project::query()
            ->visibleTo($actor)
            ->active()
            ->with('owner')
            ->withCount(['tickets', 'members'])
            ->latest()
            ->limit(6)
            ->get();

        $projectIds = Project::query()->visibleTo($actor)->pluck('id');

        $assignedTickets = Ticket::query()
            ->whereIn('project_id', $projectIds)
            ->where('assignee_id', $actor->id)
            ->whereNull('archived_at')
            ->where('status', '!=', TicketStatus::Closed)
            ->with(['project', 'sprint'])
            ->orderByDesc('priority')
            ->limit(8)
            ->get();

        $recentActivity = TicketActivityLog::query()
            ->whereHas('ticket', fn ($query) => $query->whereIn('project_id', $projectIds))
            ->with(['actor', 'ticket.project'])
            ->latest('created_at')
            ->limit(12)
            ->get();

        $stats = [
            'projects' => $projectIds->count(),
            'open_tickets' => Ticket::query()->whereIn('project_id', $projectIds)->open()->count(),
            'assigned' => $assignedTickets->count(),
            'overdue' => Ticket::query()
                ->whereIn('project_id', $projectIds)
                ->open()
                ->whereNotNull('due_date')
                ->whereDate('due_date', '<', now())
                ->count(),
        ];

        return view('dashboard', compact('projects', 'assignedTickets', 'recentActivity', 'stats'));
    }
}
