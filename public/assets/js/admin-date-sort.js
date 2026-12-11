document.querySelectorAll('[data-sort-visible-dates]').forEach((button) => {
    const heading = button.closest('th');
    const body = heading.closest('table').tBodies[0];
    const indicator = button.querySelector('span');

    button.addEventListener('click', () => {
        const ascending = heading.getAttribute('aria-sort') !== 'ascending';
        const rows = [...body.querySelectorAll('tr[data-sort-date]')];
        rows.sort((a, b) => {
            const delta = Number(a.dataset.sortDate) - Number(b.dataset.sortDate);
            return ascending ? delta : -delta;
        });
        body.append(...rows);
        heading.setAttribute('aria-sort', ascending ? 'ascending' : 'descending');
        indicator.textContent = ascending ? '↑' : '↓';
    });
});
