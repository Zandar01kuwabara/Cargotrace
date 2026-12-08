<?php

namespace App\Models;

use App\Enums\LocationType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Location extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'code', 'type', 'city', 'country', 'latitude', 'longitude'];

    protected function casts(): array
    {
        return [
            'type' => LocationType::class,
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public function label(): string
    {
        return "{$this->name} ({$this->code})";
    }
}
