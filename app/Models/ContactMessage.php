<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContactMessage extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'email',
        'subject',
        'message',
        'status',
        'admin_notes',
        'admin_reply',
        'replied_at',
        'replied_by',
        'user_read_at',
    ];

    protected function casts(): array
    {
        return [
            'replied_at' => 'datetime',
            'user_read_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function replier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'replied_by');
    }

    public function isUnread(): bool
    {
        return $this->status !== 'responded';
    }

    public function isResponded(): bool
    {
        return $this->status === 'responded';
    }

    public function hasUnreadUpdateForUser(): bool
    {
        return filled($this->admin_reply) && $this->user_read_at === null;
    }

    public function scopeUnreadForUserUpdates(Builder $query): Builder
    {
        return $query->whereNotNull('admin_reply')->whereNull('user_read_at');
    }
}
