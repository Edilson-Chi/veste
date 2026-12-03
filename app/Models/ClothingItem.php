<?php

namespace App\Models;

use App\Enums\ClothingCategory;
use Database\Factories\ClothingItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property int $id
 * @property int $user_id
 * @property int|null $starter_piece_id
 * @property bool $is_favourite
 * @property string $name
 * @property string $colour
 * @property string|null $colour_hex
 * @property ClothingCategory $category
 * @property string|null $image_path
 * @property string|null $source_photo_path
 */
#[Fillable([
    'user_id',
    'starter_piece_id',
    'name',
    'is_favourite',
    'colour',
    'colour_hex',
    'category',
    'image_path',
    'source_photo_path',
])]
class ClothingItem extends Model
{
    /** @use HasFactory<ClothingItemFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_favourite' => 'boolean',
            'category' => ClothingCategory::class,
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<StarterPiece, $this> */
    public function starterPiece(): BelongsTo
    {
        return $this->belongsTo(StarterPiece::class);
    }

    /** @return BelongsToMany<Outfit, $this> */
    public function outfits(): BelongsToMany
    {
        return $this->belongsToMany(Outfit::class, 'outfit_items')
            ->withPivot(['x', 'y', 'width', 'height', 'z_index']);
    }
}
