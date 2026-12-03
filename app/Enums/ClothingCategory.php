<?php

namespace App\Enums;

/**
 * The kinds of clothing a user can add to their closet.
 *
 * The string value is what is saved in the clothing_items.category column.
 */
enum ClothingCategory: string
{
    case Tops = 'tops';
    case Bottoms = 'bottoms';
    case Dresses = 'dresses';
    case Outerwear = 'outerwear';
    case Shoes = 'shoes';
    case Accessories = 'accessories';

    /**
     * The storage group this category belongs to (FR002-CP002).
     *
     * Derived rather than stored so a category and its group can never disagree.
     */
    public function group(): StorageGroup
    {
        return match ($this) {
            self::Tops, self::Dresses, self::Outerwear => StorageGroup::Hanger,
            self::Bottoms, self::Accessories => StorageGroup::Drawer,
            self::Shoes => StorageGroup::ShoeRack,
        };
    }
}
