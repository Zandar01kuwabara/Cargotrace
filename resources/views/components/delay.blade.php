@props(['shipment'])
@if ($shipment->is_delayed && $shipment->delay_severity)
    <x-badge :color="$shipment->delay_severity->color()" title="Delayed {{ round($shipment->delay_minutes / 60, 1) }} h">
        Delayed · {{ $shipment->delay_severity->label() }}
    </x-badge>
@else
    <x-badge color="green">On time</x-badge>
@endif
