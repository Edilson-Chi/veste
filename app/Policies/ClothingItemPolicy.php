<?php

namespace App\Policies;

use App\Models\ClothingItem;
use App\Models\User;

/**
 * Decides who may view, edit or delete a clothing piece: only the user who owns it.
 *
 * Used through Gate::authorize() in ClothingItemController and the Mirror.
 */
class ClothingItemPolicy
{
    /**
     * Only the owner can edit a piece's details or favourite it.
     */
    public function update(User $user, ClothingItem $clothingItem): bool
    {
        return $clothingItem->user_id === $user->id;
    }

    /**
     * Only the owner can delete a piece.
     */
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
