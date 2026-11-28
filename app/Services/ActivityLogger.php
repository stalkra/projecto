<?php

namespace App\Services;

use App\Models\Ticket;
use App\Models\TicketActivityLog;
use App\Models\User;

class ActivityLogger
{
    /**
     * @param  array<string, mixed>  $meta
     */
    public function log(
        Ticket $ticket,
        ?User $actor,
        string $action,
        ?string $field = null,
        ?string $oldValue = null,
        ?string $newValue = null,
        array $meta = [],
    ): TicketActivityLog {
        return TicketActivityLog::create([
            'ticket_id' => $ticket->id,
            'actor_id' => $actor?->id,
            'action' => $action,
            'field' => $field,
            'old_value' => $this->normalize($oldValue),
            'new_value' => $this->normalize($newValue),
            'meta' => $meta === [] ? null : $meta,
            'created_at' => now(),
        ]);
    }

    private function normalize(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return mb_substr($value, 0, 5000);
    }
}
