<?php

namespace App\Services;

use App\Enums\TicketStatus;
use App\Models\Project;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;

class TicketQuery
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function apply(Builder|Relation $query, array $filters): Builder|Relation
    {
        return $query
            ->when(filled($filters['search'] ?? null), function ($query) use ($filters): void {
                $search = '%'.trim((string) $filters['search']).'%';
                $query->where(function ($query) use ($search): void {
                    $query->where('title', 'like', $search)
                        ->orWhere('key', 'like', $search)
                        ->orWhere('description', 'like', $search);
                });
            })
            ->when(filled($filters['status'] ?? null), fn ($query) => $query->where('status', $filters['status']))
            ->when(filled($filters['type'] ?? null), fn ($query) => $query->where('type', $filters['type']))
            ->when(filled($filters['priority'] ?? null), fn ($query) => $query->where('priority', $filters['priority']))
            ->when(filled($filters['assignee'] ?? null), function ($query) use ($filters): void {
                $assignee = $filters['assignee'];
                $query->where(function ($query) use ($assignee): void {
                    if ($assignee === 'unassigned') {
                        $query->whereNull('assignee_id');
                    } else {
                        $query->where('assignee_id', (int) $assignee);
                    }
                });
            })
            ->when(filled($filters['sprint'] ?? null), function ($query) use ($filters): void {
                if ($filters['sprint'] === 'backlog') {
                    $query->whereNull('sprint_id');
                } else {
                    $query->where('sprint_id', (int) $filters['sprint']);
                }
            })
            ->when(filled($filters['label'] ?? null), fn ($query) => $query->whereHas(
                'labels',
                fn ($labels) => $labels->whereKey((int) $filters['label']),
            ))
            ->when(filled($filters['parent'] ?? null), fn ($query) => $query->where('parent_id', (int) $filters['parent']))
            ->when(($filters['archived'] ?? '0') === '1', fn ($query) => $query->whereNotNull('archived_at'))
            ->when(($filters['archived'] ?? '0') !== '1', fn ($query) => $query->whereNull('archived_at'));
    }

    /**
     * Group a project's tickets by workflow status for Kanban rendering.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, array<int, Ticket>>
     */
    public function board(Project $project, array $filters): array
    {
        $query = $project->tickets()
            ->with(['assignee', 'labels', 'sprint'])
            ->whereNull('archived_at');

        $this->apply($query, array_merge($filters, ['archived' => '0']));

        $tickets = $query->orderByDesc('priority')->orderBy('number')->get();

        $columns = [];

        foreach (TicketStatus::cases() as $status) {
            $columns[$status->value] = $tickets->where('status', $status)->values()->all();
        }

        return $columns;
    }
}
