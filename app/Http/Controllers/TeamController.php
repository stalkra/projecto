<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TeamController extends Controller
{
    public function index(Request $request): View
    {
        $actor = $request->user();
        abort_unless($actor->can('viewAny', User::class), 403);

        $users = User::query()
            ->withCount('projects')
            ->orderByDesc('is_dummy')
            ->orderBy('name')
            ->get();

        return view('settings.users', [
            'users' => $users,
            'roles' => UserRole::options(),
            'currentUser' => $actor,
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->can('create', User::class), 403);

        $data = $request->validated();

        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'role' => $data['role'],
            'title' => $data['title'] ?? null,
            'avatar_color' => $data['avatar_color'] ?? 'slate',
            'is_dummy' => (bool) ($data['is_dummy'] ?? false),
            'is_active' => (bool) ($data['is_active'] ?? true),
            'password' => filled($data['password'] ?? null)
                ? Hash::make($data['password'])
                : Hash::make(Str::random(40)),
        ]);

        return back()->with('success', 'User created.');
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->can('update', $user), 403);

        $data = $request->validated();

        if ($user->is($actor) && array_key_exists('is_active', $data) && ! $data['is_active']) {
            return back()->with('error', 'You cannot deactivate your own account.');
        }

        if ($user->isAdmin() && isset($data['role']) && $data['role'] !== UserRole::Admin->value) {
            $otherAdmins = User::query()->where('role', UserRole::Admin)->where('id', '!=', $user->id)->where('is_active', true)->count();

            if ($otherAdmins === 0) {
                return back()->with('error', 'At least one active admin is required.');
            }
        }

        $user->fill(array_intersect_key($data, array_flip(['name', 'email', 'role', 'title', 'avatar_color', 'is_active'])));

        if (filled($data['password'] ?? null)) {
            $user->password = Hash::make($data['password']);
        }

        $user->save();

        return back()->with('success', 'User updated.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->can('delete', $user), 403);

        if ($user->is($actor)) {
            return back()->with('error', 'You cannot deactivate your own account.');
        }

        $user->forceFill(['is_active' => false])->save();

        return back()->with('success', 'User deactivated. Their history and assignments are preserved.');
    }
}
