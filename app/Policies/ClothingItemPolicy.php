<?php

namespace App\Policies;

use App\Models\ClothingItem;
use App\Models\User;

class ClothingItemPolicy
{
    public function update(User $user, ClothingItem $clothingItem): bool
    {
        return $clothingItem->user_id === $user->id;
    }

    public function delete(User $user, ClothingItem $clothingItem): bool
    {
        return $clothingItem->user_id === $user->id;
    }

    /**
     * A piece, and its image, belong to one closet only (NFR-8).
     */
    public function view(User $user, ClothingItem $clothingItem): bool
    {
        return $clothingItem->user_id === $user->id;
    }
}
