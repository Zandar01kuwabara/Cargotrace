<?php

namespace App\Enums;

enum CarrierMode: string
{
    case Sea = 'SEA';
    case Air = 'AIR';
    case Road = 'ROAD';
    case Rail = 'RAIL';

    public function label(): string
    {
        return ucfirst(strtolower($this->value));
    }
}
