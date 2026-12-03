<?php

namespace App\Models;

use App\Enums\EntryStatus;
use Database\Factories\OutfitFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property bool $is_favourite
 */
#[Fillable(['user_id', 'name', 'is_favourite'])]
class Outfit extends Model
{
    /** @use HasFactory<OutfitFactory> */
    use HasFactory;

    /**
     * Converts is_favourite between the database and a true/false value.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_favourite' => 'boolean',
        ];
    }

    /**
     * The user who saved this outfit.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Every calendar day this outfit was planned or logged on.
     *
     * @return HasMany<CalendarEntry, $this>
     */
    public function calendarEntries(): HasMany
    {
        return $this->hasMany(CalendarEntry::class);
    }

    /**
     * Most recent calendar entry for this outfit.
     */
    /**
     * Most recent calendar entry for this outfit.
     *
     * @return HasOne<CalendarEntry, $this>
     */
    public function latestCalendarEntry(): HasOne
    {
        return $this->hasOne(CalendarEntry::class)
            ->latestOfMany('entry_date');
    }

    /**
     * Check if the outfit has ever been logged as worn.
     */
    public function isWorn(): bool
    {
        if ($this->relationLoaded('calendarEntries')) {
            return $this->calendarEntries->contains(
                fn (CalendarEntry $entry) => $entry->status === EntryStatus::Logged
            );
        }

        return $this->calendarEntries()
            ->where('status', EntryStatus::Logged)
            ->exists();
    }

    /**
     * The pieces in this outfit, with their position and size on the Mirror canvas.
     *
     * @return BelongsToMany<ClothingItem, $this>
     */
    public function items(): BelongsToMany
    {
        return $this->belongsToMany(ClothingItem::class, 'outfit_items')
            ->withPivot(['x', 'y', 'width', 'height', 'z_index'])
            ->orderByPivot('z_index');
    }
}
