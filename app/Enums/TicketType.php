<?php

namespace App\Enums;

enum TicketType: string
{
    case Task = 'task';
    case Bug = 'bug';
    case Feature = 'feature';
    case Improvement = 'improvement';
    case TechnicalDebt = 'technical_debt';

    public function label(): string
    {
        return match ($this) {
            self::Task => 'Task',
            self::Bug => 'Bug',
            self::Feature => 'Feature',
            self::Improvement => 'Improvement',
            self::TechnicalDebt => 'Technical Debt',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Task => 'slate',
            self::Bug => 'rose',
            self::Feature => 'violet',
            self::Improvement => 'sky',
            self::TechnicalDebt => 'amber',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Task => '✓',
            self::Bug => '!',
            self::Feature => '★',
            self::Improvement => '↑',
            self::TechnicalDebt => '⚙',
        };
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $type): array => ['value' => $type->value, 'label' => $type->label()],
            self::cases(),
        );
    }
}
