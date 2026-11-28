<?php

namespace App\Models;

use App\Enums\ProjectRole;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'title', 'avatar_color', 'is_dummy', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_dummy' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function ownedProjects(): HasMany
    {
        return $this->hasMany(Project::class, 'owner_id');
    }

    public function projectMemberships(): HasMany
    {
        return $this->hasMany(ProjectMember::class);
    }

    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class, 'project_members')
            ->withPivot(['role', 'joined_at'])
            ->withTimestamps();
    }

    public function assignedTickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'assignee_id');
    }

    public function reportedTickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'reporter_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(TicketComment::class);
    }

    public function apiKeys(): HasMany
    {
        return $this->hasMany(ApiKey::class, 'created_by');
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isDummy(): bool
    {
        return (bool) $this->is_dummy;
    }

    public function roleFor(Project $project): ?ProjectRole
    {
        if ($this->isAdmin()) {
            return ProjectRole::Manager;
        }

        if ($project->owner_id === $this->id) {
            return ProjectRole::Manager;
        }

        $membership = $this->projectMemberships
            ->firstWhere('project_id', $project->id);

        return $membership?->role;
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];

        return collect($parts)
            ->filter()
            ->take(2)
            ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('');
    }

    public function avatarClasses(): string
    {
        return match ($this->avatar_color) {
            'emerald' => 'bg-emerald-500/15 text-emerald-300 ring-emerald-500/30',
            'sky' => 'bg-sky-500/15 text-sky-300 ring-sky-500/30',
            'violet' => 'bg-violet-500/15 text-violet-300 ring-violet-500/30',
            'amber' => 'bg-amber-500/15 text-amber-300 ring-amber-500/30',
            'rose' => 'bg-rose-500/15 text-rose-300 ring-rose-500/30',
            default => 'bg-slate-500/15 text-slate-300 ring-slate-500/30',
        };
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function scopeDummy(Builder $query): void
    {
        $query->where('is_dummy', true);
    }
}
