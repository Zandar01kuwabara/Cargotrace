<?php

namespace App\Exceptions;

use App\Enums\ShipmentStatus;

class InvalidStatusTransitionException extends BusinessRuleException
{
    public static function between(ShipmentStatus $from, ShipmentStatus $to): self
    {
        $allowed = collect($from->allowedTransitions())->map->value->implode(', ') ?: 'none (terminal status)';

        return new self(
            "Invalid status transition: {$from->value} -> {$to->value}. Allowed from {$from->value}: {$allowed}.",
            'invalid_status_transition'
        );
    }
}
