<?php
session_start();

header("Content-Type: application/json; charset=UTF-8");
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");

if (!isset($_SESSION["role"]) || $_SESSION["role"] !== "layout") {
    http_response_code(403);
    echo json_encode(["error" => "Your Layout session has expired.", "rows" => []]);
    exit();
}

require_once __DIR__ . DIRECTORY_SEPARATOR . "layout_backend.php";

echo json_encode(
    ["error" => $layout_incoming_error, "rows" => $layout_incoming_rows],
    JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
);
