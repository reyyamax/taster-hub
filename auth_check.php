<?php
session_start();

if (!isset($_SESSION["u"])) {
    header("Location: signin.php");
    exit();
}

if (isset($_COOKIE["last_activity"])) {
    $inactive_time = time() - $_COOKIE["last_activity"];

    if ($inactive_time > (15 * 60)) { // 15 minutes
        session_unset();
        session_destroy();
        setcookie("last_activity", "", time() - 3600, "/");
        header("Location: signin.php?timeout=1");
        exit();
    } else {
        // refresh cookie
        setcookie("last_activity", time(), time() + (15 * 60), "/");
    }
} else {
    header("Location: signin.php");
    exit();
}
?>