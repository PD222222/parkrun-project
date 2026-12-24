var selectedPark = '';
function filterRunsByPark() {
    if (selectedPark == '') {
        document.querySelectorAll('table#main-table tbody tr').forEach(row => {
            row.style.display = '';
        })
    } else {
        document.querySelectorAll('table#main-table tbody tr').forEach(row => {
            let rowPark = row.getAttribute('data-park');
            if (rowPark == selectedPark) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        })
    }
};

document.querySelectorAll('.park-selector').forEach(element => {
    element.addEventListener('click', () => {
        const park = element.getAttribute('data-park');
        if (selectedPark == park) {
            selectedPark = '';
        } else {
            selectedPark = park;
        }
        filterRunsByPark();
    })
});
document.addEventListener('click', (event) => {
    if (!event.target.closest('.park-selector')
        && !event.target.closest('#main-table')
        && !event.target.closest('#runWindow')) {
        selectedPark = '';
        filterRunsByPark();
    }
});
