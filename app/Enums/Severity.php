<?php

namespace App\Enums;

enum Severity: string
{
    case Low = 'LOW';
    case Medium = 'MEDIUM';
    case High = 'HIGH';

    public function label(): string
    {
        return ucfirst(strtolower($this->value));
    }

    public function color(): string
    {
        return match ($this) {
            self::Low => 'yellow',
            self::Medium => 'orange',
            self::High => 'red',
        };
    }
}
