<?php
session_start();

require_once __DIR__ . DIRECTORY_SEPARATOR . ".." . DIRECTORY_SEPARATOR . "logout.php";

if (!isset($_SESSION["role"]) || $_SESSION["role"] !== "layout") {
    header("Location: ../Login/html/login.php");
    exit();
}

header("Location: layout_work.php");
exit();
