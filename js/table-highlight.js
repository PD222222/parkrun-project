document.querySelectorAll("tr.date-highlighter[date]").forEach(row => {
    row.addEventListener("mouseenter", () => {
        const date = row.getAttribute("date");

        // Clear all highlights first
        document.querySelectorAll("table#main-table tr[date]").forEach(r => {
            r.classList.remove("highlight");
        });

        // Highlight only matching rows
        document.querySelectorAll(`table#main-table tr[date="${date}"]`).forEach(r => {
            r.classList.add("highlight");
        });
    });

    row.addEventListener("mouseleave", () => {
        const date = row.getAttribute("date");
        document.querySelectorAll(`table#main-table tr[date="${date}"]`).forEach(r => {
            r.classList.remove("highlight");
        });
    });
});
