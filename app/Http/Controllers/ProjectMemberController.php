<?php

namespace App\Http\Controllers;

use App\Enums\ProjectRole;
use App\Http\Requests\StoreMemberRequest;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\User;
use App\Services\ProjectService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProjectMemberController extends Controller
{
    public function __construct(private readonly ProjectService $projects) {}

    public function index(Request $request, Project $project): View
    {
        $actor = $request->user();
        abort_unless($actor->can('manageMembers', $project), 403);

        $project->load(['members', 'owner']);

        $memberIds = $project->members->pluck('id')->push($project->owner_id)->unique();

        return view('projects.members', [
            'project' => $project,
            'members' => $project->projectMembers()->with('user')->get(),
            'availableUsers' => User::query()->active()->whereNotIn('id', $memberIds)->orderBy('name')->get(),
            'roles' => ProjectRole::options(),
        ]);
    }

    public function store(StoreMemberRequest $request, Project $project): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->can('manageMembers', $project), 403);

        $user = User::query()->whereKey($request->integer('user_id'))->where('is_active', true)->firstOrFail();

        $this->projects->addMember($project, $user, ProjectRole::from($request->string('role')->toString()));

        return back()->with('success', "{$user->name} added to the project.");
    }

    public function update(Request $request, ProjectMember $member): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->can('manageMembers', $member->project), 403);

        $validated = $request->validate([
            'role' => ['required', Rule::enum(ProjectRole::class)],
        ]);

        $this->projects->updateMemberRole($member, ProjectRole::from($validated['role']));

        return back()->with('success', 'Member role updated.');
    }

    public function destroy(Request $request, ProjectMember $member): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->can('manageMembers', $member->project), 403);

        $this->projects->removeMember($member);

        return back()->with('success', 'Member removed from the project.');
    }
}
