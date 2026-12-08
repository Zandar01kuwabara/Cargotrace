import { api, el } from './api';

export function initGeocode() {
    const btn = document.getElementById('geocode-btn');
    const out = document.getElementById('geocode-results');
    const q = () => ['name', 'city', 'country'].map((id) => document.getElementById(id).value).filter(Boolean).join(', ');

    btn.addEventListener('click', async () => {
        out.replaceChildren(el('p', { class: 'text-sm text-slate-500' }, 'Searching…'));
        try {
            const r = await api(`/api/geocode?q=${encodeURIComponent(q())}`);
            if (!r.results.length) {
                out.replaceChildren(el('p', { class: 'text-sm text-amber-600' }, 'No results found. Enter the coordinates manually.'));
                return;
            }
            out.replaceChildren(...r.results.map((res) => {
                const b = el('button', { type: 'button', class: 'block w-full rounded border border-slate-200 px-2 py-1.5 text-left text-sm hover:bg-indigo-50' }, `${res.display_name} (${res.latitude}, ${res.longitude})`);
                b.addEventListener('click', () => {
                    document.getElementById('latitude').value = res.latitude;
                    document.getElementById('longitude').value = res.longitude;
                    if (res.country_code && !document.getElementById('country').value) document.getElementById('country').value = res.country_code;
                    out.replaceChildren(el('p', { class: 'text-sm text-emerald-600' }, 'Coordinates filled in.'));
                });
                return b;
            }));
        } catch (e) {
            out.replaceChildren(el('p', { class: 'text-sm text-red-600' }, e.body?.error || e.message));
        }
    });
}
