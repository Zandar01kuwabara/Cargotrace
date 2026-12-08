import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import { api, el } from './api';

const fmt = (iso) => (iso ? new Date(iso).toISOString().replace('T', ' ').slice(0, 16) + ' UTC' : '—');

function popup(title, lines) {
    // DOM nodes + textContent (never innerHTML) so event text cannot inject markup (XSS-safe).
    return el('div', { class: 'text-sm' }, el('strong', {}, title), ...lines.map((l) => el('div', {}, l)));
}

function pin(letter, cls) {
    return L.divIcon({ className: '', html: `<span class="map-pin ${cls}">${letter}</span>`, iconSize: [28, 28], iconAnchor: [14, 14], popupAnchor: [0, -14] });
}

export async function initShipmentMap(container) {
    const { shipmentId, tileUrl, attribution } = container.dataset;
    const status = document.getElementById('map-status');
    const showError = (msg) => {
        if (status) {
            status.textContent = msg;
            status.classList.remove('hidden');
        }
    };

    const map = L.map(container, { scrollWheelZoom: false }).setView([0, 100], 3);
    L.tileLayer(tileUrl, { maxZoom: 18, attribution }).addTo(map);

    let payload;
    try {
        payload = await api(`/api/shipments/${shipmentId}/tracking`);
    } catch (e) {
        showError(`Map data could not be loaded: ${e.message}`);
        return;
    }

    const { data: events, meta } = payload;
    const bounds = [];
    const add = (layer, latlng) => {
        layer.addTo(map);
        bounds.push(latlng);
    };

    const { origin, destination } = meta.shipment;
    if (origin?.latitude != null) {
        const ll = [origin.latitude, origin.longitude];
        add(L.marker(ll, { icon: pin('O', 'map-pin-origin') }).bindPopup(popup('Origin', [`${origin.name} (${origin.code})`])), ll);
    }
    if (destination?.latitude != null) {
        const ll = [destination.latitude, destination.longitude];
        add(L.marker(ll, { icon: pin('D', 'map-pin-destination') }).bindPopup(popup('Destination', [`${destination.name} (${destination.code})`])), ll);
    }

    const path = [];
    events.filter((ev) => ev.latitude != null && ev.longitude != null).forEach((ev) => {
        const ll = [ev.latitude, ev.longitude];
        path.push(ll);
        const marker = L.circleMarker(ll, {
            radius: 6, weight: 2, color: '#fff', fillOpacity: 1, fillColor: ev.is_exception ? '#dc2626' : '#2563eb',
        }).bindPopup(popup(`${ev.status}${ev.is_exception ? ' (exception)' : ''}`, [
            fmt(ev.occurred_at), ev.location?.name ?? `${ev.latitude}, ${ev.longitude}`, ev.description ?? '',
        ]));
        add(marker, ll);
    });

    if (path.length > 1) {
        L.polyline(path, { color: '#2563eb', weight: 2, dashArray: '6 6', opacity: 0.7 }).addTo(map);
    }

    const cur = meta.current_location;
    if (cur) {
        const ll = [cur.latitude, cur.longitude];
        L.marker(ll, { icon: pin('●', 'map-pin-current'), zIndexOffset: 1000 })
            .bindPopup(popup('Current location', [cur.status, fmt(cur.occurred_at), cur.location?.name ?? '']))
            .addTo(map);
    }

    if (bounds.length > 1) {
        map.fitBounds(bounds, { padding: [30, 30] });
    } else if (bounds.length === 1) {
        map.setView(bounds[0], 6);
    } else {
        showError('No coordinates are available for this shipment yet.');
    }
}
