<?php
if (isset($_POST["logout"])) {
    session_unset();
    session_destroy();
    header("Location: ../Login/html/login.php");
    exit();
}