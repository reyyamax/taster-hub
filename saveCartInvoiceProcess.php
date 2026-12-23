<?php
/*
 * LOCAL SANDBOX / VIVA MODE ONLY.
 *
 * After PayHere Sandbox reports Payment Approved, this creates ONE invoice
 * header for the cart and stores every food line in invoice_item. invoice.php
 * then displays all cart items and the exact total paid.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "connection.php";
Database::setUpConnection();
$conn = Database::$connection;
header("Content-Type: application/json; charset=UTF-8");

function cartInvoiceReply($data)
{
    echo json_encode($data);
    exit();
}

function cartInvoiceHasHeaderSnapshots($conn)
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

function cartInvoiceItemsTableExists($conn)
{
    $tableRs = $conn->query("SHOW TABLES LIKE 'invoice_item'");
    return $tableRs && $tableRs->num_rows === 1;
}

if (!isset($_SESSION["u"]["email"])) {
    cartInvoiceReply(array("status" => "error", "message" => "Please login first."));
}

$orderId = trim((string)($_POST["o"] ?? ""));
$buyerEmail = trim((string)$_SESSION["u"]["email"]);

if (!preg_match('/^[A-Za-z0-9_-]{1,100}$/', $orderId)) {
    cartInvoiceReply(array("status" => "error", "message" => "Invalid order ID."));
}
if (!filter_var($buyerEmail, FILTER_VALIDATE_EMAIL)) {
    cartInvoiceReply(array("status" => "error", "message" => "Invalid login session."));
}
if (!cartInvoiceItemsTableExists($conn)) {
    cartInvoiceReply(array(
        "status" => "error",
        "message" => "Run cart_invoice_items_setup.sql once in HeidiSQL before checkout."
    ));
}

$safeOrderId = $conn->real_escape_string($orderId);
$safeEmail = $conn->real_escape_string($buyerEmail);
$inTransaction = false;

try {
    $conn->begin_transaction();
    $inTransaction = true;

    /* A double callback must not create a second cart invoice. */
    $existingRs = $conn->query(
        "SELECT `invoice_id`, `order_id` FROM `invoice` " .
            "WHERE `order_id`='" . $safeOrderId . "' LIMIT 1 FOR UPDATE"
    );
    if (!$existingRs) {
        throw new RuntimeException("Could not check existing cart invoice: " . $conn->error);
    }
    if ($existingRs->num_rows > 0) {
        $existing = $existingRs->fetch_assoc();
        $conn->commit();
        $inTransaction = false;
        cartInvoiceReply(array(
            "status" => "success",
            "first_invoice_order_id" => $existing["order_id"]
        ));
    }

    $addressDistrictId = 0;
    $addressRs = $conn->query(
        "SELECT c.`district_district_id` FROM `user_has_address` a " .
            "INNER JOIN `city` c ON a.`city_city_id`=c.`city_id` " .
            "WHERE a.`user_email`='" . $safeEmail . "' LIMIT 1"
    );
    if ($addressRs && $addressRs->num_rows > 0) {
        $address = $addressRs->fetch_assoc();
        $addressDistrictId = (int)($address["district_district_id"] ?? 0);
    }

    $cartRs = $conn->query(
        "SELECT * FROM `cart` WHERE `user_email`='" . $safeEmail . "' " .
            "ORDER BY `cart_id` ASC FOR UPDATE"
    );
    if (!$cartRs || $cartRs->num_rows < 1) {
        throw new RuntimeException("Your cart is empty.");
    }

    $cartItems = array();
    while ($cartItem = $cartRs->fetch_assoc()) {
        $cartItems[] = $cartItem;
    }

    $items = array();
    $subtotal = 0;
    $deliveryTotal = 0;
    $totalQty = 0;

    /* Lock stock and recalculate every price on the server. */
    foreach ($cartItems as $cartItem) {
        $foodId = (int)($cartItem["food_id"] ?? 0);
        $qty = max(1, (int)($cartItem["qty"] ?? 1));

        $foodRs = $conn->query(
            "SELECT * FROM `food` WHERE `id`='" . $foodId . "' LIMIT 1 FOR UPDATE"
        );
        if (!$foodRs || $foodRs->num_rows !== 1) {
            throw new RuntimeException("A food item in the cart no longer exists.");
        }

        $food = $foodRs->fetch_assoc();
        $stock = max(0, (int)($food["qty"] ?? 0));
        if ($qty > $stock) {
            throw new RuntimeException(
                "Only " . $stock . " item(s) are available for " . ($food["title"] ?? "this food") . "."
            );
        }

        $unitPrice = max(0, (float)($food["price"] ?? 0));
        $deliveryFee = $addressDistrictId === 2
            ? max(0, (float)($food["delivery_fee_colombo"] ?? 0))
            : max(0, (float)($food["delivery_fee_other"] ?? 0));
        $lineTotal = round($unitPrice * $qty, 2); /* Food total only; delivery is separate. */

        $subtotal += $lineTotal;
        $deliveryTotal += $deliveryFee;
        $totalQty += $qty;

        $items[] = array(
            "cart_id" => (int)($cartItem["cart_id"] ?? 0),
            "food_id" => $foodId,
            "food_title" => (string)($food["title"] ?? "Food item"),
            "qty" => $qty,
            "unit_price" => $unitPrice,
            "delivery_fee" => $deliveryFee,
            "line_total" => $lineTotal
        );
    }

    $grandTotal = round($subtotal + $deliveryTotal, 2);
    $safeDate = $conn->real_escape_string(
        (new DateTime("now", new DateTimeZone("Asia/Colombo")))->format("Y-m-d H:i:s")
    );

    /*
     * The existing invoice table remains the order header so purchasingHistory
     * and invoice.php continue to work. food_id uses the first food only for
     * legacy compatibility; invoice_item holds every actual cart line.
     */
    $firstFoodId = (int)$items[0]["food_id"];
    $cartTitle = "Cart Order (" . count($items) . " item" . (count($items) === 1 ? "" : "s") . ")";

    if (cartInvoiceHasHeaderSnapshots($conn)) {
        $safeCartTitle = $conn->real_escape_string($cartTitle);
        $headerSql = "INSERT INTO `invoice` " .
            "(`order_id`,`date`,`total`,`unit_price`,`delivery_fee`,`qty`,`status`,`user_email`,`food_id`,`food_title`) VALUES (" .
            "'" . $safeOrderId . "','" . $safeDate . "','" . number_format($grandTotal, 2, ".", "") . "'," .
            "'" . number_format($subtotal, 2, ".", "") . "','" . number_format($deliveryTotal, 2, ".", "") . "'," .
            "'" . $totalQty . "','1','" . $safeEmail . "','" . $firstFoodId . "','" . $safeCartTitle . "')";
    } else {
        $headerSql = "INSERT INTO `invoice` " .
            "(`order_id`,`date`,`total`,`qty`,`status`,`user_email`,`food_id`) VALUES (" .
            "'" . $safeOrderId . "','" . $safeDate . "','" . number_format($grandTotal, 2, ".", "") . "'," .
            "'" . $totalQty . "','1','" . $safeEmail . "','" . $firstFoodId . "')";
    }

    if (!$conn->query($headerSql)) {
        throw new RuntimeException("Could not create cart invoice header: " . $conn->error);
    }
    $invoiceId = (int)$conn->insert_id;

    foreach ($items as $item) {
        $safeTitle = $conn->real_escape_string($item["food_title"]);
        $itemSql = "INSERT INTO `invoice_item` " .
            "(`invoice_id`,`food_id`,`food_title`,`unit_price`,`qty`,`delivery_fee`,`line_total`) VALUES (" .
            "'" . $invoiceId . "','" . (int)$item["food_id"] . "','" . $safeTitle . "'," .
            "'" . number_format((float)$item["unit_price"], 2, ".", "") . "','" . (int)$item["qty"] . "'," .
            "'" . number_format((float)$item["delivery_fee"], 2, ".", "") . "','" . number_format((float)$item["line_total"], 2, ".", "") . "')";

        if (!$conn->query($itemSql)) {
            throw new RuntimeException("Could not create a cart invoice item: " . $conn->error);
        }

        $foodId = (int)$item["food_id"];
        $qty = (int)$item["qty"];
        $stockRs = $conn->query(
            "UPDATE `food` SET `qty`=`qty`-" . $qty . " " .
                "WHERE `id`='" . $foodId . "' AND `qty` >= " . $qty
        );
        if (!$stockRs || $conn->affected_rows !== 1) {
            throw new RuntimeException("Could not update food stock.");
        }

        $cartId = (int)$item["cart_id"];
        $deleteRs = $conn->query(
            "DELETE FROM `cart` WHERE `cart_id`='" . $cartId . "' " .
                "AND `user_email`='" . $safeEmail . "'"
        );
        if (!$deleteRs) {
            throw new RuntimeException("Could not clear the paid cart item.");
        }
    }

    $conn->commit();
    $inTransaction = false;

    cartInvoiceReply(array(
        "status" => "success",
        "first_invoice_order_id" => $orderId
    ));
} catch (Throwable $error) {
    if ($inTransaction) {
        $conn->rollback();
    }

    error_log("saveCartInvoiceProcess.php: " . $error->getMessage());
    cartInvoiceReply(array("status" => "error", "message" => $error->getMessage()));
}