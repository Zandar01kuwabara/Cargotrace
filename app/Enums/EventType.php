<?php

namespace App\Enums;

enum EventType: string
{
    /** Changes the shipment status (validated against the lifecycle). */
    case StatusChange = 'STATUS_CHANGE';
    /** Informational checkpoint (location update), status unchanged. */
    case Checkpoint = 'CHECKPOINT';
    /** Created automatically when an exception is reported. */
    case Exception = 'EXCEPTION';
}
