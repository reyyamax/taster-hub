<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "connection.php";
require_once "payhereOrderHelper.php";
Database::setUpConnection();
$conn = Database::$connection;

function paymentResultH($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function paymentResultError($message)
{
    include "header.php";
    echo '<main class="container py-5"><div class="alert alert-danger text-center shadow-sm">' . paymentResultH($message) . '</div><div class="text-center"><a class="btn btn-primary" href="home.php">Back to Home</a></div></main>';
    include "footer.php";
    exit();
}

if (!isset($_SESSION["u"]["email"])) {
    header("Location: login.php");
    exit();
}

$orderId = trim((string)($_GET["order_id"] ?? ""));
if (!preg_match('/^[A-Za-z0-9_-]{1,100}$/', $orderId)) {
    paymentResultError("Invalid payment order.");
}

try {
    payhereOrderRequireTables($conn);
} catch (Throwable $error) {
    paymentResultError($error->getMessage());
}

$email = trim((string)$_SESSION["u"]["email"]);
$safeOrderId = $conn->real_escape_string($orderId);
$safeEmail = $conn->real_escape_string($email);
$orderRs = $conn->query(
    "SELECT * FROM `payhere_order` WHERE `order_id`='" . $safeOrderId . "' " .
        "AND `user_email`='" . $safeEmail . "' LIMIT 1"
);
if (!$orderRs || $orderRs->num_rows !== 1) {
    paymentResultError("Payment order not found or access denied.");
}
$order = $orderRs->fetch_assoc();

$itemRs = $conn->query(
    "SELECT * FROM `payhere_order_item` WHERE `order_id`='" . $safeOrderId . "' ORDER BY `line_no` ASC"
);
$items = array();
if ($itemRs) {
    while ($item = $itemRs->fetch_assoc()) {
        $items[] = $item;
    }
}

$status = (string)($order["payment_status"] ?? "pending");
if ($status === "paid" && count($items) === 1 && !empty($items[0]["invoice_order_id"])) {
    header("Location: invoice.php?id=" . rawurlencode($items[0]["invoice_order_id"]));
    exit();
}

if ($status === "pending") {
    header("Refresh: 3");
}

$statusView = array(
    "pending" => array("Verifying payment", "info", "PayHere is confirming your payment. This page refreshes automatically."),
    "paid" => array("Payment successful", "success", "Your verified invoice has been created."),
    "cancelled" => array("Payment cancelled", "warning", "No invoice was created."),
    "failed" => array("Payment failed", "danger", "No invoice was created. You may try again."),
    "chargedback" => array("Payment reversed", "danger", "This payment was reported as reversed."),
    "paid_stock_issue" => array("Payment needs support", "warning", "Payment was received, but stock needs manual review. Please contact support."),
    "unknown" => array("Payment status unavailable", "secondary", "Please check your purchase history shortly.")
);
$view = $statusView[$status] ?? $statusView["unknown"];

include "header.php";
?>

<style>
.payment-result {
    max-width: 720px;
    margin: 55px auto 70px;
    padding: 0 16px;
}

.payment-result-card {
    padding: 35px;
    border: 0;
    border-radius: 20px;
    background: #fff;
    box-shadow: 0 17px 42px rgba(15, 23, 42, .13);
    text-align: center;
}

.payment-result-card h1 {
    margin: 0 0 10px;
    color: #172033;
    font-size: 29px;
    font-weight: 800;
}

.payment-result-card p {
    color: #667085;
    line-height: 1.7;
}

.payment-lines {
    margin: 25px 0;
    border-top: 1px solid #e7edf5;
    text-align: left;
}

.payment-line {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    align-items: center;
    padding: 14px 0;
    border-bottom: 1px solid #e7edf5;
}

.payment-line strong {
    color: #172033;
}

.payment-line span {
    color: #667085;
    font-size: 13px;
}
</style>

<main class="payment-result">
    <section class="payment-result-card">
        <div class="alert alert-<?php echo paymentResultH($view[1]); ?> mb-4">
            <strong><?php echo paymentResultH($view[0]); ?></strong>
        </div>
        <h1><?php echo paymentResultH($view[0]); ?></h1>
        <p><?php echo paymentResultH($view[2]); ?></p>
        <p class="small mb-0 text-muted">Order reference: <?php echo paymentResultH($orderId); ?></p>

        <?php if ($status === "paid" && count($items) > 1) { ?>
        <div class="payment-lines">
            <?php foreach ($items as $item) { ?>
            <div class="payment-line">
                <div><strong><?php echo paymentResultH($item["food_title"] ?? "Food item"); ?></strong><br><span>Qty:
                        <?php echo (int)($item["qty"] ?? 0); ?></span></div>
                <?php if (!empty($item["invoice_order_id"])) { ?>
                <a class="btn btn-sm btn-outline-primary"
                    href="invoice.php?id=<?php echo rawurlencode($item["invoice_order_id"]); ?>">View Invoice</a>
                <?php } ?>
            </div>
            <?php } ?>
        </div>
        <?php } ?>

        <?php if ($status === "pending") { ?>
        <div class="spinner-border text-primary my-3" role="status"><span class="visually-hidden">Verifying
                payment</span></div>
        <?php } ?>

        <div class="d-flex flex-wrap justify-content-center gap-2 mt-4">
            <?php if ($status === "paid") { ?>
            <a class="btn btn-primary" href="purchasingHistory.php">View Purchase History</a>
            <?php } elseif ($status === "failed" || $status === "cancelled") { ?>
            <a class="btn btn-primary" href="cart.php">Return to Cart</a>
            <?php } else { ?>
            <a class="btn btn-outline-primary" href="purchasingHistory.php">Check Purchase History</a>
            <?php } ?>
            <a class="btn btn-outline-secondary" href="home.php">Home</a>
        </div>
    </section>
</main>

<?php include "footer.php"; ?>