<?php

namespace App\Support;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Enums\TicketType;
use App\Models\TicketActivityLog;
use Illuminate\Support\Str;

class ActivityFormatter
{
    public static function value(TicketActivityLog $log, ?string $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        return match ($log->field) {
            'status' => TicketStatus::tryFrom($value)?->label() ?? $value,
            'priority' => TicketPriority::tryFrom($value)?->label() ?? $value,
            'type' => TicketType::tryFrom($value)?->label() ?? $value,
            'acceptance_criteria' => Str::limit(str_replace("\n", ' · ', $value), 120),
            'description' => Str::limit($value, 120),
            default => Str::limit($value, 120),
        };
    }
}
