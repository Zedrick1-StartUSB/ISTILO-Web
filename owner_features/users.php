<?php
session_start();
require_once __DIR__ . DIRECTORY_SEPARATOR . ".." . DIRECTORY_SEPARATOR . "logout.php";

if (!isset($_SESSION["role"]) || $_SESSION["role"] !== "owner") {
    header("Location: ../Login/html/login.php");
    exit();
}

$owner_data_error = "";
$account_error = "";
$account_success = "";
$modal_to_reopen = "create";
$account_values = ["fullname" => "", "username" => "", "department" => "", "role" => ""];
$edit_values = ["user_id" => "", "fullname" => "", "username" => "", "department" => "", "role" => ""];
$owner_users = [];
try {
    require_once __DIR__ . DIRECTORY_SEPARATOR . "owner_backend.php";

    if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "create_account") {
        $account_values["fullname"] = is_string($_POST["fullname"] ?? null) ? trim($_POST["fullname"]) : "";
        $account_values["username"] = is_string($_POST["username"] ?? null) ? trim($_POST["username"]) : "";
        $account_values["department"] = is_string($_POST["department"] ?? null) ? strtolower(trim($_POST["department"])) : "";
        $account_values["role"] = is_string($_POST["role"] ?? null) ? strtolower(trim($_POST["role"])) : "";
        $username = $account_values["username"];
        $password = is_string($_POST["password"] ?? null) ? $_POST["password"] : "";
        $confirmPassword = is_string($_POST["confirm_password"] ?? null) ? $_POST["confirm_password"] : "";
        $departmentRoles = ["admin" => "admin", "layout" => "layout", "production" => "production", "qa" => "qa", "owner" => "owner"];

        if (!hash_equals($_SESSION["owner_account_csrf"] ?? "", is_string($_POST["csrf_token"] ?? null) ? $_POST["csrf_token"] : "")) {
            $account_error = "Your session expired. Refresh the page and try again.";
        } elseif ($username === "") {
            $account_error = "Enter a username.";
        } elseif (mb_strlen($username, "UTF-8") > 20) {
            $account_error = "Username must be 20 characters or fewer.";
        } elseif ($account_values["fullname"] === "" || $password === "" || $confirmPassword === "") {
            $account_error = "Complete all required fields.";
        } elseif (strlen($account_values["fullname"]) > 50) {
            $account_error = "Name must be 50 characters or fewer.";
        } elseif (!isset($departmentRoles[$account_values["department"]]) || $account_values["role"] !== $departmentRoles[$account_values["department"]]) {
            $account_error = "Choose a valid department and matching role.";
        } elseif ($password !== $confirmPassword) {
            $account_error = "Password and confirmation do not match.";
        } elseif (strlen($password) < 8) {
            $account_error = "Password must be at least 8 characters.";
        } else {
            $findUsername = $conn->prepare("SELECT `username` FROM `users` WHERE `username` = ? LIMIT 1");
            if ($findUsername === false) {
                throw new mysqli_sql_exception($conn->error);
            }
            $findUsername->bind_param("s", $username);
            if (!$findUsername->execute()) {
                throw new mysqli_sql_exception($findUsername->error);
            }
            if (!$findUsername->store_result()) {
                throw new mysqli_sql_exception($findUsername->error);
            }
            $usernameExists = $findUsername->num_rows > 0;
            $findUsername->close();

            if ($usernameExists) {
                $account_error = "That username is already in use.";
            } else {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                if ($hashedPassword === false) {
                    throw new RuntimeException("Password hashing failed.");
                }
                $insertUser = $conn->prepare("INSERT INTO `users` (`fullname`, `username`, `department`, `role`, `encrypted_password`) VALUES (?, ?, ?, ?, ?)");
                if ($insertUser === false) {
                    throw new mysqli_sql_exception($conn->error);
                }
                $insertUser->bind_param("sssss", $account_values["fullname"], $username, $account_values["department"], $account_values["role"], $hashedPassword);
                if (!$insertUser->execute()) {
                    throw new mysqli_sql_exception($insertUser->error);
                }
                $insertUser->close();
                $account_success = "Account created. Login username: " . $username;
                $account_values = ["fullname" => "", "username" => "", "department" => "", "role" => ""];
            }
        }
    } elseif ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "update_account") {
        $modal_to_reopen = "edit";
        $edit_values["user_id"] = filter_var($_POST["user_id"] ?? null, FILTER_VALIDATE_INT) ?: "";
        $edit_values["fullname"] = is_string($_POST["fullname"] ?? null) ? trim($_POST["fullname"]) : "";
        $edit_values["username"] = is_string($_POST["username"] ?? null) ? trim($_POST["username"]) : "";
        $edit_values["department"] = is_string($_POST["department"] ?? null) ? strtolower(trim($_POST["department"])) : "";
        $edit_values["role"] = is_string($_POST["role"] ?? null) ? strtolower(trim($_POST["role"])) : "";
        $password = is_string($_POST["password"] ?? null) ? $_POST["password"] : "";
        $confirmPassword = is_string($_POST["confirm_password"] ?? null) ? $_POST["confirm_password"] : "";
        $departmentRoles = ["admin" => "admin", "layout" => "layout", "production" => "production", "qa" => "qa", "owner" => "owner"];

        if (!hash_equals($_SESSION["owner_account_csrf"] ?? "", is_string($_POST["csrf_token"] ?? null) ? $_POST["csrf_token"] : "")) {
            $account_error = "Your session expired. Refresh the page and try again.";
        } elseif ($edit_values["user_id"] === "" || $edit_values["fullname"] === "" || strlen($edit_values["fullname"]) > 50) {
            $account_error = "Enter a name of 1 to 50 characters.";
        } elseif (!isset($departmentRoles[$edit_values["department"]]) || $edit_values["role"] !== $departmentRoles[$edit_values["department"]]) {
            $account_error = "Choose a valid department and matching role.";
        } elseif (($password !== "" || $confirmPassword !== "") && ($password !== $confirmPassword || strlen($password) < 8)) {
            $account_error = "Enter matching passwords of at least 8 characters, or leave both password fields empty.";
        } else {
            $lookup = $conn->prepare("SELECT `user_id`, `username`, `role` FROM `users` WHERE `user_id` = ? LIMIT 1");
            if ($lookup === false) {
                throw new mysqli_sql_exception($conn->error);
            }
            $lookup->bind_param("i", $edit_values["user_id"]);
            if (!$lookup->execute()) {
                throw new mysqli_sql_exception($lookup->error);
            }
            $currentUser = $lookup->get_result()->fetch_assoc();
            $lookup->close();
            if (!$currentUser) {
                $account_error = "That account could not be found. Refresh the page and try again.";
            } elseif (((int) ($_SESSION["user_id"] ?? 0) === (int) $edit_values["user_id"] || (string) ($_SESSION["username"] ?? "") === (string) $currentUser["username"]) && ($edit_values["role"] !== "owner" || $edit_values["department"] !== "owner")) {
                $account_error = "You cannot remove your own Owner access.";
            } else {
                $edit_values["username"] = (string) $currentUser["username"];
                if ($password !== "") {
                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                    if ($hashedPassword === false) {
                        throw new RuntimeException("Password hashing failed.");
                    }
                    $updateUser = $conn->prepare("UPDATE `users` SET `fullname` = ?, `department` = ?, `role` = ?, `encrypted_password` = ? WHERE `user_id` = ?");
                    if ($updateUser === false) {
                        throw new mysqli_sql_exception($conn->error);
                    }
                    $updateUser->bind_param("ssssi", $edit_values["fullname"], $edit_values["department"], $edit_values["role"], $hashedPassword, $edit_values["user_id"]);
                } else {
                    $updateUser = $conn->prepare("UPDATE `users` SET `fullname` = ?, `department` = ?, `role` = ? WHERE `user_id` = ?");
                    if ($updateUser === false) {
                        throw new mysqli_sql_exception($conn->error);
                    }
                    $updateUser->bind_param("sssi", $edit_values["fullname"], $edit_values["department"], $edit_values["role"], $edit_values["user_id"]);
                }
                if (!$updateUser->execute()) {
                    throw new mysqli_sql_exception($updateUser->error);
                }
                $updateUser->close();
                $account_success = "Account updated successfully.";
            }
        }
    } elseif ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "delete_account") {
        $modal_to_reopen = "";
        $deleteUserId = filter_var($_POST["user_id"] ?? null, FILTER_VALIDATE_INT);
        if (!hash_equals($_SESSION["owner_account_csrf"] ?? "", is_string($_POST["csrf_token"] ?? null) ? $_POST["csrf_token"] : "")) {
            $account_error = "Your session expired. Refresh the page and try again.";
        } elseif (!$deleteUserId || (int) ($_SESSION["user_id"] ?? 0) === (int) $deleteUserId) {
            $account_error = "You cannot delete your own account.";
        } else {
            $conn->begin_transaction();
            try {
                $ownerResult = $conn->query("SELECT `user_id` FROM `users` WHERE `role` = 'owner' FOR UPDATE");
                if ($ownerResult === false) {
                    throw new mysqli_sql_exception($conn->error);
                }
                $ownerIds = [];
                while ($ownerRow = $ownerResult->fetch_assoc()) {
                    $ownerIds[] = (int) $ownerRow["user_id"];
                }
                $ownerResult->free();

                $deleteLookup = $conn->prepare("SELECT `username`, `role` FROM `users` WHERE `user_id` = ? LIMIT 1 FOR UPDATE");
                if ($deleteLookup === false) {
                    throw new mysqli_sql_exception($conn->error);
                }
                $deleteLookup->bind_param("i", $deleteUserId);
                if (!$deleteLookup->execute()) {
                    throw new mysqli_sql_exception($deleteLookup->error);
                }
                $deleteTarget = $deleteLookup->get_result()->fetch_assoc();
                $deleteLookup->close();

                if ($deleteTarget && (string) ($_SESSION["username"] ?? "") === (string) $deleteTarget["username"]) {
                    $account_error = "You cannot delete your own account.";
                } elseif ($deleteTarget && $deleteTarget["role"] === "owner" && count($ownerIds) <= 1) {
                    $account_error = "The last Owner account cannot be deleted. Create another Owner account first.";
                } else {
                    $deleteUser = $conn->prepare("DELETE FROM `users` WHERE `user_id` = ?");
                    if ($deleteUser === false) {
                        throw new mysqli_sql_exception($conn->error);
                    }
                    $deleteUser->bind_param("i", $deleteUserId);
                    if (!$deleteUser->execute()) {
                        throw new mysqli_sql_exception($deleteUser->error);
                    }
                    $account_success = $deleteUser->affected_rows > 0 ? "Account deleted successfully." : "That account was already deleted.";
                    $deleteUser->close();
                }
                $conn->commit();
            } catch (Throwable $exception) {
                $conn->rollback();
                throw $exception;
            }
        }
    }
    $owner_users = ownerLoadUsers($conn);
} catch (mysqli_sql_exception $exception) {
    error_log("Unable to process Owner user request: " . $exception->getMessage());
    $owner_data_error = "User data could not be loaded.";
    if (($_SERVER["REQUEST_METHOD"] ?? "GET") === "POST") {
        $postedAction = $_POST["action"] ?? "";
        $account_error = $postedAction === "update_account"
            ? "The account could not be updated. Check the users table and try again."
            : ($postedAction === "delete_account"
                ? "The account could not be deleted. Check the users table and try again."
                : "The account could not be created. Check the users table and try again.");
    }
} catch (RuntimeException $exception) {
    error_log("Unable to create Owner-managed account: " . $exception->getMessage());
    $account_error = ($_POST["action"] ?? "") === "update_account"
        ? "The account could not be updated. Try again."
        : "The account could not be created. Try again.";
}
if ($account_error !== "") {
    error_log("Unable to create Owner-managed account: " . $account_error);
}
$owner_account_csrf = $_SESSION["owner_account_csrf"] ??= bin2hex(random_bytes(32));
$owner_user_metrics = ownerBuildUserMetrics($owner_users);
$user_avatar_classes = ["avatar-pink", "avatar-blue", "avatar-yellow", "avatar-green", "avatar-lilac", "avatar-peach"];
$user_role_labels = [
    "owner" => "Owner",
    "admin" => "Administrator",
    "layout" => "Layout",
    "production" => "Production",
    "qa" => "Quality assurance",
];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#1E3A5F">
    <title>Users | ISTILO @ Nasugbu Enterprises</title>
    <link rel="stylesheet" href="../bootstrap_template/css/bootstrap.min.css">
    <link rel="stylesheet" href="dashboard.css">
    <link rel="stylesheet" href="users.css?v=3">
    <link rel="stylesheet" href="../shared_theme.css?v=12">
    <link rel="stylesheet" href="owner_theme.css?v=7">
