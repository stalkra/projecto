<?php

namespace App\Services;

use App\Enums\RelationType;
use App\Enums\TicketStatus;
use App\Models\Label;
use App\Models\Project;
use App\Models\Sprint;
use App\Models\Ticket;
use App\Models\TicketRelation;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TicketService
{
    public function __construct(private readonly ActivityLogger $activity) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $actor, Project $project, array $data): Ticket
    {
        return DB::transaction(function () use ($actor, $project, $data): Ticket {
            $parent = $this->resolveParent($project, $data['parent_id'] ?? null);
            $sprintId = $this->resolveSprintId($project, $data['sprint_id'] ?? null);
            $assigneeId = $this->resolveAssigneeId($project, $data['assignee_id'] ?? null);

            $number = ((int) Ticket::withTrashed()
                ->where('project_id', $project->id)
                ->max('number')) + 1;

            $status = $data['status'] ?? TicketStatus::Todo;

            $ticket = Ticket::create([
                'project_id' => $project->id,
                'sprint_id' => $sprintId,
                'parent_id' => $parent?->id,
                'number' => $number,
                'key' => $project->key.'-'.str_pad((string) $number, 3, '0', STR_PAD_LEFT),
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'type' => $data['type'] ?? 'task',
                'priority' => $data['priority'] ?? 'medium',
                'status' => $status,
                'assignee_id' => $assigneeId,
                'reporter_id' => $actor->id,
                'due_date' => $data['due_date'] ?? null,
                'estimate' => $data['estimate'] ?? null,
                'acceptance_criteria' => $this->normalizeAcceptanceCriteria($data['acceptance_criteria'] ?? []),
                'technical_notes' => $data['technical_notes'] ?? null,
                'expected_behavior' => $data['expected_behavior'] ?? null,
                'actual_behavior' => $data['actual_behavior'] ?? null,
                'steps_to_reproduce' => $data['steps_to_reproduce'] ?? null,
                'metadata' => $data['metadata'] ?? null,
                'closed_at' => $status === TicketStatus::Closed ? now() : null,
            ]);

            $this->syncLabels($ticket, $data['label_ids'] ?? [], $data['labels'] ?? []);

            $this->activity->log($ticket, $actor, 'created', meta: [
                'type' => $ticket->type->value,
                'priority' => $ticket->priority->value,
            ]);

            if ($parent !== null) {
                $this->activity->log($parent, $actor, 'sub_ticket_created', meta: [
                    'ticket_id' => $ticket->id,
                    'key' => $ticket->key,
                ]);
            }

            return $ticket->refresh()->load(['assignee', 'reporter', 'labels', 'sprint', 'parent']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $actor, Ticket $ticket, array $data): Ticket
    {
        return DB::transaction(function () use ($actor, $ticket, $data): Ticket {
            $original = $ticket->getOriginal();
            $changes = [];

            if (array_key_exists('parent_id', $data)) {
                $parent = $this->resolveParent($ticket->project, $data['parent_id']);
                $this->assertNoCycle($ticket, $parent);
                $changes['parent_id'] = $parent?->id;
            }

            if (array_key_exists('sprint_id', $data)) {
                $changes['sprint_id'] = $this->resolveSprintId($ticket->project, $data['sprint_id']);
            }

            if (array_key_exists('assignee_id', $data)) {
                $changes['assignee_id'] = $this->resolveAssigneeId($ticket->project, $data['assignee_id']);
            }

            foreach ([
                'title', 'description', 'type', 'priority', 'due_date', 'estimate',
                'technical_notes', 'expected_behavior', 'actual_behavior',
                'steps_to_reproduce', 'metadata', 'archived_at',
            ] as $field) {
                if (array_key_exists($field, $data)) {
                    $changes[$field] = $data[$field];
                }
            }

            if (array_key_exists('acceptance_criteria', $data)) {
                $changes['acceptance_criteria'] = $this->normalizeAcceptanceCriteria($data['acceptance_criteria']);
            }

            if (array_key_exists('status', $data)) {
                $changes['status'] = $data['status'];
            }

            $ticket->fill($changes);

            $statusChanged = $ticket->isDirty('status');
            if ($statusChanged) {
                $ticket->closed_at = $ticket->status === TicketStatus::Closed ? now() : null;
            }

            $ticket->save();

            $this->logChanges($actor, $ticket, $original);

            if (array_key_exists('label_ids', $data) || array_key_exists('labels', $data)) {
                $old = $ticket->labels()->pluck('name')->sort()->values()->all();
                $this->syncLabels($ticket, $data['label_ids'] ?? [], $data['labels'] ?? []);
                $new = $ticket->labels()->pluck('name')->sort()->values()->all();

                if ($old !== $new) {
                    $this->activity->log($ticket, $actor, 'updated', 'labels', implode(', ', $old), implode(', ', $new));
                }
            }

            return $ticket->refresh()->load(['assignee', 'reporter', 'labels', 'sprint', 'parent', 'children']);
        });
    }

    public function changeStatus(User $actor, Ticket $ticket, TicketStatus $status): Ticket
    {
        if ($ticket->status === $status) {
            return $ticket;
        }

        return DB::transaction(function () use ($actor, $ticket, $status): Ticket {
            $old = $ticket->status;

            $ticket->forceFill([
                'status' => $status,
                'closed_at' => $status === TicketStatus::Closed ? now() : null,
            ])->save();

            $this->activity->log($ticket, $actor, 'status_changed', 'status', $old->value, $status->value);

            return $ticket->refresh();
        });
    }

    public function assign(User $actor, Ticket $ticket, ?User $assignee): Ticket
    {
        if ($assignee !== null) {
            $this->resolveAssigneeId($ticket->project, $assignee->id);
        }

        $old = $ticket->assignee;

        $ticket->forceFill(['assignee_id' => $assignee?->id])->save();

        $this->activity->log($ticket, $actor, 'assigned', 'assignee_id', $old?->name, $assignee?->name);

        return $ticket->refresh();
    }

    public function archive(User $actor, Ticket $ticket): void
    {
        $ticket->forceFill(['archived_at' => now()])->save();
        $this->activity->log($ticket, $actor, 'archived');
    }

    public function restore(User $actor, Ticket $ticket): void
    {
        $ticket->forceFill(['archived_at' => null])->save();
        $this->activity->log($ticket, $actor, 'restored');
    }

    public function delete(User $actor, Ticket $ticket): void
    {
        DB::transaction(function () use ($actor, $ticket): void {
            $this->activity->log($ticket, $actor, 'deleted');
            $ticket->delete();
        });
    }

    public function addRelation(User $actor, Ticket $ticket, Ticket $related, RelationType $type): TicketRelation
    {
        if ($ticket->is($related)) {
            throw ValidationException::withMessages([
                'related_ticket_id' => 'A ticket cannot be related to itself.',
            ]);
        }

        if ($ticket->project_id !== $related->project_id) {
            throw ValidationException::withMessages([
                'related_ticket_id' => 'Related tickets must belong to the same project.',
            ]);
        }

        $exists = TicketRelation::query()
            ->where(function ($query) use ($ticket, $related): void {
                $query->where('ticket_id', $ticket->id)->where('related_ticket_id', $related->id);
            })
            ->orWhere(function ($query) use ($ticket, $related): void {
                $query->where('ticket_id', $related->id)->where('related_ticket_id', $ticket->id);
            })
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'related_ticket_id' => 'These tickets are already related.',
            ]);
        }

        return DB::transaction(function () use ($actor, $ticket, $related, $type): TicketRelation {
            $relation = TicketRelation::create([
                'ticket_id' => $ticket->id,
                'related_ticket_id' => $related->id,
                'type' => $type,
                'created_by' => $actor->id,
            ]);

            $this->activity->log($ticket, $actor, 'relation_added', meta: [
                'related_key' => $related->key,
                'related_id' => $related->id,
                'relation' => $type->value,
            ]);

            $this->activity->log($related, $actor, 'relation_added', meta: [
                'related_key' => $ticket->key,
                'related_id' => $ticket->id,
                'relation' => $type->inverseLabel(),
            ]);

            return $relation;
        });
    }

    public function removeRelation(User $actor, TicketRelation $relation): void
    {
        DB::transaction(function () use ($actor, $relation): void {
            $ticket = $relation->ticket;
            $related = $relation->relatedTicket;

            $relation->delete();

            if ($ticket !== null) {
                $this->activity->log($ticket, $actor, 'relation_removed', meta: [
                    'related_key' => $related?->key,
                    'relation' => $relation->type->value,
                ]);
            }

            if ($related !== null) {
                $this->activity->log($related, $actor, 'relation_removed', meta: [
                    'related_key' => $ticket?->key,
                    'relation' => $relation->type->inverseLabel(),
                ]);
            }
        });
    }

    private function resolveParent(Project $project, mixed $parentId): ?Ticket
    {
        if ($parentId === null || $parentId === '') {
            return null;
        }

        return Ticket::query()
            ->where('project_id', $project->id)
            ->whereNull('archived_at')
            ->findOrFail((int) $parentId);
    }

    private function resolveSprintId(Project $project, mixed $sprintId): ?int
    {
        if ($sprintId === null || $sprintId === '') {
            return null;
        }

        $sprint = Sprint::query()
            ->where('project_id', $project->id)
            ->whereNull('archived_at')
            ->find((int) $sprintId);

        if ($sprint === null) {
            throw ValidationException::withMessages([
                'sprint_id' => 'The selected sprint does not belong to this project.',
            ]);
        }

        return $sprint->id;
    }

    private function resolveAssigneeId(Project $project, mixed $assigneeId): ?int
    {
        if ($assigneeId === null || $assigneeId === '') {
            return null;
        }

        $isMember = $project->members()->whereKey((int) $assigneeId)->exists();

        if (! $isMember) {
            throw ValidationException::withMessages([
                'assignee_id' => 'The assignee must be a member of this project.',
            ]);
        }

        return (int) $assigneeId;
    }

    /**
     * @param  array<int, string>  $labelIds
     * @param  array<int, string>  $labelNames
     */
    private function syncLabels(Ticket $ticket, array $labelIds, array $labelNames): void
    {
        $ids = collect($labelIds)->filter()->map(fn ($id): int => (int) $id);

        foreach (array_filter($labelNames) as $name) {
            $label = Label::firstOrCreate(
                ['project_id' => $ticket->project_id, 'name' => trim((string) $name)],
                ['color' => 'slate'],
            );
            $ids->push($label->id);
        }

        $validIds = Label::query()
            ->where('project_id', $ticket->project_id)
            ->whereIn('id', $ids->unique()->all())
            ->pluck('id')
            ->all();

        $ticket->labels()->sync($validIds);
    }

    /**
     * @param  array<int, mixed>  $criteria
     * @return array<int, string>
     */
    private function normalizeAcceptanceCriteria(array $criteria): array
    {
        return collect($criteria)
            ->map(fn ($criterion): string => trim((string) $criterion))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $original
     */
    private function logChanges(User $actor, Ticket $ticket, array $original): void
    {
        if ($ticket->wasChanged('status')) {
            $this->activity->log($ticket, $actor, 'status_changed', 'status', $this->stringify($original['status'] ?? null), $this->stringify($ticket->status));
        }

        if ($ticket->wasChanged('priority')) {
            $this->activity->log($ticket, $actor, 'priority_changed', 'priority', $this->stringify($original['priority'] ?? null), $this->stringify($ticket->priority));
        }

        if ($ticket->wasChanged('assignee_id')) {
            $oldName = $original['assignee_id'] ? User::find($original['assignee_id'])?->name : null;
            $this->activity->log($ticket, $actor, 'assigned', 'assignee_id', $oldName, $ticket->assignee?->name);
        }

        if ($ticket->wasChanged('sprint_id')) {
            $oldName = $original['sprint_id'] ? Sprint::find($original['sprint_id'])?->name : null;
            $this->activity->log($ticket, $actor, 'sprint_changed', 'sprint_id', $oldName, $ticket->sprint?->name);
        }

        if ($ticket->wasChanged('parent_id')) {
            $this->activity->log($ticket, $actor, 'updated', 'parent_id', (string) ($original['parent_id'] ?? ''), (string) ($ticket->parent_id ?? ''));
        }

        foreach (['title', 'description', 'type', 'due_date', 'estimate', 'technical_notes', 'expected_behavior', 'actual_behavior', 'steps_to_reproduce', 'acceptance_criteria'] as $field) {
            if ($ticket->wasChanged($field)) {
                $this->activity->log(
                    $ticket,
                    $actor,
                    'updated',
                    $field,
                    $this->stringify($original[$field] ?? null),
                    $this->stringify($ticket->getAttribute($field)),
                );
            }
        }
    }

    private function stringify(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if ($value instanceof \BackedEnum) {
            return (string) $value->value;
        }

        if (is_array($value)) {
            return implode("\n", array_map(fn ($item): string => (string) $item, $value));
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        return (string) $value;
    }

    private function assertNoCycle(Ticket $ticket, ?Ticket $parent): void
    {
        $cursor = $parent;

        while ($cursor !== null) {
            if ($cursor->is($ticket)) {
                throw ValidationException::withMessages([
                    'parent_id' => 'A ticket cannot be its own ancestor.',
                ]);
            }

            $cursor = $cursor->parent;
        }
    }

    public function dueDateStatus(Ticket $ticket): ?string
    {
        if ($ticket->due_date === null || $ticket->isClosed()) {
            return null;
        }

        /** @var Carbon $due */
        $due = $ticket->due_date;

        if ($due->isPast()) {
            return 'overdue';
        }

        if ($due->diffInDays(now()) <= 2) {
            return 'soon';
        }

        return null;
    }
}
