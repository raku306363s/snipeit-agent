<?php

namespace App\Helpers;

use App\Models\Category;
use Illuminate\Support\Facades\Auth;

/**
 * Hardware Inventory tab (custom WiSilica patch, see snipeit-agent repo:
 * snipeit-patches/hardware-inventory). Not part of upstream Snipe-IT.
 */
class HardwareInventory
{
    /** Superusers, admins and members of the configured group may open the tab. */
    public static function canView($user = null): bool
    {
        $user = $user ?: Auth::user();
        if (! $user) {
            return false;
        }
        if ($user->isSuperUser() || $user->isAdmin()) {
            return true;
        }

        return $user->groups()->where('name', config('hwinventory.group'))->exists();
    }

    /** IDs of the configured categories (matched by name, case-insensitive). */
    public static function categoryIds(): array
    {
        $names = array_filter(array_map('trim', explode(',', (string) config('hwinventory.categories'))));
        if (! $names) {
            return [];
        }

        return Category::whereIn('name', $names)->pluck('id')->all();
    }
}
