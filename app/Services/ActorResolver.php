<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Collection;

class ActorResolver
{
    public const SESSION_KEY = 'projecto.acting_user_id';

    public function __construct(
        private readonly AuthFactory $auth,
        private readonly Session $session,
    ) {}

    /**
     * Resolve the acting user. Real authentication always wins; dummy users are
     * only used when nobody is authenticated and dummy simulation is enabled.
     */
    public function current(): ?User
    {
        $authenticated = $this->auth->guard()->user();

        if ($authenticated instanceof User) {
            return $authenticated;
        }

        if (! $this->dummyUsersEnabled()) {
            return null;
        }

        $id = $this->session->get(self::SESSION_KEY);

        if ($id === null) {
            return null;
        }

        return User::query()
            ->whereKey($id)
            ->where('is_dummy', true)
            ->where('is_active', true)
            ->first();
    }

    public function id(): ?int
    {
        return $this->current()?->id;
    }

    public function isUsingDummy(): bool
    {
        return ! $this->auth->guard()->check() && $this->current() !== null;
    }

    public function dummyUsersEnabled(): bool
    {
        return (bool) config('projecto.dummy_users_enabled');
    }

    /**
     * @return Collection<int, User>
     */
    public function dummyUsers(): Collection
    {
        return User::query()
            ->where('is_dummy', true)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    public function switchTo(User $user): void
    {
        abort_unless($user->is_dummy && $user->is_active, 422, 'Only active dummy users can be impersonated.');
        abort_unless($this->dummyUsersEnabled(), 403, 'Dummy users are disabled in this environment.');

        $this->session->put(self::SESSION_KEY, $user->id);
        $this->session->regenerate();
    }

    public function clear(): void
    {
        $this->session->forget(self::SESSION_KEY);
    }
}
