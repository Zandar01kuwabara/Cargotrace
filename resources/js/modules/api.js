/**
 * Small Fetch wrapper for the CargoTrace REST API.
 * The Blade UI authenticates with its session cookie (Sanctum stateful mode) and sends the CSRF token.
 */
export async function api(path, options = {}) {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    const headers = {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        ...(csrf ? { 'X-CSRF-TOKEN': csrf } : {}),
        ...(options.body ? { 'Content-Type': 'application/json' } : {}),
        ...(options.headers || {}),
    };

    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), options.timeout ?? 15000);

    try {
        const res = await fetch(path, { credentials: 'same-origin', ...options, headers, signal: controller.signal });
        let body = null;
        try {
            body = await res.json();
        } catch (_) {
            /* non-JSON body */
        }
        if (!res.ok) {
            const err = new Error(body?.message || body?.error || `Request failed (HTTP ${res.status})`);
            err.status = res.status;
            err.body = body;
            throw err;
        }
        return body;
    } catch (e) {
        if (e.name === 'AbortError') {
            throw new Error('The request timed out. Please try again.');
        }
        throw e;
    } finally {
        clearTimeout(timer);
    }
}

export function el(tag, props = {}, ...children) {
    const node = document.createElement(tag);
    Object.entries(props).forEach(([k, v]) => (k === 'class' ? (node.className = v) : node.setAttribute(k, v)));
    children.flat().forEach((c) => node.append(c instanceof Node ? c : document.createTextNode(String(c ?? ''))));
    return node;
}
