<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TicketResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'key' => $this->key,
            'number' => $this->number,
            'project_id' => $this->project_id,
            'project' => new ProjectResource($this->whenLoaded('project')),
            'sprint' => new SprintResource($this->whenLoaded('sprint')),
            'parent' => new TicketSummaryResource($this->whenLoaded('parent')),
            'children' => TicketSummaryResource::collection($this->whenLoaded('children')),
            'child_progress' => $this->childProgress(),
            'title' => $this->title,
            'description' => $this->description,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'priority' => $this->priority->value,
            'priority_label' => $this->priority->label(),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'assignee' => new UserResource($this->whenLoaded('assignee')),
            'reporter' => new UserResource($this->whenLoaded('reporter')),
            'due_date' => $this->due_date?->toDateString(),
            'estimate' => $this->estimate,
            'acceptance_criteria' => $this->acceptance_criteria ?? [],
            'technical_notes' => $this->technical_notes,
            'expected_behavior' => $this->expected_behavior,
            'actual_behavior' => $this->actual_behavior,
            'steps_to_reproduce' => $this->steps_to_reproduce,
            'labels' => $this->whenLoaded('labels', fn () => $this->labels->map(fn ($label): array => [
                'id' => $label->id,
                'name' => $label->name,
                'color' => $label->color,
            ])->values()),
            'metadata' => $this->metadata ?? [],
            'relations' => $this->when(
                $this->relationLoaded('relationsOut') || $this->relationLoaded('relationsIn'),
                fn (): array => collect($this->allRelations())->map(fn (array $row): array => [
                    'id' => $row['relation']->id,
                    'type' => $row['relation']->type->value,
                    'label' => $row['type'],
                    'direction' => $row['direction'],
                    'ticket' => (new TicketSummaryResource($row['ticket']))->resolve($request),
                ])->values()->all(),
            ),
            'comments_count' => $this->whenCounted('comments'),
            'attachments_count' => $this->whenCounted('attachments'),
            'closed_at' => $this->closed_at?->toIso8601String(),
            'archived_at' => $this->archived_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
