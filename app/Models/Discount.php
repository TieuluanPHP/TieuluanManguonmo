<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Discount extends Model
{
    use HasFactory;

    protected $fillable = [
        'organizer_id',
        'event_id',
        'code',
        'discount_percent',
        'discount_type',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'discount_percent' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function organizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'organizer_id');
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function usages(): HasMany
    {
        return $this->hasMany(DiscountUsage::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function isFirstTime(): bool
    {
        return $this->discount_type === 'first_time';
    }

    public function isMinTickets(): bool
    {
        return $this->discount_type === 'min_tickets';
    }

    public function isSponsor(): bool
    {
        return $this->discount_type === 'sponsor';
    }

    /**
     * Platform-wide discount created/owned by an Admin with no specific event restriction.
     */
    public function isGlobal(): bool
    {
        return $this->event_id === null && (bool) $this->organizer?->isAdmin();
    }
}
