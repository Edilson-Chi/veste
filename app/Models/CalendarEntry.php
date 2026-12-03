<?php

namespace App\Models;

use App\Enums\EntryStatus;
use Database\Factories\CalendarEntryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int|null $outfit_id
 * @property Carbon $entry_date
 * @property EntryStatus $status
 * @property string $name
 */
#[Fillable(['user_id', 'outfit_id', 'entry_date', 'status', 'name'])]
class CalendarEntry extends Model
{
    /** @use HasFactory<CalendarEntryFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'entry_date' => 'date',
            'status' => EntryStatus::class,
        ];
    }

    /**
     * The user whose calendar this entry is on.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The saved Mirror outfit this entry was made from, if any.
     *
     * @return BelongsTo<Outfit, $this>
     */
    public function outfit(): BelongsTo
    {
        return $this->belongsTo(Outfit::class);
    }

    /**
     * The pieces worn or planned, copied at save time (see the migration).
     *
     * @return BelongsToMany<ClothingItem, $this>
     */
    public function items(): BelongsToMany
    {
        return $this->belongsToMany(ClothingItem::class, 'calendar_entry_items')
            ->withPivot('position')
            ->orderByPivot('position');
    }
}
