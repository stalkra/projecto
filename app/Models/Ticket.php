<?php

namespace App\Models;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Enums\TicketType;
use Database\Factories\TicketFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'project_id', 'sprint_id', 'parent_id', 'number', 'key', 'title', 'description',
    'type', 'priority', 'status', 'assignee_id', 'reporter_id', 'due_date', 'estimate',
    'acceptance_criteria', 'technical_notes', 'expected_behavior', 'actual_behavior',
    'steps_to_reproduce', 'metadata', 'closed_at', 'archived_at',
])]
#[RouteKey('key')]
class Ticket extends Model
{
    /** @use HasFactory<TicketFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => TicketType::class,
            'priority' => TicketPriority::class,
            'status' => TicketStatus::class,
            'due_date' => 'date',
            'estimate' => 'decimal:2',
            'acceptance_criteria' => 'array',
            'metadata' => 'array',
            'closed_at' => 'datetime',
            'archived_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function sprint(): BelongsTo
    {
        return $this->belongsTo(Sprint::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('number');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function labels(): BelongsToMany
    {
        return $this->belongsToMany(Label::class, 'ticket_labels')->withTimestamps();
    }

    public function comments(): HasMany
    {
        return $this->hasMany(TicketComment::class);
    }

    public function rootComments(): HasMany
    {
        return $this->hasMany(TicketComment::class)->whereNull('parent_id')->orderBy('created_at');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(TicketAttachment::class);
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(TicketActivityLog::class)->latest('created_at')->latest('id');
    }

    public function relationsOut(): HasMany
    {
        return $this->hasMany(TicketRelation::class);
    }

    public function relationsIn(): HasMany
    {
        return $this->hasMany(TicketRelation::class, 'related_ticket_id');
    }

    public function isClosed(): bool
    {
        return $this->status === TicketStatus::Closed;
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    /**
     * Completion percentage of direct sub-tickets.
     */
    public function childProgress(): int
    {
        $total = $this->children()->count();

        if ($total === 0) {
            return 0;
        }

        $closed = $this->children()->where('status', TicketStatus::Closed)->count();

        return (int) round(($closed / $total) * 100);
    }

    /**
     * All relationships from this ticket's perspective, including incoming ones.
     *
     * @return array<int, array{relation: TicketRelation, ticket: Ticket, type: string, direction: string}>
     */
    public function allRelations(): array
    {
        $outgoingRelations = $this->relationLoaded('relationsOut')
            ? $this->relationsOut
            : $this->relationsOut()->with('relatedTicket')->get();

        $outgoing = $outgoingRelations
            ->map(fn (TicketRelation $relation): array => [
                'relation' => $relation,
                'ticket' => $relation->relatedTicket,
                'type' => $relation->type->label(),
                'direction' => 'out',
            ]);

        $incomingRelations = $this->relationLoaded('relationsIn')
            ? $this->relationsIn
            : $this->relationsIn()->with('ticket')->get();

        $incoming = $incomingRelations
            ->map(fn (TicketRelation $relation): array => [
                'relation' => $relation,
                'ticket' => $relation->ticket,
                'type' => $relation->type->inverseLabel(),
                'direction' => 'in',
            ]);

        return $outgoing->concat($incoming)->filter(fn (array $row): bool => $row['ticket'] !== null)->values()->all();
    }

    /**
     * Resolve both numeric IDs and human-readable keys in routes.
     */
    public function resolveRouteBinding($value, $field = null)
    {
        return static::query()
            ->where('key', $value)
            ->orWhere('id', $value)
            ->first();
    }

    public function scopeOpen(Builder $query): void
    {
        $query->whereNull('archived_at')->where('status', '!=', TicketStatus::Closed);
    }

    public function scopeBacklog(Builder $query): void
    {
        $query->whereNull('sprint_id')->whereNull('archived_at');
    }
}
