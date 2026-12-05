document.addEventListener("DOMContentLoaded", function () {
    var completedDialog = document.getElementById("qaCompletedDialog");
    var completedSearch = document.getElementById("qaCompletedSearch");
    document.querySelectorAll("[data-open-qa-completed]").forEach(function (button) {
        button.addEventListener("click", function () {
            if (completedDialog && typeof completedDialog.showModal === "function") {
                completedDialog.showModal();
                if (completedSearch) {
                    completedSearch.focus();
                    completedSearch.dispatchEvent(new Event("input"));
                }
            }
        });
    });

    document.querySelectorAll("[data-close-qa-completed]").forEach(function (button) {
        button.addEventListener("click", function () {
            if (completedDialog && completedDialog.open) {
                completedDialog.close();
            }
        });
    });

    if (completedDialog) {
        completedDialog.addEventListener("click", function (event) {
            if (event.target === completedDialog) {
                completedDialog.close();
            }
        });
    }

    if (completedSearch) {
        completedSearch.addEventListener("input", function () {
            var query = completedSearch.value.trim().replace(/^#\s*/, "").toLocaleLowerCase();
            var visibleCount = 0;
            var completedRows = completedDialog
                ? Array.from(completedDialog.querySelectorAll("[data-qa-completed-row]"))
                : [];
            var completedEmpty = completedDialog
                ? completedDialog.querySelector("[data-qa-completed-empty]")
                : null;

            completedRows.forEach(function (row) {
                var searchText = (row.dataset.search || "")
                    .replace(/#\s*/g, "")
                    .toLocaleLowerCase();
                var matches = query === "" || searchText.includes(query);
                row.hidden = !matches;
                if (matches) {
                    visibleCount += 1;
                }
            });

            if (completedEmpty) {
                completedEmpty.hidden = visibleCount > 0;
            }
        });
    }

    var sendModal = document.getElementById("qaSendWorkModal");
    if (!sendModal) {
        return;
    }

    var departmentSelect = document.getElementById("qaSendDepartment");

    sendModal.addEventListener("show.bs.modal", function (event) {
        var trigger = event.relatedTarget;
        if (!trigger) {
            return;
        }

        var invoiceId = trigger.dataset.invoice || "";
        document.getElementById("qaSendInvoiceId").value = invoiceId;
        document.getElementById("qaSendInvoiceLabel").textContent = invoiceId;
        departmentSelect.value = "";
    });
});
