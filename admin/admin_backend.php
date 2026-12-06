<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!isset($_SESSION["role"]) || $_SESSION["role"] !== "admin") {
    http_response_code(403);
    exit("Forbidden");
}

require_once __DIR__ . DIRECTORY_SEPARATOR . ".." . DIRECTORY_SEPARATOR . "dbconn.php";
require_once __DIR__ . DIRECTORY_SEPARATOR . ".." . DIRECTORY_SEPARATOR . "invoice_transfer.php";

function getInvoiceTableColumns(mysqli $conn, string $tableName): array
{
    if (!in_array($tableName, ["admin_invoices", "invoices"], true)) {
        throw new mysqli_sql_exception("Unsupported invoice table.");
    }

    $result = $conn->query("SHOW COLUMNS FROM `" . $tableName . "`");
    if ($result === false) {
        throw new mysqli_sql_exception($conn->error);
    }

    $columns = [];
    while ($column = $result->fetch_assoc()) {
        $columns[] = $column;
    }
    return $columns;
}

function getInvoiceIdentifierColumn(array $columns): string
{
    $primaryKeyColumn = "";
    foreach ($columns as $column) {
        if ($column["Field"] === "invoice_id") {
            return "invoice_id";
        }
        if ($column["Field"] === "id") {
            $primaryKeyColumn = "id";
        } elseif ($primaryKeyColumn === "" && $column["Key"] === "PRI") {
            $primaryKeyColumn = (string) $column["Field"];
        }
    }
    return $primaryKeyColumn;
}

function removeAdminInvoiceReferenceImage(string $fileName): void
{
    if (!preg_match('/\A[a-f0-9]{32}\.(?:jpg|png)\z/', $fileName)) {
        return;
    }

    $filePath = __DIR__ . DIRECTORY_SEPARATOR . "uploads" . DIRECTORY_SEPARATOR . $fileName;
    if (is_file($filePath) && !unlink($filePath)) {
        error_log("Unable to remove admin invoice reference image: " . $fileName);
    }
}