</head>
<body>
    <div class="dashboard-layout">
        <?php $owner_active_page = "users"; require __DIR__ . DIRECTORY_SEPARATOR . "owner_sidebar.php"; ?>

        <main class="main-content">
            <header class="page-header">
                <div>
                    <h1>Users</h1>
                    <p class="page-subtitle">Meet the people who help make your little shop work.</p>
                </div>
                <button class="add-product-button" type="button" data-bs-toggle="modal" data-bs-target="#createAccountModal">Create account</button>
            </header>

            <?php if ($owner_data_error !== ""): ?>
                <p class="alert alert-danger" role="alert"><?= htmlspecialchars($owner_data_error, ENT_QUOTES, "UTF-8") ?></p>
            <?php endif; ?>
            <?php if ($account_success !== ""): ?>
                <p class="alert alert-success" role="status"><?= htmlspecialchars($account_success, ENT_QUOTES, "UTF-8") ?></p>
            <?php endif; ?>
            <?php if ($account_error !== "" && $modal_to_reopen === ""): ?>
                <p class="alert alert-danger" role="alert"><?= htmlspecialchars($account_error, ENT_QUOTES, "UTF-8") ?></p>
            <?php endif; ?>

            <section class="page-stats" aria-label="Team summary">
                <article class="page-stat"><span>Owner accounts</span><strong><?= (int) $owner_user_metrics["owners"] ?></strong><small>Owner access</small></article>
                <article class="page-stat"><span>Admin accounts</span><strong><?= (int) $owner_user_metrics["admins"] ?></strong><small>Administrator access</small></article>
                <article class="page-stat"><span>Layout accounts</span><strong><?= (int) $owner_user_metrics["layout"] ?></strong><small>Layout team</small></article>
                <article class="page-stat"><span>Production accounts</span><strong><?= (int) $owner_user_metrics["production"] ?></strong><small>Production team</small></article>
                <article class="page-stat"><span>QA accounts</span><strong><?= (int) $owner_user_metrics["qa"] ?></strong><small>Quality assurance team</small></article>
            </section>

            <section class="panel page-panel" id="users-table">
                <div class="panel-heading page-panel-heading">
                    <div><h2>Team members</h2><p>Accounts registered in the system</p></div>
                    <span class="subtle-badge"><?= (int) $owner_user_metrics["team_members"] ?> members</span>
                </div>
                <div class="table-responsive">
                    <table class="table data-table align-middle mb-0">
                        <thead><tr>
                            <th>NAME</th>
                            <th>USERNAME</th>
                            <th>DEPARTMENT</th>
                            <th>ROLE</th>
                            <th>JOINED</th>
                            <th>ACTIONS</th>
                        </tr>
                    </thead>
                        <tbody>
                            <?php if ($owner_users !== []): ?>
                                <?php foreach ($owner_users as $index => $user): ?>
                                    <?php
                                    $fullname = (string) ($user["fullname"] ?? "");
                                    $role = strtolower(trim((string) ($user["role"] ?? "")));
                                    $avatarClass = $user_avatar_classes[$index % count($user_avatar_classes)];
                                    $department = trim((string) ($user["department"] ?? ""));
                                    ?>
                                    <tr>
                                        <td><span class="user-name"><span class="user-avatar <?= htmlspecialchars($avatarClass, ENT_QUOTES, "UTF-8") ?>"><?= htmlspecialchars(ownerInitials($fullname), ENT_QUOTES, "UTF-8") ?></span><?= htmlspecialchars($fullname !== "" ? $fullname : "—", ENT_QUOTES, "UTF-8") ?></span></td>
                                        <td><?= htmlspecialchars((string) ($user["username"] ?? "—"), ENT_QUOTES, "UTF-8") ?></td>
                                        <td><?= htmlspecialchars($department !== "" ? $department : "—", ENT_QUOTES, "UTF-8") ?></td>
                                        <td><?= htmlspecialchars($user_role_labels[$role] ?? ($role !== "" ? ucfirst($role) : "—"), ENT_QUOTES, "UTF-8") ?></td>
                                        <td><?= htmlspecialchars(ownerFormatDate($user["created_at"] ?? ""), ENT_QUOTES, "UTF-8") ?></td>
                                        <td>
                                            <div class="user-actions">
                                                <button class="btn btn-sm btn-update-user" type="button" data-bs-toggle="modal" data-bs-target="#editAccountModal"
                                                    data-user-id="<?= (int) ($user["user_id"] ?? 0) ?>"
                                                    data-fullname="<?= htmlspecialchars($fullname, ENT_QUOTES, "UTF-8") ?>"
                                                    data-username="<?= htmlspecialchars((string) ($user["username"] ?? ""), ENT_QUOTES, "UTF-8") ?>"
                                                    data-department="<?= htmlspecialchars($department, ENT_QUOTES, "UTF-8") ?>"
                                                    data-role="<?= htmlspecialchars($role, ENT_QUOTES, "UTF-8") ?>">Update</button>
                                                <form method="post" action="users.php" onsubmit="return confirm('Are you sure you want to delete this account? This action cannot be undone.');">
                                                    <input type="hidden" name="action" value="delete_account">
                                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($owner_account_csrf, ENT_QUOTES, "UTF-8") ?>">
                                                    <input type="hidden" name="user_id" value="<?= (int) ($user["user_id"] ?? 0) ?>">
                                                    <button class="btn btn-sm btn-delete-user" type="submit" <?= ((int) ($user["user_id"] ?? 0) === (int) ($_SESSION["user_id"] ?? 0) || (string) ($user["username"] ?? "") === (string) ($_SESSION["username"] ?? "")) ? "disabled title=\"You cannot delete your own account\"" : "" ?>>Delete</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="6">No registered users are available.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
            <div class="modal fade" id="createAccountModal" tabindex="-1" aria-labelledby="createAccountTitle" aria-hidden="true" data-reopen="<?= $account_error !== "" && $modal_to_reopen === "create" ? "true" : "false" ?>">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <form method="post" action="users.php">
                            <div class="modal-header">
                                <div><p class="today-label mb-1">TEAM MANAGEMENT</p><h2 class="modal-title fs-5" id="createAccountTitle">Create account</h2></div>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <?php if ($account_error !== "" && $modal_to_reopen === "create"): ?><p class="alert alert-danger" role="alert"><?= htmlspecialchars($account_error, ENT_QUOTES, "UTF-8") ?></p><?php endif; ?>
                                <input type="hidden" name="action" value="create_account">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($owner_account_csrf, ENT_QUOTES, "UTF-8") ?>">
                                <div class="mb-3"><label class="form-label" for="accountName">Name</label><input class="form-control" id="accountName" name="fullname" type="text" maxlength="50" autocomplete="name" required value="<?= htmlspecialchars($account_values["fullname"], ENT_QUOTES, "UTF-8") ?>"></div>
                                <div class="mb-3"><label class="form-label" for="accountUsername">Username</label><input class="form-control" id="accountUsername" name="username" type="text" maxlength="20" autocomplete="username" required value="<?= htmlspecialchars($account_values["username"], ENT_QUOTES, "UTF-8") ?>"></div>
                                <div class="mb-3"><label class="form-label" for="accountDepartment">Department</label><select class="form-select" id="accountDepartment" name="department" required><option value="">Choose a department</option><?php foreach (["admin" => "Admin", "layout" => "Layout", "production" => "Production", "qa" => "Quality Assurance", "owner" => "Owner"] as $value => $label): ?><option value="<?= $value ?>" <?= $account_values["department"] === $value ? "selected" : "" ?>><?= $label ?></option><?php endforeach; ?></select></div>
                                <div class="mb-3"><label class="form-label" for="accountRole">Role</label><select class="form-select" id="accountRole" name="role" required><option value="">Choose a role</option><?php foreach (["admin" => "Administrator", "layout" => "Layout", "production" => "Production", "qa" => "Quality assurance", "owner" => "Owner"] as $value => $label): ?><option value="<?= $value ?>" <?= $account_values["role"] === $value ? "selected" : "" ?>><?= $label ?></option><?php endforeach; ?></select></div>
                                <div class="mb-3"><label class="form-label" for="accountPassword">Password</label><input class="form-control" id="accountPassword" name="password" type="password" minlength="8" autocomplete="new-password" required></div>
                                <div><label class="form-label" for="accountConfirmPassword">Confirm password</label><input class="form-control" id="accountConfirmPassword" name="confirm_password" type="password" minlength="8" autocomplete="new-password" required></div>
                                <p class="form-text mb-0 mt-3">Usernames must be unique and 20 characters or fewer.</p>
                            </div>
                            <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" type="submit">Create account</button></div>
                        </form>
                    </div>
                </div>
            </div>
            <div class="modal fade" id="editAccountModal" tabindex="-1" aria-labelledby="editAccountTitle" aria-hidden="true" data-reopen="<?= $account_error !== "" && $modal_to_reopen === "edit" ? "true" : "false" ?>">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <form method="post" action="users.php">
                            <div class="modal-header">
                                <div><p class="today-label mb-1">TEAM MANAGEMENT</p><h2 class="modal-title fs-5" id="editAccountTitle">Update account</h2></div>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <?php if ($account_error !== "" && $modal_to_reopen === "edit"): ?><p class="alert alert-danger" role="alert"><?= htmlspecialchars($account_error, ENT_QUOTES, "UTF-8") ?></p><?php endif; ?>
                                <input type="hidden" name="action" value="update_account">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($owner_account_csrf, ENT_QUOTES, "UTF-8") ?>">
                                <input type="hidden" name="user_id" id="editAccountUserId" value="<?= htmlspecialchars((string) $edit_values["user_id"], ENT_QUOTES, "UTF-8") ?>">
                                <div class="mb-3"><label class="form-label" for="editAccountName">Name</label><input class="form-control" id="editAccountName" name="fullname" type="text" maxlength="50" autocomplete="name" required value="<?= htmlspecialchars($edit_values["fullname"], ENT_QUOTES, "UTF-8") ?>"></div>
                                <div class="mb-3"><label class="form-label" for="editAccountUsername">Username</label><input class="form-control" id="editAccountUsername" type="text" readonly value="<?= htmlspecialchars($edit_values["username"], ENT_QUOTES, "UTF-8") ?>"><div class="form-text">The login username is kept unchanged.</div></div>
                                <div class="mb-3"><label class="form-label" for="editAccountDepartment">Department</label><select class="form-select" id="editAccountDepartment" name="department" required><option value="">Choose a department</option><?php foreach (["admin" => "Admin", "layout" => "Layout", "production" => "Production", "qa" => "Quality Assurance", "owner" => "Owner"] as $value => $label): ?><option value="<?= $value ?>" <?= $edit_values["department"] === $value ? "selected" : "" ?>><?= $label ?></option><?php endforeach; ?></select></div>
                                <div class="mb-3"><label class="form-label" for="editAccountRole">Role</label><select class="form-select" id="editAccountRole" name="role" required><option value="">Choose a role</option><?php foreach (["admin" => "Administrator", "layout" => "Layout", "production" => "Production", "qa" => "Quality assurance", "owner" => "Owner"] as $value => $label): ?><option value="<?= $value ?>" <?= $edit_values["role"] === $value ? "selected" : "" ?>><?= $label ?></option><?php endforeach; ?></select></div>
                                <div class="mb-3"><label class="form-label" for="editAccountPassword">New password <span class="optional-label">(optional)</span></label><input class="form-control" id="editAccountPassword" name="password" type="password" minlength="8" autocomplete="new-password"></div>
                                <div><label class="form-label" for="editAccountConfirmPassword">Confirm new password</label><input class="form-control" id="editAccountConfirmPassword" name="confirm_password" type="password" minlength="8" autocomplete="new-password"></div>
                            </div>
                            <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" type="submit">Update account</button></div>
                        </form>
                    </div>
                </div>
            </div>
            <footer class="dashboard-footer">ISTILO owner workspace</footer>
        </main>
    </div>
    <script src="../bootstrap_template/js/bootstrap.bundle.min.js"></script>
    <script>
        (() => {
            const modalElement = document.getElementById("createAccountModal");
            const department = document.getElementById("accountDepartment");
            const role = document.getElementById("accountRole");
            department.addEventListener("change", () => { role.value = department.value; });
            role.addEventListener("change", () => { department.value = role.value; });
            if (modalElement.dataset.reopen === "true") {
                bootstrap.Modal.getOrCreateInstance(modalElement).show();
            }

            const editModal = document.getElementById("editAccountModal");
            const editDepartment = document.getElementById("editAccountDepartment");
            const editRole = document.getElementById("editAccountRole");
            document.querySelectorAll(".btn-update-user").forEach((button) => {
                button.addEventListener("click", () => {
                    document.getElementById("editAccountUserId").value = button.dataset.userId;
                    document.getElementById("editAccountName").value = button.dataset.fullname;
                    document.getElementById("editAccountUsername").value = button.dataset.username;
                    editDepartment.value = button.dataset.department;
                    editRole.value = button.dataset.role;
                    document.getElementById("editAccountPassword").value = "";
                    document.getElementById("editAccountConfirmPassword").value = "";
                });
            });
            editDepartment.addEventListener("change", () => { editRole.value = editDepartment.value; });
            editRole.addEventListener("change", () => { editDepartment.value = editRole.value; });
            if (editModal.dataset.reopen === "true") {
                bootstrap.Modal.getOrCreateInstance(editModal).show();
            }
        })();
    </script>
</body>
</html>
