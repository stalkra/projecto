<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RelationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type->value,
            'label' => $this->type->label(),
            'ticket' => new TicketSummaryResource($this->whenLoaded('ticket')),
            'related_ticket' => new TicketSummaryResource($this->whenLoaded('relatedTicket')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
