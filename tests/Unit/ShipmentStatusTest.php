<?php

namespace Tests\Unit;

use App\Enums\ExceptionStatus;
use App\Enums\ShipmentStatus as S;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ShipmentStatusTest extends TestCase
{
    public static function validTransitions(): array
    {
        return [
            'created to booked' => [S::Created, S::Booked],
            'created to cancelled' => [S::Created, S::Cancelled],
            'booked to picked up' => [S::Booked, S::PickedUp],
            'booked to cancelled' => [S::Booked, S::Cancelled],
            'picked up to in transit' => [S::PickedUp, S::InTransit],
            'in transit to delivered' => [S::InTransit, S::Delivered],
        ];
    }

    #[DataProvider('validTransitions')]
    public function test_valid_transitions(S $from, S $to): void
    {
        $this->assertTrue($from->canTransitionTo($to));
    }

    public static function invalidTransitions(): array
    {
        return [
            'skip booking' => [S::Created, S::PickedUp],
            'skip to delivered' => [S::Created, S::Delivered],
            'backwards' => [S::InTransit, S::PickedUp],
            'cancel after pickup' => [S::PickedUp, S::Cancelled],
            'delivered to in transit' => [S::Delivered, S::InTransit],
            'delivered to created' => [S::Delivered, S::Created],
            'cancelled to booked' => [S::Cancelled, S::Booked],
            'same status' => [S::Booked, S::Booked],
        ];
    }

    #[DataProvider('invalidTransitions')]
    public function test_invalid_transitions(S $from, S $to): void
    {
        $this->assertFalse($from->canTransitionTo($to));
    }

    public function test_terminal_statuses(): void
    {
        $this->assertTrue(S::Delivered->isTerminal());
        $this->assertTrue(S::Cancelled->isTerminal());
        $this->assertFalse(S::InTransit->isTerminal());
    }

    public function test_exception_status_flow(): void
    {
        $this->assertTrue(ExceptionStatus::Open->canTransitionTo(ExceptionStatus::Investigating));
        $this->assertTrue(ExceptionStatus::Investigating->canTransitionTo(ExceptionStatus::Resolved));
        $this->assertFalse(ExceptionStatus::Resolved->canTransitionTo(ExceptionStatus::Open));
    }
}
