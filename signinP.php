<?php
session_start();
include "connection.php";

$email = $_POST["e"];
$password = $_POST["p"];
$rememberme = $_POST["r"];

if (empty($email)) {
    echo ("Please Enter Your Email Address.");
} else if (empty($password)) {
    echo ("Please Enter Your Password.");
} else {

    $rs = Database::search("SELECT * FROM `user` WHERE `email`='" . $email . "' AND `password`='" . $password . "'");
    $n = $rs->num_rows;

    if ($n == 1) {

        $d = $rs->fetch_assoc();
        $_SESSION["u"] = $d;

        // ✅ set last activity cookie (15 minutes)
        setcookie("last_activity", time(), time() + (15 * 60), "/");

        // ✅ Remember me
        if ($rememberme == "true") {
            setcookie("email", $email, time() + (60 * 60 * 24 * 365), "/");
            setcookie("password", $password, time() + (60 * 60 * 24 * 365), "/");
        } else {
            setcookie("email", "", time() - 3600, "/");
            setcookie("password", "", time() - 3600, "/");
        }

        echo ("Success");
    } else {
        echo ("Invalid Username or Password.");
    }
}
?>