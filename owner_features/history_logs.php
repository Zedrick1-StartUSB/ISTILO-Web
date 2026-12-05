<?php
session_start();
require_once __DIR__ . DIRECTORY_SEPARATOR . ".." . DIRECTORY_SEPARATOR . "logout.php";

if (!isset($_SESSION["role"]) || $_SESSION["role"] !== "owner") {
    header("Location: ../Login/html/login.php");
    exit();
}

$owner_data_error = "";
$owner_history_logs = [];
$owner_production_attendance_history = [];
$owner_workers_error = "";
$owner_workers_date = date("Y-m-d");
$owner_workers_modal_should_open = array_key_exists("workers", $_GET);
if ($owner_workers_modal_should_open && array_key_exists("workers_date", $_GET)) {
    $requestedWorkersDate = is_string($_GET["workers_date"]) ? trim($_GET["workers_date"]) : "";
    $requestedWorkersDateValue = DateTime::createFromFormat("!Y-m-d", $requestedWorkersDate);
    if (
        $requestedWorkersDateValue === false
        || $requestedWorkersDateValue->format("Y-m-d") !== $requestedWorkersDate
    ) {
        $owner_workers_error = "Choose a valid date.";
    } else {
        $owner_workers_date = $requestedWorkersDate;
    }
}

try {
    require_once __DIR__ . DIRECTORY_SEPARATOR . "owner_backend.php";
    $owner_history_logs = ownerLoadHistoryLogs($conn);
} catch (mysqli_sql_exception $exception) {
    error_log("Unable to load Owner history logs: " . $exception->getMessage());
    $owner_data_error = "History logs could not be loaded. Check that the history_logs table has been created.";
}

if ($owner_workers_modal_should_open && $owner_workers_error === "") {
    try {
        require_once __DIR__ . DIRECTORY_SEPARATOR . "owner_backend.php";
        $owner_production_attendance_history = ownerLoadProductionAttendanceHistory($conn, $owner_workers_date);
    } catch (mysqli_sql_exception $exception) {
        error_log("Unable to load Owner Production attendance history: " . $exception->getMessage());
        $owner_workers_error = "Production worker history could not be loaded. Check the production attendance history table.";
    }
}

