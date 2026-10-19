<?php

namespace App\Models;

use App\Enums\ClothingCategory;
use Database\Factories\StarterPieceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $name
 * @property string $colour
 * @property string $colour_hex
 * @property ClothingCategory $category
 * @property string $image_path
 * @property int $sort_order
 */
#[Fillable(['name', 'colour', 'colour_hex', 'category', 'image_path', 'sort_order'])]
class StarterPiece extends Model
{
    /** @use HasFactory<StarterPieceFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => ClothingCategory::class,
        ];
    }
}
