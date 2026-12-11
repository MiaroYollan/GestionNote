// Menu mobile
const app = document.getElementById('app');
document.getElementById('burger')?.addEventListener('click', () => app?.classList.toggle('menu-open'));
document.getElementById('overlay')?.addEventListener('click', () => app?.classList.remove('menu-open'));

document.querySelectorAll('form[data-confirm]').forEach(form => {
    form.addEventListener('submit', event => {
        if (!window.confirm(form.dataset.confirm || 'Confirmer cette action ?')) {
            event.preventDefault();
        }
    });
});

// Revalidate auth and protected pages restored from the browser back-forward cache.
window.addEventListener('pageshow', event => {
    if (event.persisted) window.location.reload();
});

// Recherche globale et filtres locaux des listes.
const normalizeSearch = value => String(value ?? '')
    .toLocaleLowerCase('fr')
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '');
const filterTables = new Map();

document.querySelectorAll('[data-list-filter]').forEach(filterBar => {
    const table = document.getElementById(filterBar.dataset.listFilter);
    if (!table) return;

    const rows = Array.from(table.querySelectorAll('tbody tr'));
    const selects = Array.from(filterBar.querySelectorAll('select[data-filter-key]'));
    const count = filterBar.querySelector('[data-filter-count]');
    const empty = filterBar.querySelector('[data-filter-empty]');
    const total = Number(filterBar.dataset.filterTotal) || rows.length;

    const applyFilters = () => {
        const query = '';
        let visible = 0;

        rows.forEach(row => {
            const searchableText = normalizeSearch(row.dataset.search || row.textContent);
            const matchesSearch = query === '' || searchableText.includes(query);
            const matchesSelects = selects.every(select => {
                const key = select.dataset.filterKey;
                if (!key || select.value === '') return true;
                const dataKey = `filter${key.charAt(0).toUpperCase()}${key.slice(1)}`;
                return row.dataset[dataKey] === select.value;
            });

            row.hidden = !(matchesSearch && matchesSelects);
            if (!row.hidden) visible += 1;
        });

        if (count) count.textContent = `${visible} / ${total}`;
        if (empty) empty.hidden = visible > 0;
    };

    selects.forEach(select => select.addEventListener('change', applyFilters));
    filterTables.set(table, applyFilters);
    applyFilters();
});

// Les tableaux sans filtres dédiés restent recherchables depuis le header.
document.querySelectorAll('table').forEach(table => {
    if (filterTables.has(table)) return;

    const rows = Array.from(table.querySelectorAll('tbody tr'));
    if (rows.length === 0) return;

    filterTables.set(table, () => {
        const query = '';
        rows.forEach(row => {
            const searchableText = normalizeSearch(row.dataset.search || row.textContent);
            row.hidden = query !== '' && !searchableText.includes(query);
        });
    });
    filterTables.get(table)();
});


// Recherche dans les dashboards : conserve les paramètres de filtre et attend une courte pause.
document.querySelectorAll('input[data-debounce][name="q"]').forEach(input => {
    let timer;
    input.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(() => input.form?.requestSubmit(), 350);
    });
});
