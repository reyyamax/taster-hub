<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "connection.php";
Database::setUpConnection();
$conn = Database::$connection;

if (!isset($_SESSION["u"]["email"])) {
    header("Location: signin.php");
    exit();
}

function cartH($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function cartImageUrl($storedPath)
{
    $storedPath = trim(str_replace("\\", "/", (string)$storedPath));
    $storedPath = preg_replace('#/+#', '/', $storedPath);

    if ($storedPath === "" || $storedPath === "add_p.png") {
        return "resources/add_p.png";
    }

    if (strpos($storedPath, "resources/") === 0) {
        return $storedPath;
    }

    return "resources/food_images/" . rawurlencode(basename($storedPath));
}

$email = trim((string)$_SESSION["u"]["email"]);
$safeEmail = $conn->real_escape_string($email);

/* Clear cart after a completed cart checkout, if your checkout redirects here. */
if (isset($_GET["clear"], $_GET["order"]) && $_GET["clear"] === "1") {
    Database::iud("DELETE FROM `cart` WHERE `user_email`='" . $safeEmail . "'");
    $_SESSION["last_order_id"] = $_GET["order"];
    header("Location: cart.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (isset($_POST["remove_cart_id"])) {
        $cartId = filter_var($_POST["remove_cart_id"], FILTER_VALIDATE_INT);
        if ($cartId && $cartId > 0) {
            Database::iud(
                "DELETE FROM `cart` WHERE `cart_id`='" . (int)$cartId . "' " .
                "AND `user_email`='" . $safeEmail . "'"
            );
        }
        header("Location: cart.php");
        exit();
    }

    if (isset($_POST["update_cart_id"], $_POST["qty"])) {
        $cartId = filter_var($_POST["update_cart_id"], FILTER_VALIDATE_INT);
        $requestedQty = filter_var($_POST["qty"], FILTER_VALIDATE_INT);
        $requestedQty = ($requestedQty === false || $requestedQty < 1) ? 1 : $requestedQty;

        $cartItemRs = Database::search(
            "SELECT `food_id` FROM `cart` WHERE `cart_id`='" . (int)$cartId . "' " .
            "AND `user_email`='" . $safeEmail . "' LIMIT 1"
        );

        if ($cartItemRs && $cartItemRs->num_rows > 0) {
            $cartItem = $cartItemRs->fetch_assoc();
            $foodId = (int)$cartItem["food_id"];
            $foodRs = Database::search("SELECT `qty` FROM `food` WHERE `id`='" . $foodId . "' LIMIT 1");

            if ($foodRs && $foodRs->num_rows > 0) {
                $availableQty = (int)$foodRs->fetch_assoc()["qty"];
                $newQty = min($requestedQty, max(1, $availableQty));

                Database::iud(
                    "UPDATE `cart` SET `qty`='" . $newQty . "' " .
                    "WHERE `cart_id`='" . (int)$cartId . "' AND `user_email`='" . $safeEmail . "'"
                );
            }
        }

        header("Location: cart.php");
        exit();
    }
}

$addressDistrictId = 0;
$addressRs = Database::search(
    "SELECT c.`district_district_id` AS district_id " .
    "FROM `user_has_address` a INNER JOIN `city` c ON a.`city_city_id`=c.`city_id` " .
    "WHERE a.`user_email`='" . $safeEmail . "' LIMIT 1"
);
if ($addressRs && $addressRs->num_rows > 0) {
    $addressDistrictId = (int)$addressRs->fetch_assoc()["district_id"];
}

$cartRs = Database::search(
    "SELECT * FROM `cart` WHERE `user_email`='" . $safeEmail . "' ORDER BY `cart_id` DESC"
);

$cartItems = array();
$subtotal = 0;
$shippingTotal = 0;
$totalPieces = 0;

if ($cartRs) {
    while ($cartRow = $cartRs->fetch_assoc()) {
        $cartId = (int)$cartRow["cart_id"];
        $foodId = (int)$cartRow["food_id"];
        $qty = max(1, (int)$cartRow["qty"]);

        $foodRs = Database::search("SELECT * FROM `food` WHERE `id`='" . $foodId . "' LIMIT 1");

        if (!$foodRs || $foodRs->num_rows === 0) {
            $cartItems[] = array("missing" => true, "cart_id" => $cartId);
            continue;
        }

        $food = $foodRs->fetch_assoc();
        $price = (float)($food["price"] ?? 0);
        $stock = max(0, (int)($food["qty"] ?? 0));
        $safeQty = min($qty, max(1, $stock));
        $delivery = $addressDistrictId === 2
            ? (float)($food["delivery_fee_colombo"] ?? 0)
            : (float)($food["delivery_fee_other"] ?? 0);

        $imagePath = "";
        $imageRs = Database::search("SELECT `img_path` FROM `food_image` WHERE `food_id`='" . $foodId . "' LIMIT 1");
        if ($imageRs && $imageRs->num_rows > 0) {
            $imagePath = $imageRs->fetch_assoc()["img_path"] ?? "";
        }

        $lineSubtotal = $price * $safeQty;
        $lineTotal = $lineSubtotal + $delivery;
        $subtotal += $lineSubtotal;
        $shippingTotal += $delivery;
        $totalPieces += $safeQty;

        $cartItems[] = array(
            "missing" => false,
            "cart_id" => $cartId,
            "food_id" => $foodId,
            "food" => $food,
            "qty" => $safeQty,
            "stock" => $stock,
            "delivery" => $delivery,
            "line_subtotal" => $lineSubtotal,
            "line_total" => $lineTotal,
            "image" => cartImageUrl($imagePath)
        );
    }
}

$grandTotal = $subtotal + $shippingTotal;

include "header.php";
?>

<style>
body {
    background: #f5f7fb;
}

.cart-page {
    max-width: 1250px;
    margin: 0 auto;
    padding: 36px 18px 64px;
}

.cart-heading {
    margin-bottom: 28px;
    text-align: center;
}

.cart-heading h1 {
    margin: 0;
    color: #172033;
    font-size: clamp(30px, 4vw, 42px);
    font-weight: 800;
    letter-spacing: -1px;
}

.cart-heading p {
    margin: 8px 0 0;
    color: #667085;
}

.cart-layout {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 350px;
    gap: 22px;
    align-items: start;
}

.cart-list {
    display: grid;
    gap: 15px;
}

.cart-item {
    display: grid;
    grid-template-columns: 128px minmax(0, 1fr) 170px;
    gap: 18px;
    align-items: center;
    padding: 15px;
    border: 1px solid #e5eaf1;
    border-radius: 17px;
    background: #fff;
    box-shadow: 0 9px 24px rgba(16, 24, 40, .06);
}

.cart-image {
    width: 128px;
    height: 128px;
    overflow: hidden;
    border-radius: 12px;
    background: #eff3f8;
}

.cart-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.cart-info h2 {
    overflow: hidden;
    margin: 0 0 7px;
    color: #172033;
    font-size: 18px;
    font-weight: 800;
    white-space: nowrap;
    text-overflow: ellipsis;
}

.price-chip,
.delivery-chip {
    display: inline-flex;
    margin: 3px 0;
    padding: 6px 10px;
    border-radius: 8px;
    color: #fff;
    font-size: 12px;
    font-weight: 800;
}

.price-chip {
    background: #087cf0;
}

.delivery-chip {
    background: #079669;
}

.cart-actions {
    display: flex;
    gap: 8px;
    margin-top: 13px;
}

.cart-actions form {
    margin: 0;
}

.qty-form {
    display: flex;
    width: 152px;
}

.qty-form input {
    border-radius: 8px 0 0 8px;
}

.qty-form button {
    border-radius: 0 8px 8px 0;
}

.remove-btn {
    border-radius: 8px;
    font-weight: 700;
}

.cart-total {
    text-align: right;
}

.cart-total .amount {
    color: #172033;
    font-size: 18px;
    font-weight: 800;
}

.cart-total .sub {
    margin-top: 4px;
    color: #667085;
    font-size: 12px;
}

.summary {
    position: sticky;
    top: 18px;
    padding: 27px;
    border: 1px solid #e5eaf1;
    border-radius: 18px;
    background: #fff;
    box-shadow: 0 12px 28px rgba(16, 24, 40, .08);
}

.summary h2 {
    margin: 0 0 20px;
    padding-bottom: 15px;
    border-bottom: 1px solid #e5eaf1;
    color: #172033;
    font-size: 23px;
    font-weight: 800;
}

.summary-row {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    margin: 14px 0;
    color: #475467;
}

.summary-row strong {
    color: #172033;
}

.summary-total {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    margin-top: 20px;
    padding-top: 20px;
    border-top: 1px solid #dfe5ed;
    color: #087cf0;
    font-size: 22px;
    font-weight: 800;
}

.checkout-btn {
    margin-top: 26px;
    padding: 13px;
    border-radius: 10px;
    font-size: 16px;
    font-weight: 800;
}

.empty-cart {
    padding: 55px 25px;
    border: 1px dashed #cbd5e1;
    border-radius: 18px;
    background: #fff;
    text-align: center;
}

.empty-cart i {
    color: #087cf0;
    font-size: 54px;
}

.empty-cart h2 {
    margin: 15px 0 7px;
    font-size: 24px;
    font-weight: 800;
}

.empty-cart p {
    color: #667085;
}

.missing-item {
    padding: 20px;
    border: 1px solid #fecaca;
    border-radius: 14px;
    color: #b42318;
    background: #fff5f5;
}

@media(max-width:980px) {
    .cart-layout {
        grid-template-columns: 1fr;
    }

    .summary {
        position: static;
    }

    .cart-item {
        grid-template-columns: 110px minmax(0, 1fr);
    }

    .cart-total {
        grid-column: 2;
        text-align: left;
    }
}

.cart-image {
    width: 110px;
    height: 110px;
}

@media(max-width:550px) {
    .cart-page {
        padding: 22px 12px 40px;
    }

    .cart-item {
        grid-template-columns: 82px minmax(0, 1fr);
        gap: 12px;
        padding: 12px;
    }

    .cart-image {
        width: 82px;
        height: 103px;
    }

    .cart-info h2 {
        font-size: 15px;
    }

    .cart-actions {
        align-items: flex-start;
        flex-direction: column;
    }

    .cart-total {
        grid-column: 1/-1;
        padding-top: 8px;
        border-top: 1px solid #edf0f4;
    }

    .qty-form {
        width: 145px;
    }
}
</style>

<main class="cart-page">
    <div class="cart-heading">
        <h1><i class="bi bi-cart3"></i> Your Shopping Cart</h1>
        <p>Review your food items before checkout.</p>
    </div>

    <?php if (empty($cartItems)) { ?>
    <section class="empty-cart"><i class="bi bi-cart-x"></i>
        <h2>Your cart is empty</h2>
        <p>Browse delicious food and add your favourites to the cart.</p><a href="home.php"
            class="btn btn-primary fw-bold">Start Shopping</a>
    </section>
    <?php } else { ?>
    <div class="cart-layout">
        <section class="cart-list">
            <?php foreach ($cartItems as $item) { ?>
            <?php if ($item["missing"]) { ?>
            <article class="missing-item">This food item is no longer available. <form method="post" class="d-inline">
                    <input type="hidden" name="remove_cart_id" value="<?php echo $item["cart_id"]; ?>"><button
                        class="btn btn-sm btn-outline-danger ms-2">Remove</button>
                </form>
            </article>
            <?php } else {
                        $food = $item["food"];
                    ?>
            <article class="cart-item">
                <div class="cart-image"><img src="<?php echo cartH($item["image"]); ?>"
                        alt="<?php echo cartH($food["title"]); ?>"
                        onerror="this.onerror=null;this.src='resources/add_p.png';"></div>
                <div class="cart-info">
                    <h2><?php echo cartH($food["title"]); ?></h2>
                    <span class="price-chip">Rs. <?php echo number_format((float)$food["price"], 2); ?> each</span><br>
                    <span class="delivery-chip">Delivery: Rs. <?php echo number_format($item["delivery"], 2); ?></span>
                    <div class="cart-actions">
                        <form method="post" class="qty-form"><input type="hidden" name="update_cart_id"
                                value="<?php echo $item["cart_id"]; ?>"><input class="form-control form-control-sm"
                                type="number" name="qty" min="1" max="<?php echo max(1, $item["stock"]); ?>"
                                value="<?php echo $item["qty"]; ?>"><button class="btn btn-outline-primary btn-sm"
                                type="submit">Update</button></form>
                        <form method="post"><input type="hidden" name="remove_cart_id"
                                value="<?php echo $item["cart_id"]; ?>"><button
                                class="btn btn-outline-danger btn-sm remove-btn" type="submit">Remove</button></form>
                    </div>
                </div>
                <div class="cart-total">
                    <div class="amount">Rs. <?php echo number_format($item["line_total"], 2); ?></div>
                    <div class="sub">Food subtotal: Rs. <?php echo number_format($item["line_subtotal"], 2); ?></div>
                </div>
            </article>
            <?php } ?>
            <?php } ?>
        </section>

        <aside class="summary">
            <h2>Order Summary</h2>
            <div class="summary-row"><span>Items</span><strong><?php echo $totalPieces; ?></strong></div>
            <div class="summary-row"><span>Subtotal</span><strong>Rs.
                    <?php echo number_format($subtotal, 2); ?></strong></div>
            <div class="summary-row"><span>Shipping</span><strong>Rs.
                    <?php echo number_format($shippingTotal, 2); ?></strong></div>
            <div class="summary-total"><span>Total</span><span>Rs. <?php echo number_format($grandTotal, 2); ?></span>
            </div>
            <a href="checkOut.php" class="btn btn-primary checkout-btn w-100"><i class="bi bi-shield-check"></i> Proceed
                to Checkout</a>
        </aside>
    </div>
    <?php } ?>
</main>

<?php include "footer.php"; ?>