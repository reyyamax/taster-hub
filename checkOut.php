<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "connection.php";
Database::setUpConnection();
$conn = Database::$connection;

function checkoutH($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function checkoutError($message)
{
    require "header.php";
    echo '<main class="container py-5"><div class="alert alert-danger shadow-sm">' . checkoutH($message) . '</div><a class="btn btn-primary" href="cart.php">Back to cart</a></main>';
    require "footer.php";
    exit();
}

function checkoutBaseUrl()
{
    $isHttps = !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off";
    $scheme = $isHttps ? "https" : "http";
    $host = $_SERVER["HTTP_HOST"] ?? "localhost";
    $folder = str_replace("\\", "/", dirname($_SERVER["SCRIPT_NAME"] ?? ""));
    $folder = ($folder === "/" || $folder === ".") ? "" : rtrim($folder, "/");
    return $scheme . "://" . $host . $folder;
}

if (!isset($_SESSION["u"]["email"])) {
    header("Location: login.php");
    exit();
}

$configPath = __DIR__ . DIRECTORY_SEPARATOR . "payhereConfig.php";
if (!is_file($configPath)) {
    checkoutError("payhereConfig.php is missing.");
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
    checkoutError("Set your PayHere merchant ID and merchant secret in payhereConfig.php.");
}

$email = trim((string)$_SESSION["u"]["email"]);
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    checkoutError("Your login session is invalid. Please sign in again.");
}
$safeEmail = $conn->real_escape_string($email);

$cartRs = $conn->query(
    "SELECT * FROM `cart` WHERE `user_email`='" . $safeEmail . "' ORDER BY `cart_id` ASC"
);
if (!$cartRs || $cartRs->num_rows === 0) {
    header("Location: cart.php");
    exit();
}

$addressDistrictId = 0;
$address = array();
$city = array();
$addressRs = $conn->query(
    "SELECT a.*, c.* FROM `user_has_address` a " .
        "INNER JOIN `city` c ON a.`city_city_id`=c.`city_id` " .
        "WHERE a.`user_email`='" . $safeEmail . "' LIMIT 1"
);
if ($addressRs && $addressRs->num_rows > 0) {
    $address = $addressRs->fetch_assoc();
    $addressDistrictId = (int)($address["district_district_id"] ?? 0);
    $city = $address;
}

$items = array();
$subtotal = 0;
$shippingTotal = 0;

while ($cartRow = $cartRs->fetch_assoc()) {
    $foodId = (int)($cartRow["food_id"] ?? 0);
    $requestedQty = max(1, (int)($cartRow["qty"] ?? 1));

    $foodRs = $conn->query("SELECT * FROM `food` WHERE `id`='" . $foodId . "' LIMIT 1");
    if (!$foodRs || $foodRs->num_rows !== 1) {
        continue;
    }

    $food = $foodRs->fetch_assoc();
    $stock = max(0, (int)($food["qty"] ?? 0));
    if ($stock < 1) {
        continue;
    }

    $qty = min($requestedQty, $stock);
    $price = max(0, (float)($food["price"] ?? 0));
    $delivery = $addressDistrictId === 2
        ? max(0, (float)($food["delivery_fee_colombo"] ?? 0))
        : max(0, (float)($food["delivery_fee_other"] ?? 0));
    $lineSubtotal = round($price * $qty, 2);
    $lineTotal = round($lineSubtotal + $delivery, 2);

    $subtotal += $lineSubtotal;
    $shippingTotal += $delivery;
    $items[] = array(
        "food_title" => (string)($food["title"] ?? "Food item"),
        "unit_price" => $price,
        "delivery_fee" => $delivery,
        "qty" => $qty,
        "line_total" => $lineTotal
    );
}

if (empty($items)) {
    checkoutError("Your cart has no available items to pay for.");
}

$grandTotal = round($subtotal + $shippingTotal, 2);
if ($grandTotal <= 0) {
    checkoutError("The payment amount is invalid.");
}

$user = $_SESSION["u"];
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
    checkoutError("Please complete your phone number and delivery address before paying.");
}

$orderId = uniqid("ORD_");
$currency = "LKR";
$amountForGateway = number_format($grandTotal, 2, ".", "");
$hash = strtoupper(md5(
    $merchantId .
        $orderId .
        $amountForGateway .
        $currency .
        strtoupper(md5($merchantSecret))
));
$baseUrl = checkoutBaseUrl();

$payment = array(
    "sandbox" => $isSandbox,
    "merchant_id" => $merchantId,
    "return_url" => $baseUrl . "/purchasingHistory.php",
    "cancel_url" => $baseUrl . "/cart.php",
    "notify_url" => $baseUrl . "/notify.php",
    "order_id" => $orderId,
    "items" => "Taster Hub cart (" . count($items) . " item" . (count($items) === 1 ? "" : "s") . ")",
    "currency" => $currency,
    "amount" => $amountForGateway,
    "hash" => $hash,
    "first_name" => $firstName,
    "last_name" => $lastName,
    "email" => $email,
    "phone" => $phone,
    "address" => $fullAddress,
    "city" => $cityName,
    "country" => "Sri Lanka"
);

