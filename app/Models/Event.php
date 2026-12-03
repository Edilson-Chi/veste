<?php

namespace App\Models;

use App\Enums\SyncStatus;
use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int|null $outfit_id
 * @property string $title
 * @property Carbon $starts_at
 * @property Carbon|null $ends_at
 * @property string $timezone
 * @property string|null $location
 * @property string|null $google_event_id
 * @property SyncStatus $sync_status
 * @property Carbon|null $synced_at
 */
#[Fillable([
    'user_id',
    'outfit_id',
    'title',
    'starts_at',
    'ends_at',
    'timezone',
    'location',
    'google_event_id',
    'sync_status',
    'synced_at',
])]
class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'synced_at' => 'datetime',
            'sync_status' => SyncStatus::class,
        ];
    }

    /**
     * The user who owns this event.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The outfit planned for this event, if any.
     *
     * @return BelongsTo<Outfit, $this>
     */
    public function outfit(): BelongsTo
    {
        return $this->belongsTo(Outfit::class);
    }
}
