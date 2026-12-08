<?php

namespace App\Notifications;

use App\Models\Shipment;
use App\Support\DelayResult;

class DelayDetectedNotification extends ShipmentNotification
{
    public function __construct(Shipment $shipment, public DelayResult $result)
    {
        parent::__construct($shipment);
    }

    protected function title(): string
    {
        return "Delay detected: {$this->shipment->shipment_number} ({$this->result->severity?->value})";
    }

    protected function body(): string
    {
        return $this->result->reason;
    }

    protected function level(): string
    {
        return 'warning';
    }
}
