(function () {
    var searchInputs = document.querySelectorAll("[data-owner-table-search]");

    searchInputs.forEach(function (searchInput) {
        var target = document.querySelector(searchInput.getAttribute("data-owner-table-search"));
        var table = target ? target.closest("table") : null;
        if (!table) {
            return;
        }

        function filterRows() {
            var tbody = table.tBodies[0];
            if (!tbody) {
                return;
            }

            var query = searchInput.value.trim().replace(/^#\s*/, "").toLocaleLowerCase();
            var dataRows = Array.from(tbody.querySelectorAll("tr:not([data-owner-empty]):not([data-owner-search-empty])"));
            var emptyRow = tbody.querySelector("[data-owner-empty]");
            var noMatchRow = tbody.querySelector("[data-owner-search-empty]");
            var visibleCount = 0;

            dataRows.forEach(function (row) {
                var invoiceId = row.cells[0]
                    ? row.cells[0].textContent.trim().replace(/^#\s*/, "").toLocaleLowerCase()
                    : "";
                var matches = query === "" || invoiceId.includes(query);
                row.hidden = !matches;
                if (matches) {
                    visibleCount += 1;
                }
            });

            if (emptyRow) {
                emptyRow.hidden = query !== "";
            }
            if (noMatchRow) {
                noMatchRow.hidden = query === "" || visibleCount > 0;
            }
        }

        searchInput.addEventListener("input", filterRows);
        new MutationObserver(filterRows).observe(table, { childList: true, subtree: true });
        filterRows();
    });
})();
