<?php

namespace App\Enums;

enum ProjectRole: string
{
    case Manager = 'manager';
    case Developer = 'developer';
    case Qa = 'qa';
    case Viewer = 'viewer';

    public function label(): string
    {
        return match ($this) {
            self::Manager => 'Project Manager',
            self::Developer => 'Developer',
            self::Qa => 'QA / Tester',
            self::Viewer => 'Viewer',
        };
    }

    public function canManageProject(): bool
    {
        return $this === self::Manager;
    }

    public function canManageMembers(): bool
    {
        return $this === self::Manager;
    }

    public function canManageSprints(): bool
    {
        return $this === self::Manager;
    }

    public function canManageApiKeys(): bool
    {
        return $this === self::Manager;
    }

    public function canCreateTicket(): bool
    {
        return $this !== self::Viewer;
    }

    public function canEditTicket(): bool
    {
        return $this !== self::Viewer;
    }

    public function canDeleteTicket(): bool
    {
        return $this === self::Manager;
    }

    public function canChangeStatus(): bool
    {
        return $this !== self::Viewer;
    }

    public function canComment(): bool
    {
        return $this !== self::Viewer;
    }

    public function canModerateComments(): bool
    {
        return $this === self::Manager;
    }

    public function canUploadAttachments(): bool
    {
        return $this !== self::Viewer;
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
