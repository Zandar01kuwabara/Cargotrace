import { api } from './api';

export async function initWeather(box) {
    const body = box.querySelector('[data-weather-body]');
    try {
        const r = await api(`/api/shipments/${box.dataset.shipmentId}/weather`);
        if (!r.ok || !r.data) {
            body.textContent = r.error || 'Weather is not available.';
            return;
        }
        const d = r.data;
        body.textContent = `${d.condition}, ${d.temperature_c}°C, wind ${d.wind_kmh ?? '?'} km/h, precipitation ${d.precipitation_mm ?? 0} mm` +
            (r.location ? ` near ${r.location}` : '') + ` (source: ${d.source})`;
    } catch (e) {
        // 502 from the API means the upstream service failed; the page keeps working.
        body.textContent = e.body?.error || 'Weather information is temporarily unavailable.';
    }
}
