<?php

namespace App\Enums;

enum RelationType: string
{
    case RelatesTo = 'relates_to';
    case Blocks = 'blocks';
    case IsBlockedBy = 'is_blocked_by';
    case DependsOn = 'depends_on';
    case Implements = 'implements';
    case Duplicates = 'duplicates';

    public function label(): string
    {
        return match ($this) {
            self::RelatesTo => 'Relates to',
            self::Blocks => 'Blocks',
            self::IsBlockedBy => 'Is blocked by',
            self::DependsOn => 'Depends on',
            self::Implements => 'Implements',
            self::Duplicates => 'Duplicates',
        };
    }

    /**
     * The label shown on the other side of a directional relation.
     */
    public function inverseLabel(): string
    {
        return match ($this) {
            self::RelatesTo => 'Relates to',
            self::Blocks => 'Is blocked by',
            self::IsBlockedBy => 'Blocks',
            self::DependsOn => 'Is depended on by',
            self::Implements => 'Is implemented by',
            self::Duplicates => 'Duplicates',
        };
    }

    public function inverse(): ?self
    {
        return match ($this) {
            self::RelatesTo => self::RelatesTo,
            self::Blocks => self::IsBlockedBy,
            self::IsBlockedBy => self::Blocks,
            self::Duplicates => self::Duplicates,
            self::DependsOn, self::Implements => null,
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
