document.addEventListener("DOMContentLoaded", function () {
    var incomingRows = document.getElementById("layout-incoming-rows");
    if (incomingRows && window.fetch) {
        var incomingRequestPending = false;

        function refreshIncomingRows() {
            if (document.hidden || incomingRequestPending) {
                return;
            }

            incomingRequestPending = true;
            fetch("layout_live.php", {
                cache: "no-store",
                credentials: "same-origin",
                headers: { "Accept": "application/json" }
            })
                .then(function (response) {
                    if (!response.ok) {
                        throw new Error("Unable to refresh incoming Layout invoices.");
                    }
                    return response.json();
                })
                .then(function (data) {
                    var rows = Array.isArray(data.rows) ? data.rows : [];
                    var error = typeof data.error === "string" ? data.error : "";
                    var nextKeys = rows.map(function (row) {
                        return String(row.layout_id || "") + ":" + String(row.invoice_id || "");
                    });
                    var currentKeys = Array.prototype.map.call(
                        incomingRows.querySelectorAll("tr[data-live-key]"),
                        function (row) { return row.getAttribute("data-live-key") || ""; }
                    );

                    if (error === (incomingRows.getAttribute("data-live-error") || "")
                        && JSON.stringify(nextKeys) === JSON.stringify(currentKeys)) {
                        return;
                    }

                    var fragment = document.createDocumentFragment();
                    if (error) {
                        var errorRow = document.createElement("tr");
                        var errorCell = document.createElement("td");
                        errorCell.colSpan = 6;
                        errorCell.textContent = error;
                        errorRow.appendChild(errorCell);
                        fragment.appendChild(errorRow);
                    } else if (rows.length === 0) {
                        var emptyRow = document.createElement("tr");
                        var emptyCell = document.createElement("td");
                        emptyCell.colSpan = 6;
                        emptyCell.textContent = "No incoming invoices found.";
                        emptyRow.appendChild(emptyCell);
                        fragment.appendChild(emptyRow);
                    } else {
                        rows.forEach(function (row) {
                            var tableRow = document.createElement("tr");
                            tableRow.setAttribute("data-live-key", String(row.layout_id || "") + ":" + String(row.invoice_id || ""));
                            [row.invoice_id, row.customer_name, row.services, row.quantity, row.completion_date].forEach(function (value) {
                                var cell = document.createElement("td");
                                cell.textContent = value === null || typeof value === "undefined" ? "" : String(value);
                                tableRow.appendChild(cell);
                            });

                            var actionCell = document.createElement("td");
                            var form = document.createElement("form");
                            form.method = "post";
                            var acceptButton = document.createElement("button");
                            acceptButton.className = "btn btn-success";
                            acceptButton.type = "submit";
                            acceptButton.name = "accept";
                            acceptButton.value = row.layout_id === null || typeof row.layout_id === "undefined" ? "" : String(row.layout_id);
                            acceptButton.textContent = "Accept Work";
                            form.appendChild(acceptButton);
                            actionCell.appendChild(form);
                            tableRow.appendChild(actionCell);
                            fragment.appendChild(tableRow);
                        });
                    }

                    incomingRows.replaceChildren(fragment);
                    incomingRows.setAttribute("data-live-error", error);
                })
                .catch(function (error) {
                    console.error(error);
                })
                .finally(function () {
                    incomingRequestPending = false;
                });
        }

        window.setInterval(refreshIncomingRows, 5000);
        refreshIncomingRows();
    }

    var viewModal = document.getElementById("viewWorkModal");
    if (viewModal) {
        viewModal.addEventListener("show.bs.modal", function (event) {
            var trigger = event.relatedTarget;
            if (!trigger) {
                return;
            }

            var details = {
                invoice: trigger.dataset.invoice || "",
                customer: trigger.dataset.customer || "",
                service: trigger.dataset.service || "",
                quantity: trigger.dataset.quantity || "",
                due: trigger.dataset.due || "",
                notes: trigger.dataset.notes || ""
            };

            Object.keys(details).forEach(function (key) {
                var target = viewModal.querySelector('[data-work-detail="' + key + '"]');
                if (target) {
                    target.textContent = details[key];
                }
            });

            var referenceUrl = trigger.dataset.file || "";
            var referenceSection = document.getElementById("workReferenceSection");
            var referenceEmpty = document.getElementById("workReferenceEmpty");
            var referenceLink = document.getElementById("workReferenceLink");
            var referenceImage = document.getElementById("workReferenceImage");

            if (referenceUrl) {
                referenceLink.href = referenceUrl;
                referenceImage.src = referenceUrl;
                referenceSection.hidden = false;
                referenceEmpty.hidden = true;
            } else {
                referenceImage.removeAttribute("src");
                referenceLink.removeAttribute("href");
                referenceSection.hidden = true;
                referenceEmpty.hidden = false;
            }
        });
    }

    var sendModal = document.getElementById("sendWorkModal");
    if (sendModal) {
        sendModal.addEventListener("show.bs.modal", function (event) {
            var trigger = event.relatedTarget;
            if (!trigger) {
                return;
            }

            var invoiceId = trigger.dataset.invoice || "";
            var invoiceInput = document.getElementById("sendWorkInvoiceId");
            var invoiceLabel = document.getElementById("sendWorkInvoiceLabel");
            invoiceInput.value = invoiceId;
            invoiceLabel.textContent = invoiceId;
        });
    }
});
