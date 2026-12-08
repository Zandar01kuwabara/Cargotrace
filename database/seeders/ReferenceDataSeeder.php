<?php

namespace Database\Seeders;

use App\Models\Carrier;
use App\Models\Location;
use Illuminate\Database\Seeder;

/**
 * Synthetic but realistic reference data. Carriers are fictional; port coordinates are approximate.
 * Scenario "Group A" in the brief: Southeast Asia -> Europe (plus a few Australia lanes).
 */
class ReferenceDataSeeder extends Seeder
{
    public function run(): void
    {
        $carriers = [
            ['Nusantara Ocean Lines', 'NOL', 'SEA'],
            ['Straits Container Co.', 'STC', 'SEA'],
            ['Meridian Freight', 'MRF', 'SEA'],
            ['Garuda Air Cargo (demo)', 'GAC', 'AIR'],
        ];
        foreach ($carriers as [$name, $code, $mode]) {
            Carrier::updateOrCreate(['code' => $code], ['name' => $name, 'mode' => $mode, 'contact_email' => strtolower($code).'@carrier.example', 'is_active' => true]);
        }

        $locations = [
            ['IDJKT', 'Tanjung Priok Port', 'PORT', 'Jakarta', 'ID', -6.1050, 106.8800],
            ['IDSUB', 'Tanjung Perak Port', 'PORT', 'Surabaya', 'ID', -7.2000, 112.7300],
            ['SGSIN', 'Port of Singapore', 'PORT', 'Singapore', 'SG', 1.2644, 103.8222],
            ['MYPKG', 'Port Klang', 'PORT', 'Klang', 'MY', 3.0000, 101.3900],
            ['THLCH', 'Laem Chabang Port', 'PORT', 'Chonburi', 'TH', 13.0827, 100.8830],
            ['VNSGN', 'Cat Lai Port', 'PORT', 'Ho Chi Minh City', 'VN', 10.7600, 106.7900],
            ['LKCMB', 'Port of Colombo', 'PORT', 'Colombo', 'LK', 6.9497, 79.8490],
            ['AEJEA', 'Jebel Ali Port', 'PORT', 'Dubai', 'AE', 25.0111, 55.0611],
            ['EGPSD', 'Port Said', 'PORT', 'Port Said', 'EG', 31.2653, 32.3019],
            ['NLRTM', 'Port of Rotterdam', 'PORT', 'Rotterdam', 'NL', 51.9496, 4.1396],
            ['DEHAM', 'Port of Hamburg', 'PORT', 'Hamburg', 'DE', 53.5461, 9.9661],
            ['GBFXT', 'Port of Felixstowe', 'PORT', 'Felixstowe', 'GB', 51.9540, 1.3510],
            ['ITGOA', 'Port of Genoa', 'PORT', 'Genoa', 'IT', 44.4056, 8.9463],
            ['AUSYD', 'Port Botany', 'PORT', 'Sydney', 'AU', -33.9700, 151.2200],
            ['AUMEL', 'Port of Melbourne', 'PORT', 'Melbourne', 'AU', -37.8300, 144.9200],
        ];
        foreach ($locations as [$code, $name, $type, $city, $country, $lat, $lng]) {
            Location::updateOrCreate(['code' => $code], compact('name', 'type', 'city', 'country') + ['latitude' => $lat, 'longitude' => $lng]);
        }
    }
}