$invoice_error = "";
$invoice_success = "";
$invoice_load_error = "";
$invoice_action_error = "";
$invoice_action_success = "";
$completed_project_load_error = "";
$completed_projects_sql = false;
$to_ship_load_error = "";
$to_ship_sql = false;
$show_invoice_logs = isset($_GET["view"]) && is_string($_GET["view"]) && $_GET["view"] === "logs";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update-invoice"])) {
    $invoiceId = is_string($_POST["update-invoice"]) ? trim($_POST["update-invoice"]) : "";
    $customerName = is_string($_POST["customer_name"] ?? null) ? trim($_POST["customer_name"]) : "";
    $contactNumber = is_string($_POST["customer_number"] ?? null) ? trim($_POST["customer_number"]) : "";
    $customerAddress = is_string($_POST["shipping_address"] ?? null) ? trim($_POST["shipping_address"]) : "";
    $landmarks = is_string($_POST["landmarks"] ?? null) ? trim($_POST["landmarks"]) : "";
    $services = is_string($_POST["product-service"] ?? null) ? trim($_POST["product-service"]) : "";
    $quantityInput = is_string($_POST["quantity"] ?? null) ? trim($_POST["quantity"]) : "";
    $priceInput = is_string($_POST["total-price"] ?? null) ? trim($_POST["total-price"]) : "";
    $completionDate = is_string($_POST["due_date"] ?? null) ? trim($_POST["due_date"]) : "";
    $notes = is_string($_POST["notes"] ?? null) ? trim($_POST["notes"]) : "";
    $quantity = filter_var($quantityInput, FILTER_VALIDATE_INT, [
        "options" => ["min_range" => 1],
    ]);
    $completionDateValue = DateTime::createFromFormat("!Y-m-d", $completionDate);
    $validDate = $completionDateValue !== false && $completionDateValue->format("Y-m-d") === $completionDate;
    $upload = $_FILES["reference_image"] ?? null;
    $hasReferenceUpload = is_array($upload)
        && ($upload["error"] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    $newReferenceFileName = "";
    $newReferenceFilePath = "";

    if (
        $invoiceId === ""
        || $customerName === ""
        || $contactNumber === ""
        || $customerAddress === ""
        || $services === ""
        || $quantity === false
        || !preg_match('/\A\d+(?:\.\d{1,2})?\z/', $priceInput)
        || !$validDate
    ) {
        $invoice_action_error = "Complete all required fields with a valid quantity, amount, and target date.";
    } elseif (
        $hasReferenceUpload
        && (
            !is_array($upload)
            || ($upload["error"] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
            || !isset($upload["size"], $upload["tmp_name"])
            || !is_string($upload["tmp_name"])
            || (int) $upload["size"] > 10 * 1024 * 1024
        )
    ) {
        $invoice_action_error = "The reference image must be a PNG or JPEG no larger than 10 MB.";
    } else {
        if ($hasReferenceUpload) {
            $fileInfo = new finfo(FILEINFO_MIME_TYPE);
            $mimeType = $fileInfo->file($upload["tmp_name"]);
            $allowedMimeTypes = [
                "image/jpeg" => "jpg",
                "image/png" => "png",
            ];

            if (!isset($allowedMimeTypes[$mimeType])) {
                $invoice_action_error = "The reference image must be a PNG or JPEG no larger than 10 MB.";
            } else {
                $uploadDirectory = __DIR__ . DIRECTORY_SEPARATOR . "uploads";
                if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
                    $invoice_action_error = "The reference image could not be stored. Please try again.";
                } else {
                    $newReferenceFileName = bin2hex(random_bytes(16)) . "." . $allowedMimeTypes[$mimeType];
                    $newReferenceFilePath = $uploadDirectory . DIRECTORY_SEPARATOR . $newReferenceFileName;
                    if (!move_uploaded_file($upload["tmp_name"], $newReferenceFilePath)) {
                        $invoice_action_error = "The reference image could not be stored. Please try again.";
                        $newReferenceFileName = "";
                        $newReferenceFilePath = "";
                    }
                }
            }
        }

        if ($invoice_action_error === "") {
            $transactionStarted = false;
            $oldReferenceFileName = "";
            $oldCompletionDate = "";
            try {
                $sourceColumns = getInvoiceTableColumns($conn, "admin_invoices");
                $identifierColumn = getInvoiceIdentifierColumn($sourceColumns);
                if ($identifierColumn === "" || !preg_match('/\A[A-Za-z0-9_]+\z/', $identifierColumn)) {
                    throw new mysqli_sql_exception("No valid invoice identifier column was found.");
                }

                if (!$conn->begin_transaction()) {
                    throw new mysqli_sql_exception($conn->error);
                }
                $transactionStarted = true;

                $lockInvoice = $conn->prepare(
                    "SELECT `file`, `completion_date` FROM `admin_invoices` "
                    . "WHERE `" . $identifierColumn . "` = ? FOR UPDATE"
                );
                if ($lockInvoice === false) {
                    throw new mysqli_sql_exception($conn->error);
                }
                $lockInvoice->bind_param("s", $invoiceId);
                if (!$lockInvoice->execute()) {
                    throw new mysqli_sql_exception($lockInvoice->error);
                }
                $lockInvoice->store_result();
                if ($lockInvoice->num_rows !== 1) {
                    $lockInvoice->close();
                    throw new mysqli_sql_exception("The invoice is no longer available in Admin logs.");
                }
                $lockInvoice->bind_result($oldReferenceFileName, $oldCompletionDate);
                if (!$lockInvoice->fetch()) {
                    $lockInvoice->close();
                    throw new mysqli_sql_exception("The invoice details could not be loaded.");
                }
                $lockInvoice->close();

                if (
                    $completionDate < date("Y-m-d")
                    && $completionDate !== (string) $oldCompletionDate
                ) {
                    throw new mysqli_sql_exception("The target completion date cannot be in the past.");
                }

                $referenceFileName = $newReferenceFileName !== ""
                    ? $newReferenceFileName
                    : (string) $oldReferenceFileName;
                $updateInvoice = $conn->prepare(
                    "UPDATE `admin_invoices` SET `customer_name` = ?, `contact_number` = ?, "
                    . "`customer_address` = ?, `landmarks` = ?, `services` = ?, `quantity` = ?, "
                    . "`price` = ?, `completion_date` = ?, `notes` = ?, `file` = ? "
                    . "WHERE `" . $identifierColumn . "` = ?"
                );
                if ($updateInvoice === false) {
                    throw new mysqli_sql_exception($conn->error);
                }
                $price = (float) $priceInput;
                $updateInvoice->bind_param(
                    "sssssidssss",
                    $customerName,
                    $contactNumber,
                    $customerAddress,
                    $landmarks,
                    $services,
                    $quantity,
                    $price,
                    $completionDate,
                    $notes,
                    $referenceFileName,
                    $invoiceId
                );
                if (!$updateInvoice->execute()) {
                    throw new mysqli_sql_exception($updateInvoice->error);
                }
                $updateInvoice->close();

                if (!$conn->commit()) {
                    throw new mysqli_sql_exception($conn->error);
                }
                $transactionStarted = false;
                if ($newReferenceFileName !== "") {
                    removeAdminInvoiceReferenceImage((string) $oldReferenceFileName);
                }
                $invoice_action_success = "Invoice #" . $invoiceId . " updated successfully.";
            } catch (mysqli_sql_exception $exception) {
                if ($transactionStarted) {
                    try {
                        $conn->rollback();
                    } catch (mysqli_sql_exception $rollbackException) {
                        error_log("Unable to roll back admin invoice update: " . $rollbackException->getMessage());
                    }
                }
                if ($newReferenceFilePath !== "" && is_file($newReferenceFilePath) && !unlink($newReferenceFilePath)) {
                    error_log("Unable to remove unused admin invoice reference image: " . $newReferenceFileName);
                }
                error_log("Unable to update admin invoice: " . $exception->getMessage());
                $invoice_action_error = "Invoice was not updated: " . $exception->getMessage();
            }
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete-invoice"])) {
    $invoiceId = is_string($_POST["delete-invoice"]) ? trim($_POST["delete-invoice"]) : "";

    if ($invoiceId === "") {
        $invoice_action_error = "The invoice could not be identified.";
    } else {
        $transactionStarted = false;
        $referenceFileName = "";
        try {
            $sourceColumns = getInvoiceTableColumns($conn, "admin_invoices");
            $identifierColumn = getInvoiceIdentifierColumn($sourceColumns);
            if ($identifierColumn === "" || !preg_match('/\A[A-Za-z0-9_]+\z/', $identifierColumn)) {
                throw new mysqli_sql_exception("No valid invoice identifier column was found.");
            }

            if (!$conn->begin_transaction()) {
                throw new mysqli_sql_exception($conn->error);
            }
            $transactionStarted = true;

            $lockInvoice = $conn->prepare(
                "SELECT `file` FROM `admin_invoices` WHERE `" . $identifierColumn . "` = ? FOR UPDATE"
            );
            if ($lockInvoice === false) {
                throw new mysqli_sql_exception($conn->error);
            }
            $lockInvoice->bind_param("s", $invoiceId);
            if (!$lockInvoice->execute()) {
                throw new mysqli_sql_exception($lockInvoice->error);
            }
            $lockInvoice->store_result();
            if ($lockInvoice->num_rows !== 1) {
                $lockInvoice->close();
                throw new mysqli_sql_exception("The invoice is no longer available in Admin logs.");
            }
            $lockInvoice->bind_result($referenceFileName);
            if (!$lockInvoice->fetch()) {
                $lockInvoice->close();
                throw new mysqli_sql_exception("The invoice details could not be loaded.");
            }
            $lockInvoice->close();

            $deleteInvoice = $conn->prepare(
                "DELETE FROM `admin_invoices` WHERE `" . $identifierColumn . "` = ?"
            );
            if ($deleteInvoice === false) {
                throw new mysqli_sql_exception($conn->error);
            }
            $deleteInvoice->bind_param("s", $invoiceId);
            if (!$deleteInvoice->execute()) {
                throw new mysqli_sql_exception($deleteInvoice->error);
            }
            if ($deleteInvoice->affected_rows !== 1) {
                $deleteInvoice->close();
                throw new mysqli_sql_exception("The invoice could not be removed from Admin logs.");
            }
            $deleteInvoice->close();

            if (!$conn->commit()) {
                throw new mysqli_sql_exception($conn->error);
            }
            $transactionStarted = false;
            removeAdminInvoiceReferenceImage((string) $referenceFileName);
            $invoice_action_success = "Invoice #" . $invoiceId . " deleted successfully.";
        } catch (mysqli_sql_exception $exception) {
            if ($transactionStarted) {
                try {
                    $conn->rollback();
                } catch (mysqli_sql_exception $rollbackException) {
                    error_log("Unable to roll back admin invoice deletion: " . $rollbackException->getMessage());
                }
            }
            error_log("Unable to delete admin invoice: " . $exception->getMessage());
            $invoice_action_error = "Invoice was not deleted: " . $exception->getMessage();
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["complete-project"])) {
    $invoiceId = is_string($_POST["complete-project"]) ? trim($_POST["complete-project"]) : "";

    if ($invoiceId === "") {
        $invoice_action_error = "The invoice could not be identified.";
    } else {
        $transactionStarted = false;
        try {
            if (!$conn->begin_transaction()) {
                throw new mysqli_sql_exception($conn->error);
            }
            $transactionStarted = true;

            $lockInvoice = $conn->prepare(
                "SELECT `pass_admin`, `pass_layout`, `pass_production`, `pass_qa` "
                . "FROM `invoices` WHERE `invoice_id` = ? FOR UPDATE"
            );
            if ($lockInvoice === false) {
                throw new mysqli_sql_exception($conn->error);
            }
            $lockInvoice->bind_param("s", $invoiceId);
            if (!$lockInvoice->execute()) {
                throw new mysqli_sql_exception($lockInvoice->error);
            }
            $lockInvoice->store_result();
            if ($lockInvoice->num_rows !== 1) {
                $lockInvoice->close();
                throw new mysqli_sql_exception("The invoice is no longer available to complete.");
            }
            $lockInvoice->bind_result($passAdmin, $passLayout, $passProduction, $passQa);
            if (!$lockInvoice->fetch()) {
                $lockInvoice->close();
                throw new mysqli_sql_exception("The invoice department statuses could not be read.");
            }
            $lockInvoice->close();

            foreach ([$passAdmin, $passLayout, $passProduction, $passQa] as $departmentStatus) {
                if (strtoupper(trim((string) $departmentStatus)) !== "PASS") {
                    throw new mysqli_sql_exception("The project cannot be completed until all four departments have passed it.");
                }
            }

            $moveInvoice = $conn->prepare(
                "INSERT INTO `completed_job_orders` "
                . "(`invoice_id`, `customer_name`, `contact_number`, `customer_address`, `landmarks`, "
                . "`services`, `quantity`, `price`, `completion_date`, `notes`, `file`, `pass_admin`, "
                . "`pass_layout`, `pass_production`, `pass_qa`) "
                . "SELECT `invoice_id`, `customer_name`, `contact_number`, `customer_address`, `landmarks`, "
                . "`services`, `quantity`, `price`, `completion_date`, `notes`, `file`, `pass_admin`, "
                . "`pass_layout`, `pass_production`, `pass_qa` "
                . "FROM `invoices` WHERE `invoice_id` = ?"
            );
            if ($moveInvoice === false) {
                throw new mysqli_sql_exception($conn->error);
            }
            $moveInvoice->bind_param("s", $invoiceId);
            if (!$moveInvoice->execute()) {
                throw new mysqli_sql_exception($moveInvoice->error);
            }
            if ($moveInvoice->affected_rows !== 1) {
                $moveInvoice->close();
                throw new mysqli_sql_exception("The invoice could not be copied to completed projects.");
            }
            $moveInvoice->close();

            $removeInvoice = $conn->prepare(
                "DELETE FROM `invoices` WHERE `invoice_id` = ?"
            );
            if ($removeInvoice === false) {
                throw new mysqli_sql_exception($conn->error);
            }
            $removeInvoice->bind_param("s", $invoiceId);
            if (!$removeInvoice->execute()) {
                throw new mysqli_sql_exception($removeInvoice->error);
            }
            if ($removeInvoice->affected_rows !== 1) {
                $removeInvoice->close();
                throw new mysqli_sql_exception("The invoice could not be removed from active invoices.");
            }
            $removeInvoice->close();

            if (!$conn->commit()) {
                throw new mysqli_sql_exception($conn->error);
            }
            $transactionStarted = false;
            $invoice_action_success = "Project #" . $invoiceId . " marked as completed and moved to Completed Projects.";
        } catch (mysqli_sql_exception $exception) {
            if ($transactionStarted) {
                try {
                    $conn->rollback();
                } catch (mysqli_sql_exception $rollbackException) {
                    error_log("Unable to roll back project completion: " . $rollbackException->getMessage());
                }
            }
            error_log("Unable to complete Admin invoice: " . $exception->getMessage());
            $invoice_action_error = "Project was not completed: " . $exception->getMessage();
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["send-to"])) {
    $invoiceId = trim((string) $_POST["send-to"]);
    $department = strtolower(trim((string) ($_POST["department"] ?? "")));
    $departments = [
        "layout" => ["name" => "Layout", "table" => "layout_artist_incoming"],
        "production" => ["name" => "Production", "table" => "production_incoming"],
        "qa" => ["name" => "QA", "table" => "qa_incoming"],
    ];

    if (!isset($departments[$department])) {
        $invoice_action_error = "Choose a valid department. The invoice remains in Admin.";
    } elseif ($invoiceId === "") {
        $invoice_action_error = "The invoice could not be identified.";
    } else {
        $transactionStarted = false;
        try {
            $sourceColumns = getInvoiceTableColumns($conn, "admin_invoices");
            $destinationColumns = getInvoiceTableColumns($conn, "invoices");
            $sourceDefinition = [];
            $destinationDefinition = [];

            foreach ($sourceColumns as $column) {
                $field = (string) $column["Field"];
                $sourceDefinition[$field] = [$column["Type"], $column["Null"], $column["Default"], $column["Extra"]];
            }
            foreach ($destinationColumns as $column) {
                $field = (string) $column["Field"];
                $destinationDefinition[$field] = [$column["Type"], $column["Null"], $column["Default"], $column["Extra"]];
            }

            $passColumns = ["pass_admin", "pass_layout", "pass_production", "pass_qa"];
            $transferFields = [];
            foreach ($sourceDefinition as $field => $definition) {
                if (in_array($field, $passColumns, true)) {
                    continue;
                }
                if (
                    !isset($destinationDefinition[$field])
                    || $destinationDefinition[$field] !== $definition
                ) {
                    throw new mysqli_sql_exception("The `invoices` and `admin_invoices` table structures do not match.");
                }
                $transferFields[] = $field;
            }
            foreach ($destinationDefinition as $field => $definition) {
                if (!in_array($field, $passColumns, true) && !isset($sourceDefinition[$field])) {
                    throw new mysqli_sql_exception("The `invoices` and `admin_invoices` table structures do not match.");
                }
            }
            foreach ($passColumns as $passColumn) {
                if (!isset($destinationDefinition[$passColumn])) {
                    throw new mysqli_sql_exception("The `invoices` table is missing the `" . $passColumn . "` column.");
                }
            }

            $identifierColumn = getInvoiceIdentifierColumn($sourceColumns);
            if ($identifierColumn === "" || !preg_match('/\A[A-Za-z0-9_]+\z/', $identifierColumn)) {
                throw new mysqli_sql_exception("No valid invoice identifier column was found.");
            }

            foreach ($transferFields as $field) {
                if (!preg_match('/\A[A-Za-z0-9_]+\z/', $field)) {
                    throw new mysqli_sql_exception("An invoice column name is invalid.");
                }
            }

            if (!$conn->begin_transaction()) {
                throw new mysqli_sql_exception($conn->error);
            }
            $transactionStarted = true;

            $lockInvoice = $conn->prepare(
                "SELECT 1 FROM `admin_invoices` WHERE `" . $identifierColumn . "` = ? FOR UPDATE"
            );
            if ($lockInvoice === false) {
                throw new mysqli_sql_exception($conn->error);
            }
            $lockInvoice->bind_param("s", $invoiceId);
            if (!$lockInvoice->execute()) {
                throw new mysqli_sql_exception($lockInvoice->error);
            }
            $lockInvoice->store_result();
            if ($lockInvoice->num_rows !== 1) {
                $lockInvoice->close();
                throw new mysqli_sql_exception("The invoice is no longer available in Admin.");
            }
            $lockInvoice->close();

            $invoiceCopied = copyInvoiceRecordIfMissing(
                $conn,
                "admin_invoices",
                "invoices",
                $identifierColumn,
                $invoiceId,
                $transferFields,
                [
                    "pass_admin" => "PASS",
                    "pass_layout" => "",
                    "pass_production" => "",
                    "pass_qa" => "",
                ]
            );
            if (!$invoiceCopied) {
                $markAdminPassed = $conn->prepare(
                    "UPDATE `invoices` SET `pass_admin` = 'PASS' WHERE `" . $identifierColumn . "` = ?"
                );
                if ($markAdminPassed === false) {
                    throw new mysqli_sql_exception($conn->error);
                }
                $markAdminPassed->bind_param("s", $invoiceId);
                if (!$markAdminPassed->execute()) {
                    throw new mysqli_sql_exception($markAdminPassed->error);
                }
                $markAdminPassed->close();
            }

            switch ($department) {
                case "layout":
                case "qa":
                    $destinationTable = $departments[$department]["table"];
                    $addDepartmentIncoming = $conn->prepare(
                        "INSERT INTO `" . $destinationTable . "` (`invoice_id`) VALUES (?)"
                    );
                    if ($addDepartmentIncoming === false) {
                        throw new mysqli_sql_exception($conn->error);
                    }
                    $addDepartmentIncoming->bind_param("s", $invoiceId);
                    if (!$addDepartmentIncoming->execute()) {
                        throw new mysqli_sql_exception($addDepartmentIncoming->error);
                    }
                    if ($addDepartmentIncoming->affected_rows !== 1) {
                        $addDepartmentIncoming->close();
                        throw new mysqli_sql_exception(
                            "The invoice was not added to " . $departments[$department]["name"] . " incoming."
                        );
                    }
                    $addDepartmentIncoming->close();
                    break;
                case "production":
                    $addProductionIncoming = $conn->prepare(
                        "INSERT INTO `" . $departments[$department]["table"] . "` (`invoice_id`, `file`) VALUES (?, '')"
                    );
                    if ($addProductionIncoming === false) {
                        throw new mysqli_sql_exception($conn->error);
                    }
                    $addProductionIncoming->bind_param("s", $invoiceId);
                    if (!$addProductionIncoming->execute()) {
                        throw new mysqli_sql_exception($addProductionIncoming->error);
                    }
                    if ($addProductionIncoming->affected_rows !== 1) {
                        $addProductionIncoming->close();
                        throw new mysqli_sql_exception("The invoice was not added to Production incoming.");
                    }
                    $addProductionIncoming->close();
                    break;
                default:
                    throw new mysqli_sql_exception("The selected department has no incoming table.");
            }

            $removeAdminInvoice = $conn->prepare(
                "DELETE FROM `admin_invoices` WHERE `" . $identifierColumn . "` = ?"
            );
            if ($removeAdminInvoice === false) {
                throw new mysqli_sql_exception($conn->error);
            }
            $removeAdminInvoice->bind_param("s", $invoiceId);
            if (!$removeAdminInvoice->execute()) {
                throw new mysqli_sql_exception($removeAdminInvoice->error);
            }
            if ($removeAdminInvoice->affected_rows !== 1) {
                $removeAdminInvoice->close();
                throw new mysqli_sql_exception("The invoice could not be removed from Admin.");
            }
            $removeAdminInvoice->close();

            if (!$conn->commit()) {
                throw new mysqli_sql_exception($conn->error);
            }
            $transactionStarted = false;
            $invoice_action_success = "Invoice sent to " . $departments[$department]["name"] . " and removed from Admin logs.";
        } catch (mysqli_sql_exception $exception) {
            if ($transactionStarted) {
                try {
                    $conn->rollback();
                } catch (mysqli_sql_exception $rollbackException) {
                    error_log("Unable to roll back invoice transfer: " . $rollbackException->getMessage());
                }
            }
            error_log("Unable to transfer admin invoice: " . $exception->getMessage());
            $invoice_action_error = "Invoice was not sent: " . $exception->getMessage();
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["create-invoice"])) {
    $customerName = trim((string) ($_POST["customer_name"] ?? ""));
    $contactNumber = trim((string) ($_POST["customer_number"] ?? ""));
    $customerAddress = trim((string) ($_POST["shipping_address"] ?? ""));
    $landmarks = trim((string) ($_POST["landmarks"] ?? ""));
    $services = trim((string) ($_POST["product-service"] ?? ""));
    $quantityInput = trim((string) ($_POST["quantity"] ?? ""));
    $priceInput = trim((string) ($_POST["total-price"] ?? ""));
    $completionDate = trim((string) ($_POST["due_date"] ?? ""));
    $notes = trim((string) ($_POST["notes"] ?? ""));

    $quantity = filter_var($quantityInput, FILTER_VALIDATE_INT, [
        "options" => ["min_range" => 1],
    ]);
    $completionDateValue = DateTime::createFromFormat("!Y-m-d", $completionDate);
    $validDate = $completionDateValue !== false && $completionDateValue->format("Y-m-d") === $completionDate;
    $notPastDate = $validDate && $completionDate >= date("Y-m-d");

    if (
        $customerName === ""
        || $contactNumber === ""
        || $customerAddress === ""
        || $services === ""
        || $quantity === false
        || !preg_match('/\A\d+(?:\.\d{1,2})?\z/', $priceInput)
        || !$notPastDate
    ) {
        $invoice_error = $validDate && !$notPastDate
            ? "The target completion date cannot be in the past."
            : "Complete all required fields with a valid quantity, amount, and target date.";
    } else {
        $referenceFileName = "";
        $referenceFilePath = "";
        $upload = $_FILES["reference_image"] ?? null;

        if ($upload !== null && $upload["error"] !== UPLOAD_ERR_NO_FILE) {
            if ($upload["error"] !== UPLOAD_ERR_OK || $upload["size"] > 10 * 1024 * 1024) {
                $invoice_error = "The reference image must be a PNG or JPEG no larger than 10 MB.";
            } else {
                $fileInfo = new finfo(FILEINFO_MIME_TYPE);
                $mimeType = $fileInfo->file($upload["tmp_name"]);
                $allowedMimeTypes = [
                    "image/jpeg" => "jpg",
                    "image/png" => "png",
                ];

                if (!isset($allowedMimeTypes[$mimeType])) {
                    $invoice_error = "The reference image must be a PNG or JPEG no larger than 10 MB.";
                } else {
                    $uploadDirectory = __DIR__ . DIRECTORY_SEPARATOR . "uploads";
                    if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
                        $invoice_error = "The reference image could not be stored. Please try again.";
                    } else {
                        $referenceFileName = bin2hex(random_bytes(16)) . "." . $allowedMimeTypes[$mimeType];
                        $referenceFilePath = $uploadDirectory . DIRECTORY_SEPARATOR . $referenceFileName;

                        if (!move_uploaded_file($upload["tmp_name"], $referenceFilePath)) {
                            $invoice_error = "The reference image could not be stored. Please try again.";
                            $referenceFileName = "";
                            $referenceFilePath = "";
                        }
                    }
                }
            }
        }

        if ($invoice_error === "") {
            $transactionStarted = false;
            try {
                $conn->begin_transaction();
                $transactionStarted = true;
                $insertInvoice = $conn->prepare(
                    "INSERT INTO `admin_invoices` "
                    . "(`customer_name`, `contact_number`, `customer_address`, `landmarks`, `services`, "
                    . "`quantity`, `price`, `completion_date`, `notes`, `file`) "
                    . "VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );
                if ($insertInvoice === false) {
                    throw new mysqli_sql_exception($conn->error);
                }
                $price = (float) $priceInput;
                $insertInvoice->bind_param(
                    "sssssidsss",
                    $customerName,
                    $contactNumber,
                    $customerAddress,
                    $landmarks,
                    $services,
                    $quantity,
                    $price,
                    $completionDate,
                    $notes,
                    $referenceFileName
                );
                if (!$insertInvoice->execute()) {
                    throw new mysqli_sql_exception($insertInvoice->error);
                }
                $insertInvoice->close();
                if (!$conn->commit()) {
                    throw new mysqli_sql_exception($conn->error);
                }
                $transactionStarted = false;
                $invoice_success = "Invoice created successfully.";
            } catch (mysqli_sql_exception $exception) {
                if ($transactionStarted) {
                    try {
                        $conn->rollback();
                    } catch (mysqli_sql_exception $rollbackException) {
                        error_log("Unable to roll back admin invoice transaction: " . $rollbackException->getMessage());
                    }
                }
                if ($referenceFilePath !== "" && is_file($referenceFilePath)) {
                    unlink($referenceFilePath);
                }
                error_log("Unable to create admin invoice: " . $exception->getMessage());
                $invoice_error = "The invoice could not be saved. Please check the database and try again.";
            }
        }
    }
}

$select_invoice_sql = false;
try {
    $invoiceColumns = $conn->query("SHOW COLUMNS FROM `admin_invoices`");
    if ($invoiceColumns === false) {
        $invoice_load_error = "Invoice records could not be loaded: " . $conn->error;
    } else {
        $availableColumns = [];
        $primaryKeyColumn = "";
        while ($column = $invoiceColumns->fetch_assoc()) {
            $columnName = (string) $column["Field"];
            $availableColumns[$columnName] = true;
            if ($primaryKeyColumn === "" && $column["Key"] === "PRI") {
                $primaryKeyColumn = $columnName;
            }
        }

        if (isset($availableColumns["invoice_id"])) {
            $invoiceIdColumn = "invoice_id";
        } elseif (isset($availableColumns["id"])) {
            $invoiceIdColumn = "id";
        } else {
            $invoiceIdColumn = $primaryKeyColumn;
        }

        if ($invoiceIdColumn === "") {
            $invoice_load_error = "Invoice records could not be loaded: the table has no primary key to identify invoices.";
        } elseif (!preg_match('/\A[A-Za-z0-9_]+\z/', $invoiceIdColumn)) {
            $invoice_load_error = "Invoice records could not be loaded: the invoice identifier column name is invalid.";
        } else {
            $invoiceIdSelection = $invoiceIdColumn === "invoice_id"
                ? ""
                : ", `" . $invoiceIdColumn . "` AS `invoice_id`";
            $select_invoice_sql = $conn->query(
                "SELECT *" . $invoiceIdSelection
                . " FROM `admin_invoices` ORDER BY `" . $invoiceIdColumn . "` DESC"
            );
        }
    }
} catch (mysqli_sql_exception $exception) {
    error_log("Unable to load admin invoices: " . $exception->getMessage());
    $invoice_load_error = "Invoice records could not be loaded: " . $exception->getMessage();
}
if ($select_invoice_sql === false && $invoice_load_error === "") {
    error_log("Unable to load admin invoices: " . $conn->error);
    $invoice_load_error = "Invoice records could not be loaded: " . $conn->error;
}

try {
    $completed_projects_sql = $conn->query(
        "SELECT `invoice_id`, `customer_name`, `services`, `completion_date`, `price` "
        . "FROM `completed_job_orders` ORDER BY `invoice_id` ASC"
    );
    if ($completed_projects_sql === false) {
        $completed_project_load_error = "Completed projects could not be loaded: " . $conn->error;
    }
} catch (mysqli_sql_exception $exception) {
    error_log("Unable to load completed projects for Admin: " . $exception->getMessage());
    $completed_project_load_error = "Completed projects could not be loaded.";
}

try {
    $to_ship_sql = $conn->query(
        "SELECT `invoice_id`, `customer_name`, `contact_number`, `customer_address`, `landmarks`, "
        . "`services`, `quantity`, `price`, `completion_date`, `notes`, `file`, "
        . "`pass_admin`, `pass_layout`, `pass_production`, `pass_qa` "
        . "FROM `invoices` ORDER BY `invoice_id` ASC"
    );
    if ($to_ship_sql === false) {
        $to_ship_load_error = "Invoices to ship could not be loaded: " . $conn->error;
    }
} catch (mysqli_sql_exception $exception) {
    error_log("Unable to load invoices to ship for Admin: " . $exception->getMessage());
    $to_ship_load_error = "Invoices to ship could not be loaded.";
}

?>
