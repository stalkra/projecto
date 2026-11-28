<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ActorResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ActingUserController extends Controller
{
    public function __construct(private readonly ActorResolver $actors) {}

    public function select(Request $request): View|RedirectResponse
    {
        if ($request->user() !== null && Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.select-user', [
            'users' => $this->actors->dummyUsers(),
            'enabled' => $this->actors->dummyUsersEnabled(),
        ]);
    }

    public function store(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->is_dummy && $user->is_active, 404);
        abort_unless($this->actors->dummyUsersEnabled(), 403, 'Dummy users are disabled.');

        if (Auth::check()) {
            abort_unless(Auth::user()->isAdmin(), 403);
        }

        $this->actors->switchTo($user);

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $this->actors->clear();

        return redirect()->route('acting.select');
    }
}