function ownerFormatProductionDateTime($value): string
{
    if ($value === null) {
        return "—";
    }

    $value = trim((string) $value);
    if ($value === "" || $value === "00:00:00" || $value === "0000-00-00 00:00:00") {
        return "—";
    }

    $timestamp = strtotime($value);
    return $timestamp === false ? (string) $value : date("M j, Y g:i A", $timestamp);
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#1E3A5F">
    <title>History Logs | ISTILO @ Nasugbu Enterprises</title>
    <link rel="stylesheet" href="../bootstrap_template/css/bootstrap.min.css">
    <link rel="stylesheet" href="dashboard.css">
    <link rel="stylesheet" href="history_logs.css">
    <link rel="stylesheet" href="../shared_theme.css?v=12">
    <link rel="stylesheet" href="owner_theme.css?v=7">
</head>
<body>
    <div class="dashboard-layout">
        <?php
        $owner_active_page = $owner_workers_modal_should_open ? "production_workers" : "history";
        require __DIR__ . DIRECTORY_SEPARATOR . "owner_sidebar.php";
        ?>

        <main class="main-content">
            <header class="page-header">
                <div>
                    <h1>History logs</h1>
                    <p class="page-subtitle">Review invoice changes and the department status fields that were updated.</p>
                </div>
                <span class="subtle-badge header-badge">Invoice activity</span>
            </header>

            <?php if ($owner_data_error !== ""): ?>
                <p class="alert alert-danger" role="alert"><?= htmlspecialchars($owner_data_error, ENT_QUOTES, "UTF-8") ?></p>
            <?php endif; ?>

            <section class="panel page-panel history-panel" aria-labelledby="history-title">
                <div class="panel-heading page-panel-heading">
                    <div><h2 id="history-title">Invoice history</h2><p>Each row records an insert or update made to an invoice.</p></div>
                    <div class="history-search-control">
                        <label class="visually-hidden" for="historyInvoiceSearch">Search by invoice ID</label>
                        <input class="form-control history-search" id="historyInvoiceSearch" type="search" placeholder="Search by invoice ID" autocomplete="off">
                    </div>
                </div>

                <div class="history-table-wrap">
                    <table class="history-table">
                        <thead>
                            <tr>
                                <th scope="col">Invoice</th>
                                <th scope="col">Customer</th>
                                <th scope="col">Updated department</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($owner_history_logs === []): ?>
                                <tr data-history-empty><td class="history-empty" colspan="3">No history has been recorded yet.</td></tr>
                            <?php else: ?>
                                <?php foreach ($owner_history_logs as $log): ?>
                                    <tr data-history-row data-invoice-id="<?= htmlspecialchars((string) ($log["invoice_id"] ?? ""), ENT_QUOTES, "UTF-8") ?>">
                                        <td>#<?= htmlspecialchars((string) ($log["invoice_id"] ?? "—"), ENT_QUOTES, "UTF-8") ?></td>
                                        <td><?= htmlspecialchars((string) ($log["customer_name"] ?? "—"), ENT_QUOTES, "UTF-8") ?></td>
                                        <td><?= htmlspecialchars((string) ($log["updated_dept"] ?? "—"), ENT_QUOTES, "UTF-8") ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <tr data-history-empty hidden><td class="history-empty" colspan="3">No matching invoice IDs.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
            <footer class="dashboard-footer">ISTILO owner workspace</footer>
        </main>
    </div>
    <div class="modal fade" id="productionWorkersModal" tabindex="-1" aria-labelledby="productionWorkersModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <p class="overline mb-1">PRODUCTION ATTENDANCE</p>
                        <h2 class="modal-title h5 mb-0" id="productionWorkersModalTitle">Production workers</h2>
                    </div>
                    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form class="production-workers-date-filter" method="GET" action="history_logs.php">
                        <input type="hidden" name="workers" value="1">
                        <div>
                            <label class="form-label" for="productionWorkersDate">Search by date</label>
                            <input class="form-control" id="productionWorkersDate" name="workers_date" type="date" value="<?= htmlspecialchars($owner_workers_date, ENT_QUOTES, "UTF-8") ?>" required>
                        </div>
                        <button class="btn btn-primary" type="submit">Search</button>
                    </form>

                    <?php if ($owner_workers_error !== ""): ?>
                        <p class="alert alert-danger mb-0" role="alert"><?= htmlspecialchars($owner_workers_error, ENT_QUOTES, "UTF-8") ?></p>
                    <?php else: ?>
                        <p class="production-workers-date-copy">
                            Attendance records for <?= htmlspecialchars(date("F j, Y", strtotime($owner_workers_date)), ENT_QUOTES, "UTF-8") ?>.
                        </p>
                        <div class="history-table-wrap production-workers-table-wrap">
                            <table class="history-table production-workers-table">
                                <thead>
                                    <tr>
                                        <th scope="col">Employee</th>
                                        <th scope="col">Time in</th>
                                        <th scope="col">Time out</th>
                                        <th scope="col">Hours worked</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($owner_production_attendance_history === []): ?>
                                        <tr>
                                            <td class="history-empty" colspan="4">No attendance records found for this date.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($owner_production_attendance_history as $row): ?>
                                            <?php
                                            $workedSeconds = $row["worked_seconds"];
                                            $workedHours = $workedSeconds === null || !is_numeric($workedSeconds)
                                                ? "—"
                                                : number_format((int) $workedSeconds / 3600, 2) . " h";
                                            ?>
                                            <tr>
                                                <td><?= htmlspecialchars((string) ($row["emp_name"] ?? "—"), ENT_QUOTES, "UTF-8") ?></td>
                                                <td><?= htmlspecialchars(ownerFormatProductionDateTime($row["time_int"] ?? ""), ENT_QUOTES, "UTF-8") ?></td>
                                                <td><?= htmlspecialchars(ownerFormatProductionDateTime($row["time_out"] ?? ""), ENT_QUOTES, "UTF-8") ?></td>
                                                <td><?= htmlspecialchars($workedHours, ENT_QUOTES, "UTF-8") ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
    <script src="../bootstrap_template/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            var search = document.getElementById("historyInvoiceSearch");
            var rows = Array.from(document.querySelectorAll("[data-history-row]"));
            var emptyRow = document.querySelector("[data-history-empty]");
            if (!search) return;

            search.addEventListener("input", function () {
                var invoiceId = search.value.trim().replace(/^#/, "").toLocaleLowerCase();
                var visibleCount = 0;
                rows.forEach(function (row) {
                    var matches = invoiceId === "" || (row.dataset.invoiceId || "").trim().toLocaleLowerCase() === invoiceId;
                    row.hidden = !matches;
                    if (matches) visibleCount += 1;
                });
                if (emptyRow) emptyRow.hidden = visibleCount > 0 || rows.length === 0;
            });
        });
        <?php if ($owner_workers_modal_should_open): ?>
        document.addEventListener("DOMContentLoaded", function () {
            var modal = document.getElementById("productionWorkersModal");
            if (modal) {
                bootstrap.Modal.getOrCreateInstance(modal).show();
            }
        });
        <?php endif; ?>
    </script>
</body>
</html>
