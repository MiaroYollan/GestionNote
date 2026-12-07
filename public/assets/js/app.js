// Menu mobile
const app = document.getElementById('app');
document.getElementById('burger')?.addEventListener('click', () => app.classList.toggle('menu-open'));
document.getElementById('overlay')?.addEventListener('click', () => app.classList.remove('menu-open'));

// Recherche dans le tableau
const search = document.getElementById('search');
search?.addEventListener('input', () => {
    const q = search.value.trim().toLowerCase();
    document.querySelectorAll('#table-notes tbody tr').forEach(tr => {
        tr.hidden = q !== '' && !tr.dataset.search.includes(q);
    });
});

