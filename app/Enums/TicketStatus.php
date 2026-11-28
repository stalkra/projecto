<?php

namespace App\Enums;

enum TicketStatus: string
{
    case Todo = 'todo';
    case InProgress = 'in_progress';
    case ForTesting = 'for_testing';
    case Tested = 'tested';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Todo => 'Todo',
            self::InProgress => 'In Progress',
            self::ForTesting => 'For Testing',
            self::Tested => 'Tested',
            self::Closed => 'Closed',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Todo => 'slate',
            self::InProgress => 'sky',
            self::ForTesting => 'amber',
            self::Tested => 'violet',
            self::Closed => 'emerald',
        };
    }

    public function position(): int
    {
        return match ($this) {
            self::Todo => 0,
            self::InProgress => 1,
            self::ForTesting => 2,
            self::Tested => 3,
            self::Closed => 4,
        };
    }

    public function isClosed(): bool
    {
        return $this === self::Closed;
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $status): array => ['value' => $status->value, 'label' => $status->label()],
            self::cases(),
        );
    }
}
