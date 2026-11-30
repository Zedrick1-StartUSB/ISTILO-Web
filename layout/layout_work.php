<?php
session_start();

require_once __DIR__ . DIRECTORY_SEPARATOR . ".." . DIRECTORY_SEPARATOR . "logout.php";

if (!isset($_SESSION["role"]) || $_SESSION["role"] !== "layout") {
    header("Location: /ISTILO_SYSTEM/Login/html/login.php");
    exit();
}

require_once __DIR__ . DIRECTORY_SEPARATOR . "layout_backend.php";

$profileName = trim((string) ($_SESSION["fullname"] ?? ""));
if ($profileName === "") {
    $profileName = trim((string) ($_SESSION["username"] ?? "Layout Account"));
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
    <title>Dashboard | ISTILO @ Nasugbu Enterprises</title>
    <link rel="stylesheet" href="../bootstrap_template/css/bootstrap.min.css">
    <link rel="stylesheet" href="layout_artist.css?v=2">
    <link rel="stylesheet" href="../shared_theme.css?v=7">
</head>
<body>
    <div class="studio-shell work-page-shell">
        <aside class="studio-sidebar">
            <a class="studio-brand" href="layout_work.php">
                <span class="brand-mark">I</span>
                <span>ISTILO<small>@ NASUGBU ENTERPRISES</small></span>
            </a>

            <p class="menu-label">WORKSPACE</p>
            <nav class="studio-nav" aria-label="Layout workspace">
                <a class="studio-nav-link selected" href="layout_work.php" aria-current="page">Dashboard</a>
                <a class="studio-nav-link" href="layout_materials.php">Materials</a>
                <a class="studio-nav-link" href="layout_materials_archive.php">Archive</a>
            </nav>

            <form class="studio-logout" method="POST">
                <button class="btn btn-danger btn-sm w-100" name="logout" type="submit">Logout</button>
            </form>

            <div class="artist-profile">
                <span class="artist-avatar"><?= htmlspecialchars($profileInitials, ENT_QUOTES, "UTF-8") ?></span>
                <span><strong><?= htmlspecialchars($profileName, ENT_QUOTES, "UTF-8") ?></strong><small><?= $profileUsername !== "" ? "@" . htmlspecialchars($profileUsername, ENT_QUOTES, "UTF-8") . " · " : "" ?>Layout account</small></span>
            </div>
        </aside>

        <main class="studio-main work-page-main">
            <section class="screen-section" id="work" aria-labelledby="work-title">
                <header class="studio-header">
                    <div>
                        <p class="date-label">LAYOUT STUDIO · JOB ORDERS</p>
                        <h1 id="work-title">Dashboard</h1>
                        <p class="header-subtitle">Review new work and manage your jobs in progress.</p>
                    </div>
                </header>
                <?php if ($layout_action_error !== ""): ?>
                    <p class="invoice-message invoice-message-error" role="alert"><?= htmlspecialchars($layout_action_error, ENT_QUOTES, "UTF-8") ?></p>
                <?php elseif ($layout_action_success !== ""): ?>
                    <p class="invoice-message invoice-message-success" role="status"><?= htmlspecialchars($layout_action_success, ENT_QUOTES, "UTF-8") ?></p>
                <?php endif; ?>

                <section class="panel dashboard-panel invoice-panel">
                    <div class="section-heading">
                        <div>
                            <p class="section-kicker">FROM ADMIN</p>
                            <h2 id="incoming-invoices-title">Incoming invoices</h2>
                            <p>Invoices ready for the layout team.</p>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table invoice-list mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">Invoice ID</th>
                                    <th scope="col">Customer</th>
                                    <th scope="col">Service</th>
                                    <th scope="col">Qty</th>
                                    <th scope="col">Due date</th>
                                    <th scope="col">ACTION</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($layout_incoming_error !== ""): ?>
                                    <tr><td colspan="6"><?= htmlspecialchars($layout_incoming_error, ENT_QUOTES, "UTF-8") ?></td></tr>
                                <?php elseif (count($layout_incoming_rows) > 0): ?>
                                    <?php foreach ($layout_incoming_rows as $row): ?>
                                        <tr>
                                            <td><?= htmlspecialchars((string) ($row["invoice_id"] ?? ""), ENT_QUOTES, "UTF-8") ?></td>
                                            <td><?= htmlspecialchars((string) ($row["customer_name"] ?? ""), ENT_QUOTES, "UTF-8") ?></td>
                                            <td><?= htmlspecialchars((string) ($row["services"] ?? ""), ENT_QUOTES, "UTF-8") ?></td>
                                            <td><?= htmlspecialchars((string) ($row["quantity"] ?? ""), ENT_QUOTES, "UTF-8") ?></td>
                                            <td><?= htmlspecialchars((string) ($row["completion_date"] ?? ""), ENT_QUOTES, "UTF-8") ?></td>
                                            <td>
                                                <form method="post">
                                                    <button class="btn btn-success" type="submit" name="accept" value="<?= htmlspecialchars((string) ($row["layout_id"] ?? ""), ENT_QUOTES, "UTF-8") ?>">Accept Work</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6">No incoming invoices found.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <br><br>

                <section class="panel dashboard-panel invoice-panel" aria-labelledby="working-invoices-title">
                    <div class="section-heading">
                        <div>
                            <p class="section-kicker">LAYOUT TEAM</p>
                            <h2 id="working-invoices-title">Working Invoices</h2>
                            <p>Invoices currently being handled by the layout team.</p>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table invoice-list work-invoice-list mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">Invoice</th>
                                    <th scope="col">Customer</th>
                                    <th scope="col">Service</th>
                                    <th scope="col">Qty</th>
                                    <th scope="col">Due date</th>
                                    <th scope="col">ACTIONS</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($layout_working_error !== ""): ?>
                                    <tr><td colspan="6"><?= htmlspecialchars($layout_working_error, ENT_QUOTES, "UTF-8") ?></td></tr>
                                <?php elseif (count($layout_working_rows) > 0): ?>
                                    <?php foreach ($layout_working_rows as $row): ?>
                                        <tr>
                                            <td><?= htmlspecialchars((string) ($row["invoice_id"] ?? ""), ENT_QUOTES, "UTF-8") ?></td>
                                            <td><?= htmlspecialchars((string) ($row["customer_name"] ?? ""), ENT_QUOTES, "UTF-8") ?></td>
                                            <td><?= htmlspecialchars((string) ($row["services"] ?? ""), ENT_QUOTES, "UTF-8") ?></td>
                                            <td><?= htmlspecialchars((string) ($row["quantity"] ?? ""), ENT_QUOTES, "UTF-8") ?></td>
                                            <td><?= htmlspecialchars((string) ($row["completion_date"] ?? ""), ENT_QUOTES, "UTF-8") ?></td>
                                            <td>
                                                <?php
                                                $referenceFileName = basename((string) ($row["file"] ?? ""));
                                                $referenceFilePath = __DIR__ . DIRECTORY_SEPARATOR . ".." . DIRECTORY_SEPARATOR
                                                    . "admin" . DIRECTORY_SEPARATOR . "uploads" . DIRECTORY_SEPARATOR . $referenceFileName;
                                                $referenceFileExtension = strtolower(pathinfo($referenceFileName, PATHINFO_EXTENSION));
                                                $referenceFileUrl = $referenceFileName !== ""
                                                    && in_array($referenceFileExtension, ["jpg", "jpeg", "png"], true)
                                                    && is_file($referenceFilePath)
                                                        ? "../admin/uploads/" . rawurlencode($referenceFileName)
                                                        : "";
                                                ?>
                                                <div class="work-invoice-actions">
                                                    <button
                                                        class="btn btn-view"
                                                        type="button"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#viewWorkModal"
                                                        data-invoice="<?= htmlspecialchars((string) ($row["invoice_id"] ?? ""), ENT_QUOTES, "UTF-8") ?>"
                                                        data-customer="<?= htmlspecialchars((string) ($row["customer_name"] ?? ""), ENT_QUOTES, "UTF-8") ?>"
                                                        data-contact="<?= htmlspecialchars((string) ($row["contact_number"] ?? ""), ENT_QUOTES, "UTF-8") ?>"
                                                        data-address="<?= htmlspecialchars((string) ($row["customer_address"] ?? ""), ENT_QUOTES, "UTF-8") ?>"
                                                        data-landmarks="<?= htmlspecialchars((string) ($row["landmarks"] ?? ""), ENT_QUOTES, "UTF-8") ?>"
                                                        data-service="<?= htmlspecialchars((string) ($row["services"] ?? ""), ENT_QUOTES, "UTF-8") ?>"
                                                        data-quantity="<?= htmlspecialchars((string) ($row["quantity"] ?? ""), ENT_QUOTES, "UTF-8") ?>"
                                                        data-price="<?= htmlspecialchars((string) ($row["price"] ?? ""), ENT_QUOTES, "UTF-8") ?>"
                                                        data-due="<?= htmlspecialchars((string) ($row["completion_date"] ?? ""), ENT_QUOTES, "UTF-8") ?>"
                                                        data-notes="<?= htmlspecialchars((string) ($row["notes"] ?? ""), ENT_QUOTES, "UTF-8") ?>"
                                                        data-file="<?= htmlspecialchars($referenceFileUrl, ENT_QUOTES, "UTF-8") ?>"
                                                    >View</button>
                                                    <button
                                                        class="btn btn-send"
                                                        type="button"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#sendWorkModal"
                                                        data-invoice="<?= htmlspecialchars((string) ($row["invoice_id"] ?? ""), ENT_QUOTES, "UTF-8") ?>"
                                                    >Send</button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6">No working invoices found.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </section>
        </main>
    </div>

    <div class="modal fade" id="viewWorkModal" tabindex="-1" aria-labelledby="viewWorkModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content work-modal">
                <div class="modal-header">
                    <div>
                        <p class="section-kicker mb-1">WORKING INVOICE</p>
                        <h2 class="modal-title fs-5" id="viewWorkModalTitle">Invoice details</h2>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="work-detail-grid">
                        <div><span>Invoice ID: </span><strong data-work-detail="invoice"></strong></div>
                        <div><span>Customer Name: </span><strong data-work-detail="customer"></strong></div>
                        <div><span>Contact: </span><strong data-work-detail="contact"></strong></div>
                        <div><span>Service: </span><strong data-work-detail="service"></strong></div>
                        <div><span>Quantity: </span><strong data-work-detail="quantity"></strong></div>
                        <div><span>Total: </span><strong data-work-detail="price"></strong></div>
                        <div><span>Due date: </span><strong data-work-detail="due"></strong></div>
                        <div class="work-detail-wide"><span>Address: </span><strong data-work-detail="address"></strong></div>
                        <div class="work-detail-wide"><span>Landmarks: </span><strong data-work-detail="landmarks"></strong></div>
                        <div class="work-detail-wide"><span>Notes: </span><strong data-work-detail="notes"></strong></div>
                    </div>
                    <section class="work-reference-section" id="workReferenceSection" hidden>
                        <h4>Passing Receipt</h4>
                        <a id="workReferenceLink" class="work-reference-preview" target="_blank" rel="noopener">
                            <img id="workReferenceImage" alt="Invoice reference image">
                        </a>
                    </section>
                    <p class="work-reference-empty" id="workReferenceEmpty" hidden>No reference image was attached to this invoice.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-view" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="sendWorkModal" tabindex="-1" aria-labelledby="sendWorkModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content work-modal">
                <form method="post" enctype="multipart/form-data">
                    <div class="modal-header">
                        <div>
                            <p class="section-kicker mb-1">PASS IT ALONG</p>
                            <h2 class="modal-title fs-5" id="sendWorkModalTitle">Send working file</h2>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="invoice_id" id="sendWorkInvoiceId">
                        <p class="send-work-invoice">Invoice <strong id="sendWorkInvoiceLabel"></strong></p>
                        <label class="form-label" for="sendWorkDepartment">Send to department</label>
                        <select class="form-select" name="department" id="sendWorkDepartment" required>
                            <option value="" selected disabled>Choose a department</option>
                            <option value="admin">Admin</option>
                            <option value="production">Production</option>
                            <option value="quality assurance">Quality Assurance</option>
                        </select>
                        <label class="form-label mt-3" for="sendWorkFile">File to send (optional)</label>
                        <input class="form-control" type="file" name="work_file" id="sendWorkFile" accept=".pdf,.png,.jpg,.jpeg,application/pdf,image/png,image/jpeg">
                        <p class="work-upload-help">Optional PDF, PNG, or JPEG · Maximum 10 MB</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-view" data-bs-dismiss="modal">Cancel</button>
                        <button class="btn btn-send" type="submit" name="send_work" value="1">Send work</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="../bootstrap_template/js/bootstrap.bundle.min.js"></script>
    <script src="layout_work.js"></script>
</body>
</html>
