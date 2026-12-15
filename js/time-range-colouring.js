document.querySelectorAll('.range-cell.overall-col').forEach(element => {
    var colPart = 255 - (element.textContent / rangeTableMaxRunCountOverall) * 255;
    element.style.backgroundColor = `rgb(${colPart}, 255, ${colPart})`;
});
document.querySelectorAll('.range-cell.park-col').forEach(element => {
    var colPart = 255 - (element.textContent / rangeTableMaxRunCountParks) * 255;
    element.style.backgroundColor = `rgb(${colPart}, 255, ${colPart})`;
});
