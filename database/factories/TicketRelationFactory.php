<?php

namespace Database\Factories;

use App\Enums\RelationType;
use App\Models\Ticket;
use App\Models\TicketRelation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TicketRelation>
 */
class TicketRelationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'ticket_id' => Ticket::factory(),
            'related_ticket_id' => Ticket::factory(),
            'type' => RelationType::RelatesTo,
            'created_by' => User::factory(),
        ];
    }
}
