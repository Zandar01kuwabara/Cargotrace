<?php

namespace App\Policies;

use App\Models\ShipmentException;
use App\Models\User;

class ShipmentExceptionPolicy
{
    public function view(User $user, ShipmentException $exception): bool
    {
        return $user->can('view', $exception->shipment);
    }

    public function update(User $user, ShipmentException $exception): bool
    {
        return $user->can('manage', $exception->shipment);
    }
}
