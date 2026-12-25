<?php

namespace App\Policies;

use App\Models\Item;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ItemPolicy
{
    public function view(User $user, Item $item): Response
    {
        return $this->belongsToUserWarehouse($user, $item)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function update(User $user, Item $item): Response
    {
        return $this->belongsToUserWarehouse($user, $item)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function delete(User $user, Item $item): Response
    {
        return $this->belongsToUserWarehouse($user, $item)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    private function belongsToUserWarehouse(User $user, Item $item): bool
    {
        if ($item->relationLoaded('warehouse')) {
            return $item->warehouse->user_id === $user->id;
        }

        if ($user->relationLoaded('warehouse') && $user->warehouse !== null) {
            return $user->warehouse->id === $item->warehouse_id;
        }

        return $item->warehouse()->whereBelongsTo($user)->exists();
    }
}
