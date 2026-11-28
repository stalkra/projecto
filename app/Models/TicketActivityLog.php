<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['ticket_id', 'actor_id', 'action', 'field', 'old_value', 'new_value', 'meta', 'created_at'])]
class TicketActivityLog extends Model
{
    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'meta' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function label(): string
    {
        return match ($this->action) {
            'created' => 'created this ticket',
            'updated' => 'updated '.$this->field,
            'status_changed' => 'changed status',
            'assigned' => 'changed the assignee',
            'sprint_changed' => 'changed the sprint',
            'priority_changed' => 'changed the priority',
            'comment_added' => 'commented',
            'comment_edited' => 'edited a comment',
            'comment_deleted' => 'deleted a comment',
            'attachment_uploaded' => 'uploaded an attachment',
            'attachment_deleted' => 'deleted an attachment',
            'relation_added' => 'added a relationship',
            'relation_removed' => 'removed a relationship',
            'sub_ticket_created' => 'created a sub-ticket',
            'archived' => 'archived this ticket',
            'restored' => 'restored this ticket',
            default => $this->action,
        };
    }
}
