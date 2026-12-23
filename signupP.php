<?php

include "connection.php";

$first_name = $_POST["fname"];
$last_name = $_POST["lname"];
$email = $_POST["email"];
$mobile = $_POST["mobile"];
$password = $_POST["password"];

if (empty($first_name)) {
    echo ("Please Enter Your First Name.");
} else if (strlen($first_name) > 50) {
    echo ("First Name Must Contain LOWER THAN 50 characters.");
} else if (empty($last_name)) {
    echo ("Please Enter Your Last Name.");
} else if (strlen($last_name) > 50) {
    echo ("Last Name Must Contain LOWER THAN 50 characters.");
} else if (empty($email)) {
    echo ("Please Enter Your Email Address.");
} else if (strlen($email) > 100) {
    echo ("Email Address Must Contain LOWER THAN 100 characters.");
} else if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo ("Invalid Email Address.");
} else if (empty($password)) {
    echo ("Please Enter Your Password.");
} else if (strlen($password) < 5 || strlen($password) > 20) {
    echo ("Password Must Contain 5 to 20 Characters.");
} else if (empty($mobile)) {
    echo ("Please Enter Your Mobile Number.");
} else if (strlen($mobile) != 10) {
    echo ("Mobile Number Must Contain 10 characters.");
} else if (!preg_match("/07[0,1,2,4,5,6,7,8]{1}[0-9]{7}/", $mobile)) {
    echo ("Invalid Mobile Number.");
} else {

    $rs = Database::search("SELECT * FROM `user` WHERE `email`='" . $email . "' OR `mobile`='" . $mobile ."'
    ");
    $n = $rs->num_rows;

    if ($n > 0) {
        echo ("User with the same Email Address or same Mobile Number already exists.");
    } else {

        $d = new DateTime();
        $tz = new DateTimeZone("Asia/Colombo");
        $d->setTimezone($tz);
        $date = $d->format("Y-m-d H:i:s");

        Database::iud("INSERT INTO `user`
        (`first_name`,`last_name`,`email`,`password`,`mobile`,`joined_date`,`status_status_id`) VALUES 
        ('" . $first_name . "','" . $last_name . "','" . $email . "','" . $password . "','" . $mobile . "','" . $date . "','1')");

        echo ("success");
    }
}

?>