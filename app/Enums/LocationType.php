<?php

namespace App\Enums;

enum LocationType: string
{
    case Port = 'PORT';
    case Airport = 'AIRPORT';
    case Warehouse = 'WAREHOUSE';
    case City = 'CITY';

    public function label(): string
    {
        return ucfirst(strtolower($this->value));
    }
}
