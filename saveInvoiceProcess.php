<?php
/*
 * LOCAL SANDBOX / VIVA MODE ONLY.
 * Called by the browser only after the PayHere Sandbox popup reports payment
 * approved. For a real deployed payment system, use verified notify.php.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "connection.php";
Database::setUpConnection();
$conn = Database::$connection;
header("Content-Type: text/plain; charset=UTF-8");

function invoiceReply($message)
{
    echo $message;
    exit();
}

function invoiceHasColumns($conn)
{
    static $hasSnapshots = null;

    if ($hasSnapshots !== null) {
        return $hasSnapshots;
    }

    $columns = array();
    $columnRs = $conn->query("SHOW COLUMNS FROM `invoice`");
    if ($columnRs) {
        while ($column = $columnRs->fetch_assoc()) {
            $columns[$column["Field"]] = true;
        }
    }

    $hasSnapshots = isset($columns["unit_price"], $columns["delivery_fee"], $columns["food_title"]);
    return $hasSnapshots;
}

if (!isset($_SESSION["u"]["email"])) {
    invoiceReply("Please login first.");
}

$orderId = trim((string)($_POST["o"] ?? ""));
$foodId = filter_var($_POST["i"] ?? null, FILTER_VALIDATE_INT);
$qty = filter_var($_POST["q"] ?? null, FILTER_VALIDATE_INT);
$buyerEmail = trim((string)$_SESSION["u"]["email"]);

if (!preg_match('/^[A-Za-z0-9_-]{1,100}$/', $orderId)) {
    invoiceReply("Invalid order ID.");
}
if ($foodId === false || $foodId < 1 || $qty === false || $qty < 1) {
    invoiceReply("Invalid food item or quantity.");
}
if (!filter_var($buyerEmail, FILTER_VALIDATE_EMAIL)) {
    invoiceReply("Invalid login session.");
}

$safeOrderId = $conn->real_escape_string($orderId);
$safeEmail = $conn->real_escape_string($buyerEmail);
$inTransaction = false;

try {
    $conn->begin_transaction();
    $inTransaction = true;

    $oldInvoiceRs = $conn->query(
        "SELECT `invoice_id`, `user_email` FROM `invoice` " .
            "WHERE `order_id`='" . $safeOrderId . "' LIMIT 1 FOR UPDATE"
    );
    if (!$oldInvoiceRs) {
        throw new RuntimeException("Could not check existing invoice.");
    }
    if ($oldInvoiceRs->num_rows > 0) {
        $oldInvoice = $oldInvoiceRs->fetch_assoc();
        $conn->commit();
        $inTransaction = false;
        invoiceReply(($oldInvoice["user_email"] ?? "") === $buyerEmail
            ? "success"
            : "This order ID already belongs to another customer.");
    }

    $foodRs = $conn->query(
        "SELECT * FROM `food` WHERE `id`='" . (int)$foodId . "' LIMIT 1 FOR UPDATE"
    );
    if (!$foodRs || $foodRs->num_rows !== 1) {
        throw new RuntimeException("Food item not found.");
    }
    $food = $foodRs->fetch_assoc();

    $availableQty = max(0, (int)($food["qty"] ?? 0));
    if ($qty > $availableQty) {
        $conn->rollback();
        $inTransaction = false;
        invoiceReply("Only " . $availableQty . " item(s) are available.");
    }

    $unitPrice = max(0, (float)($food["price"] ?? 0));
    $deliveryFee = max(0, (float)($food["delivery_fee_other"] ?? 0));

    $addressRs = $conn->query(
        "SELECT `city_city_id` FROM `user_has_address` " .
            "WHERE `user_email`='" . $safeEmail . "' LIMIT 1"
    );
    if ($addressRs && $addressRs->num_rows > 0) {
        $address = $addressRs->fetch_assoc();
        $cityId = (int)($address["city_city_id"] ?? 0);
        $cityRs = $conn->query(
            "SELECT `district_district_id` FROM `city` WHERE `city_id`='" . $cityId . "' LIMIT 1"
        );
        if ($cityRs && $cityRs->num_rows > 0) {
            $city = $cityRs->fetch_assoc();
            if ((int)($city["district_district_id"] ?? 0) === 2) {
                $deliveryFee = max(0, (float)($food["delivery_fee_colombo"] ?? $deliveryFee));
            }
        }
    }

    $lineTotal = round($unitPrice * $qty, 2);
    $grandTotal = round($lineTotal + $deliveryFee, 2);
    $safeDate = $conn->real_escape_string(
        (new DateTime("now", new DateTimeZone("Asia/Colombo")))->format("Y-m-d H:i:s")
    );

    if (invoiceHasColumns($conn)) {
        $safeTitle = $conn->real_escape_string((string)($food["title"] ?? "Food item"));
        $insertSql = "INSERT INTO `invoice` " .
            "(`order_id`,`date`,`total`,`unit_price`,`delivery_fee`,`qty`,`status`,`user_email`,`food_id`,`food_title`) VALUES (" .
            "'" . $safeOrderId . "','" . $safeDate . "','" . number_format($grandTotal, 2, ".", "") . "'," .
            "'" . number_format($unitPrice, 2, ".", "") . "','" . number_format($deliveryFee, 2, ".", "") . "'," .
            "'" . (int)$qty . "','1','" . $safeEmail . "','" . (int)$foodId . "','" . $safeTitle . "')";
    } else {
        $insertSql = "INSERT INTO `invoice` " .
            "(`order_id`,`date`,`total`,`qty`,`status`,`user_email`,`food_id`) VALUES (" .
            "'" . $safeOrderId . "','" . $safeDate . "','" . number_format($grandTotal, 2, ".", "") . "'," .
            "'" . (int)$qty . "','1','" . $safeEmail . "','" . (int)$foodId . "')";
    }

    if (!$conn->query($insertSql)) {
        throw new RuntimeException("Invoice insert failed: " . $conn->error);
    }

    $stockUpdated = $conn->query(
        "UPDATE `food` SET `qty`=`qty`-" . (int)$qty . " " .
            "WHERE `id`='" . (int)$foodId . "' AND `qty` >= " . (int)$qty
    );
    if (!$stockUpdated || $conn->affected_rows !== 1) {
        throw new RuntimeException("Could not update food stock.");
    }

    $conn->commit();
    $inTransaction = false;
    invoiceReply("success");
} catch (Throwable $error) {
    if ($inTransaction) {
        $conn->rollback();
    }

    error_log("saveInvoiceProcess.php: " . $error->getMessage());
    invoiceReply("Could not save invoice. Please try again.");
}