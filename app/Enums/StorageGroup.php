<?php

namespace App\Enums;

/**
 * Where a piece is kept in a real closet, used to group the closet page (FR002-CP002).
 *
 * Each ClothingCategory maps to one group; see ClothingCategory::group().
 */
enum StorageGroup: string
{
    case Hanger = 'hanger';
    case Drawer = 'drawer';
    case ShoeRack = 'shoe_rack';
}
