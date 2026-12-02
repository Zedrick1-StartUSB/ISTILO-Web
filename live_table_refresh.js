(function () {
    function start(selectors, interval) {
        var requestPending = false;

        function refreshTables() {
            if (document.hidden || requestPending) {
                return;
            }

            requestPending = true;
            fetch(window.location.href, {
                cache: "no-store",
                credentials: "same-origin",
                headers: { "Accept": "text/html" }
            })
                .then(function (response) {
                    if (!response.ok || response.redirected) {
                        throw new Error("Unable to refresh live project tables.");
                    }
                    return response.text();
                })
                .then(function (html) {
                    var refreshedDocument = new DOMParser().parseFromString(html, "text/html");
                    var matchedTable = false;

                    selectors.forEach(function (selector) {
                        var currentTable = document.querySelector(selector);
                        var refreshedTable = refreshedDocument.querySelector(selector);
                        if (!currentTable || !refreshedTable) {
                            return;
                        }
                        matchedTable = true;

                        if (currentTable.innerHTML === refreshedTable.innerHTML) {
                            return;
                        }
                        if (
                            currentTable.contains(document.activeElement)
                            || currentTable.closest("dialog[open]")
                        ) {
                            return;
                        }

                        currentTable.replaceWith(document.importNode(refreshedTable, true));
                    });

                    if (!matchedTable) {
                        throw new Error("Live project table targets were not found.");
                    }
                })
                .catch(function (error) {
                    console.error(error);
                })
                .finally(function () {
                    requestPending = false;
                });
        }

        window.setInterval(refreshTables, interval || 5000);
        refreshTables();
    }

    window.istiloLiveTableRefresh = start;
})();
