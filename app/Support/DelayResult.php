<?php

namespace App\Support;

use App\Enums\Severity;

/** Outcome of the deterministic ETA/delay rule, including the values used. */
final readonly class DelayResult
{
    /**
     * @param  array<string, mixed>  $details
     */
    public function __construct(
        public bool $delayed,
        public int $delayMinutes,
        public ?Severity $severity,
        public string $reason,
        public array $details = [],
    ) {}

    public function delayHours(): float
    {
        return round($this->delayMinutes / 60, 2);
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'delayed' => $this->delayed,
            'delay_minutes' => $this->delayMinutes,
            'delay_hours' => $this->delayHours(),
            'severity' => $this->severity?->value,
            'reason' => $this->reason,
            'details' => $this->details,
        ];
    }
}
