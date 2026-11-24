<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string|null $username
 * @property string|null $bio
 * @property string|null $avatar_path
 * @property string|null $location_label
 * @property string|null $latitude
 * @property string|null $longitude
 * @property bool $is_private
 * @property Carbon|null $terms_accepted_at
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
<<<<<<< HEAD
#[Fillable([
    'name',
    'first_name',
    'last_name',
    'username',
    'bio',
    'avatar_path',
    'location_label',
    'latitude',
    'longitude',
    'is_private',
    'terms_accepted_at',
    'email',
    'password',
])]
=======
#[Fillable(['name', 'first_name', 'last_name', 'email', 'password'])]
>>>>>>> a6fc44e6c6548faaa14cd6060ddf4c04e66d4b2b
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Every user gets a settings row, so the Settings page never has to
     * handle a missing one.
     */
    protected static function booted(): void
    {
        static::created(fn (User $user) => $user->settings()->create());
    }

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
            'is_private' => 'boolean',
            'terms_accepted_at' => 'datetime',
        ];
    }

    /** @return HasOne<UserSettings, $this> */
    public function settings(): HasOne
    {
        return $this->hasOne(UserSettings::class);
    }

    /** @return HasMany<ClothingItem, $this> */
    public function clothingItems(): HasMany
    {
        return $this->hasMany(ClothingItem::class);
    }

    /** @return HasMany<Outfit, $this> */
    public function outfits(): HasMany
    {
        return $this->hasMany(Outfit::class);
    }

    /** @return HasMany<CalendarEntry, $this> */
    public function calendarEntries(): HasMany
    {
        return $this->hasMany(CalendarEntry::class);
    }

    /** @return HasMany<Event, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    /** @return HasOne<GoogleAccount, $this> */
    public function googleAccount(): HasOne
    {
        return $this->hasOne(GoogleAccount::class);
    }
}
