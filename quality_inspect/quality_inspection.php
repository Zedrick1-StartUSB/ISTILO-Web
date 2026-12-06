<?php
session_start();
require_once __DIR__ . DIRECTORY_SEPARATOR . ".." . DIRECTORY_SEPARATOR . "logout.php";

if (!isset($_SESSION["role"]) || $_SESSION["role"] !== "qa") {
    header("Location: ../Login/html/login.php");
    exit();
}

require __DIR__ . DIRECTORY_SEPARATOR . "quality_inspection_backend.php";

$profileName = trim((string) ($_SESSION["fullname"] ?? ""));
if ($profileName === "") {
    $profileName = trim((string) ($_SESSION["username"] ?? "QA Account"));
}
$profileUsername = trim((string) ($_SESSION["username"] ?? ""));
$profileInitials = strtoupper(substr($profileName, 0, 1));
if (preg_match('/\s+(\S)/', $profileName, $profileMatches) === 1) {
    $profileInitials .= strtoupper($profileMatches[1]);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#1E3A5F">
    <title>Quality Assurance | ISTILO @ Nasugbu Enterprises</title>
    <link rel="stylesheet" href="../bootstrap_template/css/bootstrap.min.css">
    <link rel="stylesheet" href="../production/production.css?v=4">
    <link rel="stylesheet" href="../shared_theme.css?v=12">
</head>
<body>
    <div class="production-app">
        <aside class="production-sidebar">
            <a class="brand logo-link" href="quality_inspection.php">
                <img class="system-logo" src="../istilo-logo.jpg" alt="ISTILO @ Nasugbu Enterprises">
            </a>
            <p class="side-label">WORKSPACE</p>
            <nav class="production-nav" aria-label="Quality assurance workspace">
                <a class="nav-item active" href="#incoming" aria-current="page">Job Orders</a>
                <button class="nav-item qa-completed-trigger" type="button" data-open-qa-completed>
                    <span aria-hidden="true">✓</span>Completed Projects
                </button>
            </nav>
            <form class="production-logout" method="POST">
                <button class="btn btn-danger" name="logout" type="submit">Logout</button>
            </form>
            <div class="maker-profile">
                <span class="maker-avatar"><?= htmlspecialchars($profileInitials, ENT_QUOTES, "UTF-8") ?></span>
                <span><strong><?= htmlspecialchars($profileName, ENT_QUOTES, "UTF-8") ?></strong><small>Department · Quality Assurance</small></span>
            </div>
        </aside>

        <main class="production-main">
            <section class="screen-section" id="incoming" aria-labelledby="qa-title">
                <header class="welcome-header">
                    <div>
                        <p class="overline">QUALITY ASSURANCE · FROM PRODUCTION</p>
                        <h1 id="qa-title">Quality Check Desk</h1>
                        <p class="welcome-subtitle">Review job orders sent by Production and manage accepted QA work.</p>
                    </div>
                </header>

                <?php if ($qa_action_error !== ""): ?>
                    <p class="alert alert-danger" role="alert"><?= htmlspecialchars($qa_action_error, ENT_QUOTES, "UTF-8") ?></p>
                <?php elseif ($qa_action_success !== ""): ?>
                    <p class="alert alert-success" role="status"><?= htmlspecialchars($qa_action_success, ENT_QUOTES, "UTF-8") ?></p>
                <?php endif; ?>

                <section class="card-surface production-invoice-panel mb-4" aria-labelledby="qa-incoming-title">
                    <div class="p-3 border-bottom">
                        <h2 class="h5 mb-0" id="qa-incoming-title">Incoming from Production</h2>
                    </div>
                    <div class="table-responsive">
                        <table class="table production-invoice-list qa-invoice-list qa-work-list mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">Invoice ID</th>
                                    <th scope="col">Customer</th>
                                    <th scope="col">Service</th>
                                    <th scope="col">Qty</th>
                                    <th scope="col">Action</th>
                                </tr>
                            </thead>
                            <tbody id="qa-incoming-rows">
                                <?php if ($qa_incoming_error !== ""): ?>
                                    <tr><td colspan="5" class="production-empty-state"><?= htmlspecialchars($qa_incoming_error, ENT_QUOTES, "UTF-8") ?></td></tr>
                                <?php elseif (count($qa_incoming_rows) > 0): ?>
                                    <?php foreach ($qa_incoming_rows as $row): ?>
                                        <tr>
                                            <td><?= htmlspecialchars((string) ($row["invoice_id"] ?? ""), ENT_QUOTES, "UTF-8") ?></td>
                                            <td><?= htmlspecialchars((string) ($row["customer_name"] ?? "Invoice details unavailable"), ENT_QUOTES, "UTF-8") ?></td>
                                            <td><?= htmlspecialchars((string) ($row["services"] ?? "N/A"), ENT_QUOTES, "UTF-8") ?></td>
                                            <td><?= htmlspecialchars((string) ($row["quantity"] ?? "N/A"), ENT_QUOTES, "UTF-8") ?></td>
                                            <td>
                                                <div class="qa-work-actions">
                                                    <form method="post">
                                                        <button class="btn btn-success btn-sm" type="submit" name="accept" value="<?= htmlspecialchars((string) ($row["invoice_id"] ?? ""), ENT_QUOTES, "UTF-8") ?>">Accept</button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="5" class="production-empty-state">No incoming invoices have been sent to Quality Assurance.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="card-surface production-invoice-panel" aria-labelledby="qa-work-title">
                    <div class="p-3 border-bottom">
                        <h2 class="h5 mb-0" id="qa-work-title">QA Work</h2>
                    </div>
                    <div class="table-responsive">
                        <table class="table production-invoice-list qa-invoice-list qa-work-list mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">Invoice ID</th>
                                    <th scope="col">Customer</th>
                                    <th scope="col">Service</th>
                                    <th scope="col">Qty</th>
                                    <th scope="col">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="qa-work-rows">
                                <?php if ($qa_working_error !== ""): ?>
                                        <tr><td colspan="5" class="production-empty-state"><?= htmlspecialchars($qa_working_error, ENT_QUOTES, "UTF-8") ?></td></tr>
                                <?php elseif (count($qa_working_rows) > 0): ?>
                                    <?php foreach ($qa_working_rows as $row): ?>
                                        <?php $qaAlreadyPassed = strtoupper(trim((string) ($row["pass_qa"] ?? ""))) === "PASS"; ?>
                                        <tr>
                                            <td><?= htmlspecialchars((string) ($row["invoice_id"] ?? ""), ENT_QUOTES, "UTF-8") ?></td>
                                            <td><?= htmlspecialchars((string) ($row["customer_name"] ?? "Invoice details unavailable"), ENT_QUOTES, "UTF-8") ?></td>
                                            <td><?= htmlspecialchars((string) ($row["services"] ?? "N/A"), ENT_QUOTES, "UTF-8") ?></td>
                                            <td><?= htmlspecialchars((string) ($row["quantity"] ?? "N/A"), ENT_QUOTES, "UTF-8") ?></td>
                                            <td>
                                                <div class="qa-work-actions">
                                                    <form method="post" action="quality_inspection.php" onsubmit="return confirm('Complete QA for this invoice?')">
                                                        <button class="btn btn-success btn-sm" type="submit" name="complete" value="<?= htmlspecialchars((string) ($row["invoice_id"] ?? ""), ENT_QUOTES, "UTF-8") ?>" <?= $qaAlreadyPassed ? "disabled" : "" ?>><?= $qaAlreadyPassed ? "Passed" : "Complete" ?></button>
                                                    </form>
                                                    <button
                                                        class="btn btn-outline-primary btn-sm"
                                                        type="button"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#qaSendWorkModal"
                                                        data-invoice="<?= htmlspecialchars((string) ($row["invoice_id"] ?? ""), ENT_QUOTES, "UTF-8") ?>"
                                                    >Send</button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="5" class="production-empty-state">No QA work has been accepted yet.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </section>
        </main>
    </div>

    <dialog class="qa-completed-dialog" id="qaCompletedDialog" aria-labelledby="qaCompletedTitle">
        <div class="qa-completed-heading">
            <div>
                <p class="overline mb-1">COMPLETED WORK</p>
                <h2 id="qaCompletedTitle">Completed projects</h2>
                <p>Projects completed by Quality Assurance.</p>
            </div>
            <button class="qa-completed-close" type="button" data-close-qa-completed aria-label="Close completed projects">×</button>
        </div>
        <div class="qa-completed-content">
            <?php if ($qa_completed_error !== ""): ?>
                <p class="alert alert-danger" role="alert"><?= htmlspecialchars($qa_completed_error, ENT_QUOTES, "UTF-8") ?></p>
            <?php else: ?>
                <label class="visually-hidden" for="qaCompletedSearch">Search completed projects</label>
                <input class="form-control qa-completed-search" id="qaCompletedSearch" type="search" placeholder="Search by invoice, customer, or service" autocomplete="off">
                <div class="table-responsive">
                    <table class="table qa-completed-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">INVOICE NO.</th>
                                <th scope="col">CUSTOMER</th>
                                <th scope="col">SERVICES</th>
                                <th scope="col">COMPLETION DATE</th>
                                <th scope="col">TOTAL</th>
                            </tr>
                        </thead>
                        <tbody id="qa-completed-rows">
                            <?php foreach ($qa_completed_projects as $row): ?>
                                <?php $searchText = implode(" ", array_map("strval", [$row["invoice_id"] ?? "", $row["customer_name"] ?? "", $row["services"] ?? "", $row["completion_date"] ?? "", $row["price"] ?? ""])); ?>
                                <tr data-qa-completed-row data-invoice-id="<?= htmlspecialchars((string) ($row["invoice_id"] ?? ""), ENT_QUOTES, "UTF-8") ?>" data-search="<?= htmlspecialchars($searchText, ENT_QUOTES, "UTF-8") ?>">
                                    <td><?= htmlspecialchars((string) ($row["invoice_id"] ?? "—"), ENT_QUOTES, "UTF-8") ?></td>
                                    <td><?= htmlspecialchars((string) ($row["customer_name"] ?? "—"), ENT_QUOTES, "UTF-8") ?></td>
                                    <td><?= htmlspecialchars((string) ($row["services"] ?? "—"), ENT_QUOTES, "UTF-8") ?></td>
                                    <td><?= htmlspecialchars((string) ($row["completion_date"] ?? "—"), ENT_QUOTES, "UTF-8") ?></td>
                                    <td><?= htmlspecialchars((string) ($row["price"] ?? "—"), ENT_QUOTES, "UTF-8") ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <tr data-qa-completed-empty <?= $qa_completed_projects !== [] ? "hidden" : "" ?>>
                                <td colspan="5" class="qa-completed-empty">No completed projects found.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </dialog>

    <div class="modal fade" id="qaSendWorkModal" tabindex="-1" aria-labelledby="qaSendWorkModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="post">
                    <div class="modal-header">
                        <div>
                            <p class="overline mb-1">PASS IT ALONG</p>
                            <h2 class="modal-title h5 mb-0" id="qaSendWorkModalTitle">Send QA work</h2>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="invoice_id" id="qaSendInvoiceId" value="<?= htmlspecialchars($qa_send_modal_values["invoice_id"], ENT_QUOTES, "UTF-8") ?>">
                        <p class="mb-3">Invoice <strong id="qaSendInvoiceLabel"><?= htmlspecialchars($qa_send_modal_values["invoice_id"], ENT_QUOTES, "UTF-8") ?></strong></p>
                        <label class="form-label" for="qaSendDepartment">Send to department</label>
                        <select class="form-select" name="department" id="qaSendDepartment" required>
                            <option value="" <?= $qa_send_modal_values["department"] === "" ? "selected" : "" ?> disabled>Choose a department</option>
                            <option value="admin" <?= $qa_send_modal_values["department"] === "admin" ? "selected" : "" ?>>Admin</option>
                            <option value="layout" <?= $qa_send_modal_values["department"] === "layout" ? "selected" : "" ?>>Layout</option>
                            <option value="production" <?= $qa_send_modal_values["department"] === "production" ? "selected" : "" ?>>Production</option>
                        </select>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button class="btn btn-success" type="submit" name="send_qa_work" value="1">Send</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="../bootstrap_template/js/bootstrap.bundle.min.js"></script>
    <script src="quality_inspection.js?v=3"></script>
    <script src="../live_table_refresh.js"></script>
    <script src="quality_live_refresh.js"></script>
    <?php if ($qa_action_error !== "" && $qa_send_modal_values["invoice_id"] !== ""): ?>
        <script>
            document.addEventListener("DOMContentLoaded", function () {
                var modal = document.getElementById("qaSendWorkModal");
                if (modal) {
                    bootstrap.Modal.getOrCreateInstance(modal).show();
                }
            });
        </script>
    <?php endif; ?>
</body>
</html>
