<?php

namespace App\Policies;

use App\Models\Menu;
use App\Models\User;

class MenuPolicy
{
    /**
     * Determine whether the user can view or manage the menu.
     */
    public function view(User $user, Menu $menu): bool
    {
        return $menu->user_id === $user->id;
    }

    /**
     * Determine whether the user can update the menu, items, or bills.
     */
    public function update(User $user, Menu $menu): bool
    {
        return $menu->user_id === $user->id;
    }

    /**
     * Determine whether the user can delete the menu.
     */
    public function delete(User $user, Menu $menu): bool
    {
        return $menu->user_id === $user->id;
    }
}
