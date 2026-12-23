<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

unset($_SESSION["au"]);

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Location: adminSignin.php", true, 303);
exit();