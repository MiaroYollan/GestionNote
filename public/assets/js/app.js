const search = document.getElementById('search');
const listFilters = [];

document.querySelectorAll('[data-list-filter]').forEach(filterBar => {
    const table = document.getElementById(filterBar.dataset.listFilter);
    if (!table) return;

    const rows = Array.from(table.querySelectorAll('tbody tr'));
    const selects = Array.from(filterBar.querySelectorAll('select[data-filter-key]'));

    selects.forEach(select => {
        const key = select.dataset.filterKey;
        if (!key) return;

        const dataKey = `filter${key.charAt(0).toUpperCase()}${key.slice(1)}`;
        const values = [...new Set(rows.map(row => row.dataset[dataKey]).filter(Boolean))]
            .sort((a, b) => a.localeCompare(b, 'fr', { sensitivity: 'base' }));
        const existingValues = new Set(Array.from(select.options, option => option.value));

        values.forEach(value => {
            if (existingValues.has(value)) return;
            const option = document.createElement('option');
            option.value = value;
            option.textContent = value;
            select.appendChild(option);
        });
    });

    const count = filterBar.querySelector('[data-filter-count]');
    const empty = filterBar.querySelector('[data-filter-empty]');
    const applyFilters = () => {
        const query = search?.value.trim().toLocaleLowerCase('fr') ?? '';
        let visible = 0;

        rows.forEach(row => {
            const searchText = (row.dataset.search || row.textContent).toLocaleLowerCase('fr');
            const matchesSearch = query === '' || searchText.includes(query);
            const matchesSelects = selects.every(select => {
                const key = select.dataset.filterKey;
                if (!key || select.value === '') return true;
                const dataKey = `filter${key.charAt(0).toUpperCase()}${key.slice(1)}`;
                return row.dataset[dataKey] === select.value;
            });

            row.hidden = !(matchesSearch && matchesSelects);
            if (!row.hidden) visible += 1;
        });

        if (count) count.textContent = `${visible} / ${rows.length}`;
        if (empty) empty.hidden = visible > 0;
    };

    selects.forEach(select => select.addEventListener('change', applyFilters));
    listFilters.push(applyFilters);
    applyFilters();
});

search?.addEventListener('input', () => listFilters.forEach(applyFilters => applyFilters()));

