<?php

include "connection.php";
include "Exception.php";
include "PHPMailer.php";
include "SMTP.php";

use PHPMailer\PHPMailer\PHPMailer;

if (isset($_GET["e"])) {
    $email = $_GET["e"];

    $rs = Database::search("SELECT * FROM `user` WHERE `email` = '" . $email . "'");
    $n = $rs->num_rows;

    if ($n == 1) {

        $code = uniqid();
        Database::search("UPDATE `user` SET `verification_code` = '" . $code . "' WHERE `email` = '" . $email . "' ");


        $mail = new PHPMailer;
        $mail->IsSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'mohomedraihan321@gmail.com';
        $mail->Password = 'bqrh fjlx kctt idbj';
        $mail->SMTPSecure = 'tls';
        $mail->Port = 587;
        $mail->setFrom('mohomedraihan321@gmail.com', 'Taster Hub Password Reset');
        $mail->addReplyTo('mohomedraihan321@gmail.com', 'Taster Hub Password Reset');
        $mail->addAddress($email);
        $mail->isHTML(true);
        $mail->Subject = 'Taster Hub: Password Reset Verification Code';


        $bodyContent = '
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <style>
                .f-body {
                    font-family: Arial, sans-serif;
                    background-color: #f4f4f4;
                    margin: 0;
                    padding: 0;
                }
                .email-container {
                    background-color: #ffffff;
                    width: 100%;
                    max-width: 600px;
                    margin: 20px auto;
                    border-radius: 8px;
                    box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
                    overflow: hidden;
                }
                .email-header {
                    background-color: #ff5722;
                    color: #ffffff;
                    text-align: center;
                    padding: 20px;
                    font-size: 24px;
                }
                .email-body {
                    padding: 20px;
                    font-size: 16px;
                    line-height: 1.5;
                    color: #333333;
                }
                .email-body h1 {
                    color: #ff5722;
                    font-size: 22px;
                    margin-bottom: 20px;
                }
                .email-body p {
                    margin: 0 0 20px;
                }
                .verification-code {
                    display: inline-block;
                    background-color: #f9f9f9;
                    border: 1px solid #dddddd;
                    padding: 10px 20px;
                    font-size: 18px;
                    color: #333333;
                    letter-spacing: 2px;
                    margin: 20px 0;
                    color: #28a745; 
                }
                .email-footer {
                    background-color: #eeeeee;
                    padding: 20px;
                    text-align: center;
                    font-size: 14px;
                    color: #777777;
                }
            </style>
        </head>
        <body class="f-body">
            <div class="email-container">
                <div class="email-header">
                    Taster Hub - Password Reset
                </div>
                <div class="email-body">
                    <h1>Your Verification Code</h1>
                    <p>Hello,</p>
                    <p>You recently requested to reset your password for your Taster Hub account. Please use the verification code below to reset it:</p>
                    <div class="verification-code">' . $code . '</div>
                    <p>If you did not request a password reset, please ignore this email or contact support if you have questions.</p>
                    <p>Thank you,<br>Taster Hub Team</p>
                </div>
                <div class="email-footer">
                    &copy; ' . date("Y") . ' Taster Hub. All rights reserved.<br>
                    <a href="https://www.tasterhub.com" style="color: #ff5722; text-decoration: none;">Visit our website</a>
                </div>
            </div>
        </body>
        </html>';

        $mail->Body = $bodyContent;


        if (!$mail->send()) {
            echo 'verification code sending failed';
        } else {
            echo 'Success';
        }
    } else {
        echo 'Email address not found.';
    }
} else {
    echo 'Please enter your email address.';
}
