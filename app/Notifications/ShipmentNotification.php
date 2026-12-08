<?php

namespace App\Notifications;

use App\Models\Shipment;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Base class: in-app (database) notification, plus e-mail when enabled in config. */
abstract class ShipmentNotification extends Notification
{
    public function __construct(public Shipment $shipment) {}

    abstract protected function title(): string;

    abstract protected function body(): string;

    protected function level(): string
    {
        return 'info';
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return config('cargotrace.mail_notifications') ? ['database', 'mail'] : ['database'];
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => $this->title(),
            'body' => $this->body(),
            'level' => $this->level(),
            'shipment_id' => $this->shipment->id,
            'shipment_number' => $this->shipment->shipment_number,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('[CargoTrace] '.$this->title())
            ->greeting('Hello '.$notifiable->name.',')
            ->line($this->body())
            ->action('View shipment', url('/shipments/'.$this->shipment->id));
    }
}
