<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case ProjectManager = 'project_manager';
    case Developer = 'developer';
    case Qa = 'qa';
    case Viewer = 'viewer';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::ProjectManager => 'Project Manager',
            self::Developer => 'Developer',
            self::Qa => 'QA / Tester',
            self::Viewer => 'Viewer',
        };
    }

    public function isAdmin(): bool
    {
        return $this === self::Admin;
    }

    public function canManageUsers(): bool
    {
        return $this === self::Admin;
    }

    public function canCreateProjects(): bool
    {
        return in_array($this, [self::Admin, self::ProjectManager], true);
    }

    /**
     * The project role a global role maps to when the user is added to a project.
     */
    public function defaultProjectRole(): ProjectRole
    {
        return match ($this) {
            self::Admin, self::ProjectManager => ProjectRole::Manager,
            self::Developer => ProjectRole::Developer,
            self::Qa => ProjectRole::Qa,
            self::Viewer => ProjectRole::Viewer,
        };
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $role): array => ['value' => $role->value, 'label' => $role->label()],
            self::cases(),
        );
    }
}
