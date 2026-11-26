<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Reservation extends Model
{
    use HasFactory;

    public const STATUSES = [
        'pending' => 'Pending',
        'confirmed' => 'Confirmed',
        'checked_in' => 'Checked in',
        'checked_out' => 'Checked out',
        'cancelled' => 'Cancelled',
    ];

    public const SOURCES = [
        'website' => 'Website request',
        'walk_in' => 'Walk-in',
        'phone' => 'Phone',
        'email' => 'Email',
    ];

    /** Statuses that hold a room for their dates. */
    public const BLOCKING_STATUSES = ['pending', 'confirmed', 'checked_in'];

    protected $fillable = [
        'reference', 'guest_id', 'room_id', 'check_in_date', 'check_out_date',
        'number_of_guests', 'status', 'source', 'nightly_rate', 'total_amount',
        'special_requests', 'checked_in_at', 'checked_out_at', 'cancelled_at', 'created_by',
    ];

    protected $attributes = ['status' => 'pending', 'source' => 'walk_in', 'number_of_guests' => 1];

    protected function casts(): array
    {
        return [
            'check_in_date' => 'date',
            'check_out_date' => 'date',
            'checked_in_at' => 'datetime',
            'checked_out_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'nightly_rate' => 'decimal:2',
            'total_amount' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Reservation $r) {
            if (blank($r->reference)) {
                do {
                    $ref = 'VVT-'.strtoupper(Str::random(6));
                } while (static::where('reference', $ref)->exists());
                $r->reference = $ref;
            }
        });
    }

    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function nights(): int
    {
        return (int) $this->check_in_date->diffInDays($this->check_out_date);
    }

    public function amountPaid(): float
    {
        return (float) ($this->relationLoaded('payments')
            ? $this->payments->sum('amount')
            : $this->payments()->sum('amount'));
    }

    public function balance(): float
    {
        if ($this->status === 'cancelled') {
            return 0.0;   // cancelled stays carry no charge (refunds are handled outside the system)
        }

        return round((float) $this->total_amount - $this->amountPaid(), 2);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function sourceLabel(): string
    {
        return self::SOURCES[$this->source] ?? $this->source;
    }

    public function canCheckIn(): bool
    {
        return $this->status === 'confirmed' && $this->check_in_date->lte(today());
    }

    public function canCheckOut(): bool
    {
        return $this->status === 'checked_in';
    }

    public function isEditable(): bool
    {
        return in_array($this->status, ['pending', 'confirmed'], true);
    }

    /** Reservations whose stay overlaps [from, to). */
    public function scopeOverlapping(Builder $q, $from, $to): Builder
    {
        return $q->where('check_in_date', '<', $to)->where('check_out_date', '>', $from);
    }

    public function scopeBlocking(Builder $q): Builder
    {
        return $q->whereIn('status', self::BLOCKING_STATUSES);
    }
}
