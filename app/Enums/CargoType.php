<?php

namespace App\Enums;

enum CargoType: string
{
    case General = 'GENERAL';
    case Container = 'CONTAINER';
    case Perishable = 'PERISHABLE';
    case Hazardous = 'HAZARDOUS';
    case Electronics = 'ELECTRONICS';
    case Bulk = 'BULK';

    public function label(): string
    {
        return ucfirst(strtolower($this->value));
    }
}
