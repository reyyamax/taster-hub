<?php


if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "connection.php";
Database::setUpConnection();
$conn = Database::$connection;
header("Content-Type: application/json; charset=UTF-8");

function buyNowReply($data)
{
    echo json_encode($data);
    exit();
}

function buyNowFail($message)
{
    buyNowReply(array("status" => "error", "message" => $message));
}

function buyNowBaseUrl()
{
    $isHttps = !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off";
    $scheme = $isHttps ? "https" : "http";
    $host = $_SERVER["HTTP_HOST"] ?? "localhost";
    $folder = str_replace("\\", "/", dirname($_SERVER["SCRIPT_NAME"] ?? ""));
    $folder = ($folder === "/" || $folder === ".") ? "" : rtrim($folder, "/");
    return $scheme . "://" . $host . $folder;
}

if (!isset($_SESSION["u"]["email"])) {
    buyNowFail("Please login first.");
}

$configPath = __DIR__ . DIRECTORY_SEPARATOR . "payhereConfig.php";
if (!is_file($configPath)) {
    buyNowFail("payhereConfig.php is missing.");
}

$payhereConfig = require $configPath;
$merchantId = trim((string)($payhereConfig["merchant_id"] ?? ""));
$merchantSecret = trim((string)($payhereConfig["merchant_secret"] ?? ""));
$isSandbox = !isset($payhereConfig["sandbox"]) || $payhereConfig["sandbox"] !== false;

if (
    $merchantId === "" ||
    $merchantSecret === "" ||
    strpos($merchantId, "PASTE_") === 0 ||
    strpos($merchantSecret, "PASTE_") === 0
) {
    buyNowFail("Set your PayHere merchant ID and merchant secret in payhereConfig.php.");
}

$foodId = filter_var($_GET["id"] ?? null, FILTER_VALIDATE_INT);
$qty = filter_var($_GET["qty"] ?? null, FILTER_VALIDATE_INT);
if ($foodId === false || $foodId < 1 || $qty === false || $qty < 1) {
    buyNowFail("Invalid food item or quantity.");
}

$user = $_SESSION["u"];
$email = trim((string)($user["email"] ?? ""));
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    buyNowFail("Invalid login session.");
}

$safeEmail = $conn->real_escape_string($email);
$foodRs = $conn->query("SELECT * FROM `food` WHERE `id`='" . (int)$foodId . "' LIMIT 1");
if (!$foodRs || $foodRs->num_rows !== 1) {
    buyNowFail("Food item not found.");
}
$food = $foodRs->fetch_assoc();

$stock = max(0, (int)($food["qty"] ?? 0));
if ($stock < 1) {
    buyNowFail("This food item is out of stock.");
}
if ($qty > $stock) {
    buyNowFail("Only " . $stock . " item(s) are available.");
}

$addressRs = $conn->query(
    "SELECT * FROM `user_has_address` WHERE `user_email`='" . $safeEmail . "' LIMIT 1"
);
if (!$addressRs || $addressRs->num_rows !== 1) {
    buyNowFail("Please save your delivery address before buying.");
}
$address = $addressRs->fetch_assoc();
$cityId = (int)($address["city_city_id"] ?? 0);

$cityRs = $conn->query("SELECT * FROM `city` WHERE `city_id`='" . $cityId . "' LIMIT 1");
if (!$cityRs || $cityRs->num_rows !== 1) {
    buyNowFail("Delivery city was not found.");
}
$city = $cityRs->fetch_assoc();

$unitPrice = max(0, (float)($food["price"] ?? 0));
$lineTotal = round($unitPrice * $qty, 2);
$deliveryFee = (int)($city["district_district_id"] ?? 0) === 2
    ? max(0, (float)($food["delivery_fee_colombo"] ?? 0))
    : max(0, (float)($food["delivery_fee_other"] ?? 0));
$amount = round($lineTotal + $deliveryFee, 2);

if ($amount <= 0) {
    buyNowFail("Payment amount is invalid.");
}

$firstName = trim((string)($user["first_name"] ?? $user["fname"] ?? "Customer"));
$lastName = trim((string)($user["last_name"] ?? $user["lname"] ?? ""));
$phone = trim((string)($user["mobile"] ?? $user["phone"] ?? ""));
$line1 = trim((string)($address["line1"] ?? ""));
$line2 = trim((string)($address["line2"] ?? ""));
$fullAddress = trim($line1 . ($line2 !== "" ? ", " . $line2 : ""));
if ($fullAddress === "") {
    $fullAddress = trim((string)($user["address"] ?? ""));
}
$cityName = trim((string)($city["city_name"] ?? ""));
if ($cityName === "") {
    $cityName = trim((string)($user["city"] ?? ""));
}

if ($phone === "" || $fullAddress === "" || $cityName === "") {
    buyNowFail("Please complete your phone number and delivery address before paying.");
}


$orderId = uniqid("ORD_");
$currency = "LKR";
$amountForGateway = number_format($amount, 2, ".", "");
$hash = strtoupper(md5(
    $merchantId .
        $orderId .
        $amountForGateway .
        $currency .
        strtoupper(md5($merchantSecret))
));

$baseUrl = buyNowBaseUrl();

buyNowReply(array(
    "status" => "success",
    "sandbox" => $isSandbox,
    "mid" => $merchantId,
    "order_id" => $orderId,
    "item" => (string)($food["title"] ?? "Food item"),
    "amount" => $amountForGateway,
    "currency" => $currency,
    "hash" => $hash,
    "fname" => $firstName,
    "lname" => $lastName,
    "email" => $email,
    "phone" => $phone,
    "address" => $fullAddress,
    "city" => $cityName,
    "country" => "Sri Lanka",
    "delivery_address" => $fullAddress,
    "delivery_city" => $cityName,
    "delivery_country" => "Sri Lanka",
    "return_url" => $baseUrl . "/invoice.php?id=" . rawurlencode($orderId),
    "cancel_url" => $baseUrl . "/singleProductView.php?id=" . (int)$foodId,
    "notify_url" => $baseUrl . "/notify.php"
));