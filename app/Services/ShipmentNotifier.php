<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Notifications\DelayDetectedNotification;
use App\Notifications\ExceptionNotification;
use App\Notifications\ShipmentStatusNotification;
use App\Support\DelayResult;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

/** Decides who receives which notification (in-app, optionally e-mail). */
class ShipmentNotifier
{
    private bool $muted = false;

    public function mute(bool $muted = true): void
    {
        $this->muted = $muted;
    }

    /** Customer, assigned operator and all admins (the actor is excluded). */
    public function recipients(Shipment $shipment, ?User $actor = null): Collection
    {
        $ids = collect([$shipment->customer_id, $shipment->operator_id])->filter();
        $adminIds = User::where('role', 'admin')->where('is_active', true)->pluck('id');

        return User::whereIn('id', $ids->merge($adminIds)->unique()->when($actor, fn ($c) => $c->reject(fn ($id) => $id === $actor->id)))
            ->where('is_active', true)->get();
    }

    public function statusChanged(Shipment $shipment, TrackingEvent $event, ?User $actor = null): void
    {
        $this->send($this->recipients($shipment, $actor), new ShipmentStatusNotification($shipment, $event));
    }

    public function delayDetected(Shipment $shipment, DelayResult $result): void
    {
        $this->send($this->recipients($shipment), new DelayDetectedNotification($shipment, $result));
    }

    public function exceptionChanged(ShipmentException $exception, string $verb, ?User $actor = null): void
    {
        $shipment = $exception->shipment;
        $this->send($this->recipients($shipment, $actor), new ExceptionNotification($shipment, $exception, $verb));
    }

    private function send(Collection $users, $notification): void
    {
        if ($this->muted || $users->isEmpty()) {
            return;
        }

        Notification::send($users, $notification);
    }
}
