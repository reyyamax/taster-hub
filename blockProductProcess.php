<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header("Content-Type: application/json; charset=UTF-8");
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

function blockProductReply($status, $message, $extra = array(), $httpCode = 200)
{
    http_response_code($httpCode);
    echo json_encode(array_merge(array("status" => $status, "message" => $message), $extra));
    exit();
}

function blockProductAdminIsValid($admin)
{
    if (!is_array($admin)) {
        return false;
    }

    return trim((string)($admin["fname"] ?? $admin["first_name"] ?? "")) !== "" ||
        trim((string)($admin["lname"] ?? $admin["last_name"] ?? "")) !== "" ||
        trim((string)($admin["email"] ?? "")) !== "";
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    blockProductReply("error", "Invalid request method.", array(), 405);
}

if (!isset($_SESSION["au"]) || !blockProductAdminIsValid($_SESSION["au"])) {
    unset($_SESSION["au"]);
    blockProductReply("error", "Administrator sign-in is required.", array(), 401);
}

$token = (string)($_POST["token"] ?? "");
$sessionToken = (string)($_SESSION["admin_products_action_token"] ?? "");
if ($token === "" || $sessionToken === "" || !hash_equals($sessionToken, $token)) {
    blockProductReply("error", "Your security token expired. Refresh the page and try again.", array(), 403);
}

$productId = (int)($_POST["id"] ?? 0);
if ($productId < 1) {
    blockProductReply("error", "A valid product ID is required.", array(), 422);
}

try {
    require_once "connection.php";
    Database::setUpConnection();
    $conn = Database::$connection;

    $find = $conn->prepare("SELECT `status_status_id` FROM `food` WHERE `id`=? LIMIT 1");
    if (!$find) {
        throw new RuntimeException("Could not prepare the product lookup.");
    }
    $find->bind_param("i", $productId);
    $find->execute();
    $currentStatusValue = 0;
    $find->bind_result($currentStatusValue);
    $found = $find->fetch();
    $find->close();

    if (!$found) {
        blockProductReply("error", "The selected product could not be found.", array(), 404);
    }

    $currentStatus = (int)$currentStatusValue;
    $newStatus = $currentStatus === 1 ? 2 : 1;

    $update = $conn->prepare("UPDATE `food` SET `status_status_id`=? WHERE `id`=? LIMIT 1");
    if (!$update) {
        throw new RuntimeException("Could not prepare the product update.");
    }
    $update->bind_param("ii", $newStatus, $productId);
    $saved = $update->execute();
    $update->close();

    if (!$saved) {
        throw new RuntimeException("The product status was not saved.");
    }

    $isActive = $newStatus === 1;
    blockProductReply(
        "success",
        $isActive ? "Product unblocked successfully." : "Product blocked successfully.",
        array("is_active" => $isActive)
    );
} catch (Throwable $error) {
    error_log("blockProductProcess.php: " . $error->getMessage());
    blockProductReply("error", "Could not update this product. Please try again.", array(), 500);
}