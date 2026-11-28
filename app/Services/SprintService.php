<?php

namespace App\Services;

use App\Enums\SprintStatus;
use App\Models\Project;
use App\Models\Sprint;

class SprintService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(Project $project, array $data): Sprint
    {
        $position = $data['position'] ?? ((int) $project->sprints()->max('position') + 1);

        return Sprint::create([
            'project_id' => $project->id,
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'start_date' => $data['start_date'] ?? null,
            'end_date' => $data['end_date'] ?? null,
            'status' => $data['status'] ?? SprintStatus::Planned,
            'position' => $position,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Sprint $sprint, array $data): Sprint
    {
        $sprint->fill($data);

        if ($sprint->status === SprintStatus::Archived && $sprint->archived_at === null) {
            $sprint->archived_at = now();
        }

        if ($sprint->status !== SprintStatus::Archived) {
            $sprint->archived_at = null;
        }

        $sprint->save();

        return $sprint->refresh();
    }

    public function archive(Sprint $sprint): void
    {
        $sprint->forceFill([
            'status' => SprintStatus::Archived,
            'archived_at' => now(),
        ])->save();
    }
}