require "header.php";
?>

<style>
.checkout-page {
    max-width: 860px;
    margin: 38px auto 64px;
    padding: 0 16px;
}

.checkout-card {
    overflow: hidden;
    border: 0;
    border-radius: 18px;
    box-shadow: 0 16px 38px rgba(15, 23, 42, .12);
}

.checkout-head {
    padding: 26px 30px;
    color: #fff;
    background: linear-gradient(135deg, #0d6efd, #0aa7d8);
}

.checkout-head h1 {
    margin: 0;
    font-size: 28px;
    font-weight: 800;
}

.checkout-body {
    padding: 26px 30px 30px;
    background: #fff;
}

.checkout-item {
    display: flex;
    justify-content: space-between;
    gap: 16px;
    padding: 14px 0;
    border-bottom: 1px solid #edf1f5;
}

.checkout-item:last-of-type {
    border-bottom: 0;
}

.checkout-item-title {
    color: #172033;
    font-weight: 800;
}

.checkout-item-meta {
    margin-top: 3px;
    color: #667085;
    font-size: 13px;
}

.checkout-total {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 20px;
    padding-top: 20px;
    border-top: 2px solid #e6edf7;
    color: #172033;
    font-size: 22px;
    font-weight: 800;
}

.checkout-note {
    margin-top: 16px;
    color: #667085;
    font-size: 13px;
    line-height: 1.55;
}

#payHereBtn {
    padding: 13px 18px;
    border: 0;
    border-radius: 10px;
    font-size: 16px;
    font-weight: 800;
}
</style>

<main class="checkout-page">
    <section class="checkout-card">
        <div class="checkout-head">
            <h1>Secure Checkout</h1>
            <p class="mb-0 mt-1 opacity-75">Review your order and continue to PayHere.</p>
        </div>
        <div class="checkout-body">
            <?php foreach ($items as $item) { ?>
            <div class="checkout-item">
                <div>
                    <div class="checkout-item-title"><?php echo checkoutH($item["food_title"]); ?></div>
                    <div class="checkout-item-meta">Rs. <?php echo number_format($item["unit_price"], 2); ?> ×
                        <?php echo $item["qty"]; ?> · Delivery Rs.
                        <?php echo number_format($item["delivery_fee"], 2); ?></div>
                </div>
                <strong>Rs. <?php echo number_format($item["line_total"], 2); ?></strong>
            </div>
            <?php } ?>

            <div class="checkout-total"><span>Total</span><span>Rs. <?php echo number_format($grandTotal, 2); ?></span>
            </div>
            <button class="btn btn-success w-100 mt-4" id="payHereBtn" type="button">Pay Now</button>
            <p class="checkout-note mb-0">After Sandbox payment approval, your invoices are created and the cart is
                cleared.</p>
        </div>
    </section>
</main>

<script type="text/javascript" src="https://www.payhere.lk/lib/payhere.js"></script>
<script>
(function() {
    "use strict";

    const payButton = document.getElementById("payHereBtn");
    const payment =
        <?php echo json_encode($payment, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;

    function saveCartInvoices(orderId) {
        const form = new FormData();
        form.append("o", orderId);

        fetch("saveCartInvoiceProcess.php", {
                method: "POST",
                body: form,
                credentials: "same-origin"
            })
            .then(function(response) {
                return response.text();
            })
            .then(function(text) {
                let result;
                try {
                    result = JSON.parse(text);
                } catch (error) {
                    throw new Error(text || "Could not create cart invoices.");
                }

                if (result.status !== "success") {
                    throw new Error(result.message || "Could not create cart invoices.");
                }

                if (result.first_invoice_order_id) {
                    window.location.assign("invoice.php?id=" + encodeURIComponent(result
                        .first_invoice_order_id));
                } else {
                    window.location.assign("purchasingHistory.php");
                }
            })
            .catch(function(error) {
                console.error("saveCartInvoices error:", error);
                alert("Invoice save failed: " + error.message);
                payButton.disabled = false;
                payButton.textContent = "Pay Now";
            });
    }

    payButton.addEventListener("click", function() {
        if (typeof payhere === "undefined") {
            alert("PayHere could not load. Check your internet connection.");
            return;
        }

        payButton.disabled = true;
        payButton.textContent = "Opening PayHere...";

        payhere.onCompleted = function(orderId) {
            saveCartInvoices(orderId);
        };

        payhere.onDismissed = function() {
            payButton.disabled = false;
            payButton.textContent = "Pay Now";
            alert("Payment was cancelled.");
        };

        payhere.onError = function(error) {
            console.error("PayHere error:", error);
            payButton.disabled = false;
            payButton.textContent = "Pay Now";
            alert("PayHere error: " + error);
        };

        payhere.startPayment(payment);
    });
}());
</script>

<?php require "footer.php"; ?>