<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $attributes = [
        'is_active' => true,
    ];

    protected $fillable = [
        'name',
        'display_name',
        'avatar',
        'email',
        'password',
        'recovery_pin',
        'recoverable_password_encrypted',
        'recovery_failed_attempts',
        'recovery_locked_until',
        'role',
        'balance',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'recovery_pin',
        'recoverable_password_encrypted',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'balance' => 'decimal:2',
            'is_active' => 'boolean',
            'recovery_failed_attempts' => 'integer',
            'recovery_locked_until' => 'datetime',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isOrganizer(): bool
    {
        return $this->role === 'organizer';
    }

    public function isCustomer(): bool
    {
        return $this->role === 'customer';
    }

    public function organizerProfile(): HasOne
    {
        return $this->hasOne(OrganizerProfile::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class, 'organizer_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function walletTransactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class)->latest();
    }

    public function withdrawals(): HasMany
    {
        return $this->hasMany(Withdrawal::class)->latest();
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class)->latest();
    }

    /**
     * Public display label used everywhere outside login and read-only profile username.
     */
    public function getShownNameAttribute(): string
    {
        return filled($this->display_name) ? (string) $this->display_name : (string) $this->name;
    }

    /**
     * Resolved avatar image URL (uploaded public file or external URL), or null for default initial badge.
     */
    public function getAvatarUrlAttribute(): ?string
    {
        if (empty($this->avatar)) {
            return null;
        }

        if (str_starts_with($this->avatar, 'http://') || str_starts_with($this->avatar, 'https://')) {
            return $this->avatar;
        }

        return asset('storage/'.$this->avatar);
    }

    /**
     * Delete any locally stored public avatar file without touching external URLs.
     */
    public function deleteLocalAvatarFile(): void
    {
        if ($this->avatar && ! str_starts_with($this->avatar, 'http')) {
            Storage::disk('public')->delete($this->avatar);
        }
    }

    public function hasRecoveryPin(): bool
    {
        return ! empty($this->recovery_pin);
    }

    public function isRecoveryLocked(): bool
    {
        return $this->recovery_locked_until !== null && $this->recovery_locked_until->isFuture();
    }

    public function recoveryLockRemainingMinutes(): int
    {
        if (! $this->isRecoveryLocked()) {
            return 0;
        }

        $secondsRemaining = max(1, $this->recovery_locked_until->timestamp - now()->timestamp);

        return (int) ceil($secondsRemaining / 60);
    }

    public function getRecoverablePlainPassword(): ?string
    {
        if (empty($this->recoverable_password_encrypted)) {
            return null;
        }

        try {
            return Crypt::decryptString($this->recoverable_password_encrypted);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Keep an encrypted copy of the user's current password for PIN recovery lookup.
     */
    public function syncRecoverablePassword(string $plainPassword): void
    {
        $this->recoverable_password_encrypted = Crypt::encryptString($plainPassword);
    }
}
