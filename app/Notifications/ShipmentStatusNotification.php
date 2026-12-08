<?php

namespace App\Notifications;

use App\Models\Shipment;
use App\Models\TrackingEvent;

class ShipmentStatusNotification extends ShipmentNotification
{
    public function __construct(Shipment $shipment, public TrackingEvent $event)
    {
        parent::__construct($shipment);
    }

    protected function title(): string
    {
        return "Shipment {$this->shipment->shipment_number}: {$this->event->status->label()}";
    }

    protected function body(): string
    {
        return $this->event->description ?: "Status is now {$this->event->status->value}.";
    }
}
