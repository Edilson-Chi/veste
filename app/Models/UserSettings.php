<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property bool $show_starter_pieces
 * @property bool $colour_matched_suggestions
 * @property bool $weather_matched_suggestions
 * @property bool $outfit_of_the_day_reminder
 * @property bool $planner_reminders
 */
#[Fillable([
    'show_starter_pieces',
    'colour_matched_suggestions',
    'weather_matched_suggestions',
    'outfit_of_the_day_reminder',
    'planner_reminders',
])]
class UserSettings extends Model
{
    /**
     * Defaults match the column defaults, so a freshly created row reads
     * correctly without a refresh.
     *
     * @var array<string, bool>
     */
    protected $attributes = [
        'show_starter_pieces' => true,
        'colour_matched_suggestions' => true,
        'weather_matched_suggestions' => true,
        'outfit_of_the_day_reminder' => true,
        'planner_reminders' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'show_starter_pieces' => 'boolean',
            'colour_matched_suggestions' => 'boolean',
            'weather_matched_suggestions' => 'boolean',
            'outfit_of_the_day_reminder' => 'boolean',
            'planner_reminders' => 'boolean',
        ];
    }

    /**
     * The user these settings belong to.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
