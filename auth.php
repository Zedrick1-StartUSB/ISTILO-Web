<?php
session_start();
require_once __DIR__ . DIRECTORY_SEPARATOR . "dbconn.php";
require_once __DIR__ . DIRECTORY_SEPARATOR . "app_paths.php";


// Auth

if(isset($_SESSION["username"]) && isset($_SESSION["role"])){

    if($_SESSION["role"] == "admin"){
        header("Location: " . app_url("admin/admin_panel.php"));
        exit();
    }else if($_SESSION["role"] == "layout"){
        header("Location: " . app_url("layout/layout_work.php"));
        exit();
    }else if($_SESSION["role"] == "production"){
        header("Location: " . app_url("production/production.php"));
        exit();
    }else if($_SESSION["role"] == "qa"){
        header("Location: " . app_url("quality_inspect/quality_inspection.php"));
        exit();
    }else if($_SESSION["role"] == "owner"){
        header("Location: " . app_url("owner_features/dashboard.php"));
        exit();
    }
}

// Login

if(isset($_POST["login"])){
    $login_username = $_POST["username"];
    $login_password = $_POST["password"];

    $find_account = "SELECT * FROM users WHERE username = ?";
    $find_account_bind = $conn->prepare($find_account);

    if($find_account_bind){
        $find_account_bind->bind_param("s", $login_username);
        $find_account_bind->execute();

        $result = $find_account_bind->get_result();

        if($result->num_rows === 1){
            $user = $result->fetch_assoc();

            if(password_verify($login_password, $user['encrypted_password'])) {

                $_SESSION["user_id"]  = $user['user_id'] ?? $user['id'] ?? null;
                $_SESSION["username"] = $user['username'];
                $_SESSION["fullname"] = $user['fullname'];
                $_SESSION["role"] = $user["role"];

                if($_SESSION["role"] == "admin"){
                    header("Location: " . app_url("admin/admin_panel.php"));
                    exit();
                }else if($_SESSION["role"] == "layout"){
                    header("Location: " . app_url("layout/layout_work.php"));
                    exit();
                }else if($_SESSION["role"] == "production"){
                    header("Location: " . app_url("production/production.php"));
                    exit();
                }else if($_SESSION["role"] == "qa"){
                    header("Location: " . app_url("quality_inspect/quality_inspection.php"));
                    exit();
                }else if($_SESSION["role"] == "owner"){
                    header("Location: " . app_url("owner_features/dashboard.php"));
                    exit();
                }
            }
        }else{
            header("Location: login.php");
            exit();
        }
    }
}

?>
