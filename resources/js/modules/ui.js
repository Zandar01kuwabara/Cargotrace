// Mobile navigation toggle
document.getElementById('nav-toggle')?.addEventListener('click', () => {
    document.getElementById('sidebar')?.classList.toggle('hidden');
});

// Confirmation prompt for destructive forms: <form data-confirm="Are you sure?">
document.addEventListener('submit', (e) => {
    const msg = e.target.dataset?.confirm;
    if (msg && !window.confirm(msg)) {
        e.preventDefault();
    }
});

// Dynamic item rows on the shipment form
const addBtn = document.getElementById('add-item');
const rows = document.getElementById('item-rows');
if (addBtn && rows) {
    let index = rows.querySelectorAll('[data-item-row]').length;
    addBtn.addEventListener('click', () => {
        const tpl = document.getElementById('item-template').innerHTML.replaceAll('__INDEX__', index++);
        rows.insertAdjacentHTML('beforeend', tpl);
    });
    rows.addEventListener('click', (e) => {
        if (e.target.closest('[data-remove-item]')) {
            e.target.closest('[data-item-row]').remove();
        }
    });
}

// Tracking form: the status select only matters for STATUS_CHANGE events
const eventType = document.getElementById('event_type');
const statusWrap = document.getElementById('status-wrap');
if (eventType && statusWrap) {
    const sync = () => statusWrap.classList.toggle('hidden', eventType.value !== 'STATUS_CHANGE');
    eventType.addEventListener('change', sync);
    sync();
}
