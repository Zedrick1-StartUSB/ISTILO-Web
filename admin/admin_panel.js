document.addEventListener("DOMContentLoaded", function () {
    document.querySelectorAll("[data-open-admin-modal]").forEach(function (button) {
        var dialogId = button.getAttribute("data-open-admin-modal");
        var dialog = dialogId ? document.getElementById(dialogId) : null;
        if (!dialog || typeof dialog.showModal !== "function") {
            return;
        }

        button.addEventListener("click", function () {
            if (!dialog.open) {
                dialog.showModal();
            }
        });
    });

    var invoiceEditDialog = document.getElementById("admin-invoice-edit-dialog");
    var invoiceEditForm = document.getElementById("admin-invoice-update-form");
    var invoiceDeleteId = document.getElementById("delete-invoice-id");
    var invoiceEditImage = document.getElementById("edit-reference-image");
    var invoiceEditImageName = document.getElementById("edit-reference-image-name");
    var currentInvoiceImageName = "Choose an image to upload";

    document.addEventListener("click", function (event) {
        var button = event.target instanceof Element
            ? event.target.closest("[data-edit-invoice]")
            : null;
        if (!button || !invoiceEditDialog || typeof invoiceEditDialog.showModal !== "function") {
            return;
        }

        var invoiceDetails;
        try {
            invoiceDetails = JSON.parse(button.getAttribute("data-invoice-details") || "{}");
        } catch (error) {
            console.error("Unable to read invoice details for editing.", error);
            return;
        }

        if (!invoiceEditForm || !invoiceDeleteId) {
            return;
        }

        invoiceEditForm.reset();
        var fields = {
            invoice_id: "edit-invoice-id",
            customer_name: "edit-customer-name",
            contact_number: "edit-customer-number",
            customer_address: "edit-shipping-address",
            landmarks: "edit-landmarks",
            services: "edit-product-service",
            quantity: "edit-quantity",
            price: "edit-total-price",
            completion_date: "edit-due-date",
            notes: "edit-job-notes",
        };
        Object.keys(fields).forEach(function (name) {
            var input = document.getElementById(fields[name]);
            if (input) {
                input.value = invoiceDetails[name] === null || typeof invoiceDetails[name] === "undefined"
                    ? ""
                    : String(invoiceDetails[name]);
            }
        });

        var invoiceId = String(invoiceDetails.invoice_id || "");
        invoiceDeleteId.value = invoiceId;
        var invoiceIdLabel = invoiceEditDialog.querySelector("[data-edit-invoice-id-label]");
        if (invoiceIdLabel) {
            invoiceIdLabel.textContent = invoiceId;
        }
        if (invoiceEditImage) {
            invoiceEditImage.value = "";
        }
        var fileName = String(invoiceDetails.file || "");
        currentInvoiceImageName = fileName
            ? "Current image: " + fileName
            : "Choose an image to upload";
        if (invoiceEditImageName) {
            invoiceEditImageName.textContent = currentInvoiceImageName;
        }

        if (!invoiceEditDialog.open) {
            invoiceEditDialog.showModal();
        }
    });

    if (invoiceEditImage) {
        invoiceEditImage.addEventListener("change", function () {
            if (invoiceEditImage.files && invoiceEditImage.files.length) {
                if (invoiceEditImageName) {
                    invoiceEditImageName.textContent = invoiceEditImage.files[0].name;
                }
            } else if (invoiceEditImageName) {
                invoiceEditImageName.textContent = currentInvoiceImageName;
            }
        });
    }

    var invoiceDeleteForm = document.getElementById("admin-invoice-delete-form");
    if (invoiceDeleteForm) {
        invoiceDeleteForm.addEventListener("submit", function (event) {
            var invoiceId = invoiceDeleteId ? invoiceDeleteId.value : "";
            if (!window.confirm("Delete invoice #" + invoiceId + "? This cannot be undone.")) {
                event.preventDefault();
            }
        });
    }

    var invoiceDetailsDialog = document.getElementById("invoice-details-dialog");
    document.addEventListener("click", function (event) {
        var button = event.target instanceof Element
            ? event.target.closest("[data-view-invoice]")
            : null;
        if (!invoiceDetailsDialog || typeof invoiceDetailsDialog.showModal !== "function") {
            return;
        }
        if (!button) {
            return;
        }

        var invoiceDetails;
        try {
            invoiceDetails = JSON.parse(button.getAttribute("data-invoice-details") || "{}");
        } catch (error) {
            console.error("Unable to read invoice details.", error);
            return;
        }

        invoiceDetailsDialog.querySelectorAll("[data-invoice-detail]").forEach(function (field) {
            var name = field.getAttribute("data-invoice-detail");
            var value = invoiceDetails[name];
            if (value === null || typeof value === "undefined" || value === "") {
                value = "—";
            }

            if (name === "price" && Number.isFinite(Number(value))) {
                value = new Intl.NumberFormat("en-PH", {
                    style: "currency",
                    currency: "PHP",
                }).format(Number(value));
            }

            field.textContent = String(value);
        });

        var completeInvoiceInput = document.getElementById("complete-project-invoice-id");
        if (completeInvoiceInput) {
            completeInvoiceInput.value = String(invoiceDetails.invoice_id || "");
        }

        var completeProjectButton = invoiceDetailsDialog.querySelector("[data-complete-project-form] button[type='submit']");
        if (completeProjectButton) {
            var allDepartmentsPassed = button.getAttribute("data-all-departments-passed") === "true"
                || invoiceDetails.all_departments_passed === true;
            completeProjectButton.disabled = !allDepartmentsPassed;
            completeProjectButton.title = allDepartmentsPassed
                ? "All four departments have passed this project."
                : "All four departments must pass this project before it can be completed.";
        }

        if (!invoiceDetailsDialog.open) {
            invoiceDetailsDialog.showModal();
        }
    });

    document.querySelectorAll("[data-complete-project-form]").forEach(function (form) {
        form.addEventListener("submit", function (event) {
            var invoiceInput = form.querySelector("[name='complete-project']");
            var invoiceId = invoiceInput ? invoiceInput.value : "";
            if (!window.confirm("Mark invoice #" + invoiceId + " as completed and move it to Completed Projects?")) {
                event.preventDefault();
            }
        });
    });

    document.querySelectorAll("[data-close-admin-modal]").forEach(function (button) {
        var dialog = button.closest("dialog");
        if (!dialog || typeof dialog.close !== "function") {
            return;
        }

        button.addEventListener("click", function () {
            if (dialog.open) {
                dialog.close();
            }
        });
    });

    document.querySelectorAll("#reference-image").forEach(function (input) {
        var uploadLabel = input.closest(".upload-area");
        var uploadName = uploadLabel ? uploadLabel.querySelector("strong") : null;
        if (!uploadName) {
            return;
        }

        var defaultUploadName = uploadName.textContent;
        input.addEventListener("change", function () {
            uploadName.textContent = input.files && input.files.length
                ? input.files[0].name
                : defaultUploadName;
        });

        var form = input.closest("form");
        if (form) {
            form.addEventListener("reset", function () {
                window.setTimeout(function () {
                    uploadName.textContent = defaultUploadName;
                }, 0);
            });
        }
    });
});
