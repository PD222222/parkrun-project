document.querySelectorAll('tr.date-highlighter[data-date]').forEach(row => {
    row.addEventListener('mouseenter', () => {
        const date = row.getAttribute('data-date');

        // Clear all highlights first
        document.querySelectorAll('table#main-table tr[data-date]').forEach(r => {
            r.classList.remove('highlight');
        });

        // Highlight only matching rows
        document.querySelectorAll(`table#main-table tr[data-date='${date}']`).forEach(r => {
            r.classList.add('highlight');
        });
    });

    row.addEventListener('mouseleave', () => {
        const date = row.getAttribute('date');
        document.querySelectorAll(`table#main-table tr[data-date='${date}']`).forEach(r => {
            r.classList.remove('highlight');
        });
    });
});
