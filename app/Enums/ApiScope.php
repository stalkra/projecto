<?php

namespace App\Enums;

enum ApiScope: string
{
    case ProjectsRead = 'projects:read';
    case SprintsRead = 'sprints:read';
    case TicketsRead = 'tickets:read';
    case TicketsWrite = 'tickets:write';
    case CommentsRead = 'comments:read';
    case CommentsWrite = 'comments:write';
    case ActivityRead = 'activity:read';

    public function label(): string
    {
        return match ($this) {
            self::ProjectsRead => 'Read projects',
            self::SprintsRead => 'Read sprints',
            self::TicketsRead => 'Read tasks and tickets',
            self::TicketsWrite => 'Create and update tasks and tickets',
            self::CommentsRead => 'Read discussions',
            self::CommentsWrite => 'Post and reply to discussions',
            self::ActivityRead => 'Read activity history',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(fn (self $scope): string => $scope->value, self::cases());
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $scope): array => ['value' => $scope->value, 'label' => $scope->label()],
            self::cases(),
        );
    }
}
