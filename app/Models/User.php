<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Services\Telegram\TelegramNotifier;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'google_id',
        'avatar',
        'monthly_budget_limit',
    ];

    protected $attributes = ['has_password' => true];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'telegram_chat_id',
        'telegram_link_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'has_password' => 'boolean',
            'telegram_link_expires_at' => 'datetime',
            'demo_expires_at' => 'datetime',
            'telegram_settings' => 'array',
            'telegram_sent' => 'array',
        ];
    }

    // Limit anggaran bulanan, dengan nilai bawaan jika belum diatur
    public function budgetLimit(): int
    {
        return (int) ($this->monthly_budget_limit ?? 5000000);
    }

    /** @return array{events: list<string>, hour: int, locale: string} */
    public function telegramSettings(): array
    {
        return [...TelegramNotifier::DEFAULTS, 'locale' => config('app.locale'), ...($this->telegram_settings ?? [])];
    }

    public function isDemo(): bool
    {
        return $this->demo_expires_at !== null;
    }

    public function wantsTelegram(string $event): bool
    {
        return $this->telegram_chat_id && in_array($event, $this->telegramSettings()['events'], true);
    }

    public function disconnectTelegram(): void
    {
        $this->forceFill([
            'telegram_chat_id' => null,
            'telegram_link_token' => null,
            'telegram_link_expires_at' => null,
        ])->save();
    }

    // Semua uang user hari ini. Transfer tidak dihitung karena hanya memindahkan uang.
    public function totalBalance(): float
    {
        $sum = fn (string $type) => $this->transactions()->untilToday()->where('type', $type)->sum('amount');

        return round($this->wallets()->sum('opening_balance') + $this->unassigned_balance + $sum('income') - $sum('expense'), 2);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function wallets(): HasMany
    {
        return $this->hasMany(Wallet::class);
    }

    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }
}
