<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\Account\Holder;
use App\Models\Entries\Saving;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\HasAvatar;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Fortify\TwoFactorAuthenticatable;

#[Fillable(['name', 'username', 'email', 'password', 'avatar_url'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements HasAvatar
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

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
        ];
    }

    protected function username(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => filled($value) ? Str::lower($value) : null,
        );
    }

    public function getFilamentAvatarUrl(): ?string
    {
        $avatarColumn = config('filament-edit-profile.avatar_column', 'avatar_url');
        $avatarPath = $this->$avatarColumn;

        if (! $avatarPath) {
            return null;
        }

        $avatarDisk = config('filament-edit-profile.disk', 'public');
        $fallbackDisks = array_values(array_unique([$avatarDisk, 'public', 'local']));

        foreach ($fallbackDisks as $disk) {
            $storage = Storage::disk($disk);

            if (! $storage->exists($avatarPath)) {
                continue;
            }

            if (config('filament-edit-profile.visibility', 'public') === 'public' && $disk !== 'local') {
                return $storage->url($avatarPath);
            }

            try {
                return $storage->temporaryUrl($avatarPath, now()->addMinutes(30));
            } catch (\Throwable $exception) {
                Log::warning('Unable to create a temporary avatar URL.', [
                    'disk' => $disk,
                    'path' => $avatarPath,
                    'exception' => $exception->getMessage(),
                ]);

                return $storage->url($avatarPath);
            }
        }

        return null;
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        return Str::of($this->name)
            ->explode(' ')
            ->take(2)
            ->map(fn ($word) => Str::substr($word, 0, 1))
            ->implode('');
    }

    public function wallets()
    {
        return $this->hasMany(Holder::class);
    }

    public function expenses()
    {
        return $this->hasMany(Expense::class);
    }

    /**
     * Savings goals owned by this user
     */
    public function ownedSavings()
    {
        return $this->hasMany(Saving::class, 'owner_id');
    }

    /**
     * All savings goals this user is involved in (as owner or contributor)
     */
    public function savings()
    {
        return $this->belongsToMany(Saving::class, 'savings_users')
            ->withPivot('role')
            ->withTimestamps();
    }

    /**
     * Savings goals where this user is a contributor (not owner)
     */
    public function contributedSavings()
    {
        return $this->belongsToMany(Saving::class, 'savings_users')
            ->wherePivot('role', 'contributor')
            ->withPivot('role')
            ->withTimestamps();
    }

    /**
     * Get all billings belonging to the user.
     */
    public function billings()
    {
        return $this->hasMany(Billing::class);
    }

    public function loans()
    {
        return $this->hasMany(Loan::class);
    }
}
