<?php

namespace App\Models;

use Database\Factories\OutfitFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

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
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_favourite' => 'boolean',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Pieces on the canvas, with their placement as percentages of the canvas.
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
