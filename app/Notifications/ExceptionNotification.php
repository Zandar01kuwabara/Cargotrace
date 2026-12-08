<?php

namespace App\Notifications;

use App\Models\Shipment;
use App\Models\ShipmentException;

class ExceptionNotification extends ShipmentNotification
{
    public function __construct(Shipment $shipment, public ShipmentException $exception, public string $verb)
    {
        parent::__construct($shipment);
    }

    protected function title(): string
    {
        return "Exception {$this->verb}: {$this->exception->type->label()} on {$this->shipment->shipment_number}";
    }

    protected function body(): string
    {
        return "[{$this->exception->severity->value}] {$this->exception->description}";
    }

    protected function level(): string
    {
        return $this->exception->isResolved() ? 'success' : 'danger';
    }
}
