<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "connection.php";
require_once "foodImageHelper.php";
Database::setUpConnection();
$conn = Database::$connection;

function spH($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

/* Uses the one shared food-image path resolver. */
function productImageUrl($storedPath)
{
    return foodImageUrl($storedPath, "resources/add_p.png");
}

function feedbackLabel($type)
{
    $labels = array(1 => "Good", 2 => "Average", 3 => "Bad");
    return $labels[(int)$type] ?? "Review";
}

$foodId = filter_var($_GET["id"] ?? null, FILTER_VALIDATE_INT);

if ($foodId === false || $foodId < 1) {
    include "header.php";
    echo '<div class="container py-5"><div class="alert alert-danger text-center">Invalid product ID.</div></div>';
    include "footer.php";
    exit();
}

$foodRs = Database::search("SELECT * FROM `food` WHERE `id`='" . (int)$foodId . "' LIMIT 1");
if (!$foodRs || $foodRs->num_rows !== 1) {
    include "header.php";
    echo '<div class="container py-5"><div class="alert alert-danger text-center">Food item not found.</div></div>';
    include "footer.php";
    exit();
}

$food = $foodRs->fetch_assoc();

$images = array();
$imageRs = Database::search("SELECT `img_path` FROM `food_image` WHERE `food_id`='" . (int)$foodId . "'");
if ($imageRs) {
    while ($image = $imageRs->fetch_assoc()) {
        $images[] = productImageUrl($image["img_path"] ?? "");
    }
}
if (empty($images)) {
    $images[] = "resources/add_p.png";
}

$safeSellerEmail = $conn->real_escape_string((string)($food["user_email"] ?? ""));
$sellerRs = Database::search(
    "SELECT `first_name`,`last_name` FROM `user` WHERE `email`='" . $safeSellerEmail . "' LIMIT 1"
);
$seller = ($sellerRs && $sellerRs->num_rows > 0)
    ? $sellerRs->fetch_assoc()
    : array("first_name" => "Unknown", "last_name" => "Seller");

$title = (string)($food["title"] ?? "Food item");
$description = trim((string)($food["description"] ?? ""));
if ($description === "") {
    $description = "Premium quality " . $title . " crafted with care.";
}

$price = (float)($food["price"] ?? 0);
$stock = max(0, (int)($food["qty"] ?? 0));
$isAvailable = $stock > 0;

$feedbackRs = Database::search(
    "SELECT f.*, u.`first_name`, u.`last_name` FROM `feedback` f " .
    "LEFT JOIN `user` u ON f.`user_email`=u.`email` " .
    "WHERE f.`food_id`='" . (int)$foodId . "' ORDER BY f.`date` DESC"
);

$relatedRs = Database::search(
    "SELECT * FROM `food` WHERE `id`!='" . (int)$foodId . "' " .
    "AND `status_status_id`='1' ORDER BY RAND() LIMIT 3"
);

include "header.php";
?>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<style>
body {
    background: #101010;
    color: #f8fafc;
}

.product-page {
    max-width: 1250px;
    margin: 0 auto;
    padding: 30px 18px 65px;
}

.product-hero {
    position: relative;
    height: 450px;
    overflow: hidden;
    border: 1px solid #303030;
    border-radius: 22px;
    background: #050505;
    box-shadow: 0 20px 45px rgba(0, 0, 0, .42);
}

.product-hero img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    opacity: .82;
}

.hero-overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(90deg, rgba(0, 0, 0, .78) 0%, rgba(0, 0, 0, .22) 67%, rgba(0, 0, 0, .05) 100%);
}

.hero-copy {
    position: absolute;
    right: 0;
    bottom: 0;
    left: 0;
    padding: 35px;
}

.availability {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 7px 11px;
    border-radius: 999px;
    color: #14532d;
    background: #dcfce7;
    font-size: 12px;
    font-weight: 800;
}

.availability.out {
    color: #b42318;
    background: #fee2e2;
}

.hero-copy h1 {
    margin: 10px 0 0;
    font-size: clamp(31px, 5vw, 52px);
    font-weight: 800;
    letter-spacing: -1.5px;
}

.thumb-row {
    display: flex;
    gap: 10px;
    margin: 14px 0 0;
    overflow-x: auto;
    padding-bottom: 4px;
}

.thumb {
    width: 73px;
    height: 62px;
    flex: 0 0 73px;
    overflow: hidden;
    padding: 2px;
    border: 2px solid transparent;
    border-radius: 10px;
    background: #252525;
    cursor: pointer;
}

.thumb.active {
    border-color: #fbbf24;
}

.thumb img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: 6px;
}

.info-section {
    margin-top: 42px;
}

.section-heading {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 16px;
    color: #fff;
    font-size: 24px;
    font-weight: 800;
}

.section-heading i {
    color: #fbbf24;
}

.description-copy {
    max-width: 780px;
    color: #d0d5dd;
    font-size: 16px;
    line-height: 1.8;
}

.purchase-card {
    position: sticky;
    top: 18px;
    padding: 25px;
    border: 1px solid #303030;
    border-radius: 18px;
    background: #1b1b1b;
    box-shadow: 0 13px 30px rgba(0, 0, 0, .35);
}

.price-now {
    color: #fbbf24;
    font-size: 31px;
    font-weight: 800;
}

.price-caption {
    margin-top: 2px;
    color: #98a2b3;
    font-size: 12px;
}

.seller-row {
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 18px 0 10px;
    color: #e4e7ec;
}

.seller-row i {
    color: #fbbf24;
}

.stock-row {
    color: #d0d5dd;
}

.qty-label {
    margin-top: 20px;
    color: #fff;
    font-weight: 700;
}

.qty-input {
    border: 1px solid #424242;
    border-radius: 10px;
    background: #fff;
}

.buy-btn {
    color: #191919;
    background: #ffd43b;
    border: 0;
    font-weight: 800;
}

.buy-btn:hover {
    color: #191919;
    background: #f6c600;
}

.cart-btn {
    color: #fbbf24;
    border: 2px solid #fbbf24;
    font-weight: 800;
}

.cart-btn:hover {
    color: #171717;
    background: #fbbf24;
}

.review-card {
    margin-bottom: 13px;
    padding: 18px;
    border: 1px solid #303030;
    border-radius: 14px;
    background: #1b1b1b;
}

.review-top {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    color: #fff;
    font-weight: 800;
}

.review-type {
    padding: 4px 8px;
    border-radius: 999px;
    color: #7c2d12;
    background: #fef3c7;
    font-size: 11px;
}

.review-card p {
    margin: 11px 0 0;
    color: #d0d5dd;
}

.review-date {
    margin-top: 10px;
    color: #98a2b3;
    font-size: 12px;
}

.related-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 15px;
}

.related-card {
    overflow: hidden;
    border: 1px solid #303030;
    border-radius: 14px;
    background: #1a1a1a;
    transition: .2s;
}

.related-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 13px 25px rgba(0, 0, 0, .32);
}

.related-card img {
    width: 100%;
    height: 150px;
    object-fit: cover;
}

.related-body {
    padding: 14px;
}

.related-body h3 {
    overflow: hidden;
    margin: 0 0 5px;
    color: #fff;
    font-size: 15px;
    font-weight: 800;
    white-space: nowrap;
    text-overflow: ellipsis;
}

.related-price {
    margin-bottom: 12px;
    color: #fbbf24;
    font-weight: 800;
}

.related-card .btn {
    border-color: #fbbf24;
    color: #fbbf24;
    font-weight: 800;
}

.related-card .btn:hover {
    color: #151515;
    background: #fbbf24;
}

.no-review {
    padding: 22px;
    border: 1px dashed #4b5563;
    border-radius: 12px;
    color: #98a2b3;
    text-align: center;
}

@media(max-width:991px) {
    .purchase-card {
        position: static;
        margin-top: 28px;
    }

    .product-hero {
        height: 360px;
    }
}

.related-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
}

@media(max-width:560px) {
    .product-page {
        padding: 18px 12px 40px;
    }

    .product-hero {
        height: 300px;
    }

    .hero-copy {
        padding: 24px;
    }

    .hero-copy h1 {
        font-size: 32px;
    }

    .related-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<main class="product-page">
    <section class="product-hero">
        <img id="mainProductImage" src="<?php echo spH($images[0]); ?>" alt="<?php echo spH($title); ?>"
            onerror="this.onerror=null;this.src='resources/add_p.png';">
        <div class="hero-overlay"></div>
        <div class="hero-copy">
            <span class="availability <?php echo $isAvailable ? "" : "out"; ?>"><i
                    class="bi bi-<?php echo $isAvailable ? "check-circle-fill" : "x-circle-fill"; ?>"></i>
                <?php echo $isAvailable ? "In stock: " . $stock : "Out of stock"; ?></span>
            <h1><?php echo spH($title); ?></h1>
        </div>
    </section>

    <?php if (count($images) > 1) { ?>
    <div class="thumb-row">
        <?php foreach ($images as $index => $imageUrl) { ?>
        <button class="thumb <?php echo $index === 0 ? "active" : ""; ?>" type="button"
            onclick="selectProductImage('<?php echo spH($imageUrl); ?>', this)">
            <img src="<?php echo spH($imageUrl); ?>" alt="<?php echo spH($title); ?> thumbnail"
                onerror="this.onerror=null;this.src='resources/add_p.png';">
        </button>
        <?php } ?>
    </div>
    <?php } ?>

    <div class="row g-4 mt-2">
        <div class="col-lg-8">
            <section class="info-section">
                <h2 class="section-heading"><i class="bi bi-info-circle-fill"></i> Description</h2>
                <p class="description-copy"><?php echo nl2br(spH($description)); ?></p>
            </section>

            <section class="info-section">
                <h2 class="section-heading"><i class="bi bi-chat-quote-fill"></i> Customer Reviews</h2>
                <?php if ($feedbackRs && $feedbackRs->num_rows > 0) { ?>
                <?php while ($feedback = $feedbackRs->fetch_assoc()) { ?>
                <article class="review-card">
                    <div class="review-top">
                        <span><?php echo spH(trim(($feedback["first_name"] ?? "Customer") . " " . ($feedback["last_name"] ?? ""))); ?></span>
                        <span class="review-type"><?php echo spH(feedbackLabel($feedback["type"] ?? 0)); ?></span>
                    </div>
                    <p><?php echo nl2br(spH($feedback["feed"] ?? "")); ?></p>
                    <div class="review-date"><i class="bi bi-clock"></i> <?php echo spH($feedback["date"] ?? ""); ?>
                    </div>
                </article>
                <?php } ?>
                <?php } else { ?>
                <div class="no-review"><i class="bi bi-chat-square-text fs-3"></i>
                    <p class="mb-0 mt-2">No reviews yet. Be the first customer to share feedback.</p>
                </div>
                <?php } ?>
            </section>

            <section class="info-section">
                <h2 class="section-heading"><i class="bi bi-stars"></i> You may also like</h2>
                <div class="related-grid">
                    <?php if ($relatedRs && $relatedRs->num_rows > 0) { ?>
                    <?php while ($related = $relatedRs->fetch_assoc()) {
                            $relatedId = (int)$related["id"];
                            $relatedImagePath = "";
                            $relatedImageRs = Database::search("SELECT `img_path` FROM `food_image` WHERE `food_id`='" . $relatedId . "' LIMIT 1");
                            if ($relatedImageRs && $relatedImageRs->num_rows > 0) {
                                $relatedImagePath = $relatedImageRs->fetch_assoc()["img_path"] ?? "";
                            }
                        ?>
                    <article class="related-card">
                        <img src="<?php echo spH(productImageUrl($relatedImagePath)); ?>"
                            alt="<?php echo spH($related["title"]); ?>"
                            onerror="this.onerror=null;this.src='resources/add_p.png';">
                        <div class="related-body">
                            <h3><?php echo spH($related["title"]); ?></h3>
                            <div class="related-price">Rs. <?php echo number_format((float)$related["price"], 2); ?>
                            </div>
                            <a href="singleProductView.php?id=<?php echo $relatedId; ?>" class="btn btn-sm w-100">View
                                Food</a>
                        </div>
                    </article>
                    <?php } ?>
                    <?php } ?>
                </div>
            </section>
        </div>

        <div class="col-lg-4">
            <aside class="purchase-card">
                <div class="price-now">Rs. <?php echo number_format($price, 2); ?></div>
                <div class="price-caption">Price per item</div>
                <div class="seller-row"><i class="bi bi-person-fill"></i><span>Seller:
                        <?php echo spH(trim(($seller["first_name"] ?? "") . " " . ($seller["last_name"] ?? ""))); ?></span>
                </div>
                <div class="stock-row"><i class="bi bi-box-seam"></i> Available stock: <?php echo $stock; ?>
                    item<?php echo $stock === 1 ? "" : "s"; ?></div>

                <label class="qty-label" for="qty_num<?php echo $foodId; ?>">Quantity</label>
                <input type="number" id="qty_num<?php echo $foodId; ?>" class="form-control qty-input mt-2" value="1"
                    min="1" max="<?php echo $stock; ?>" <?php echo $isAvailable ? "" : "disabled"; ?>>

                <button class="btn buy-btn w-100 mt-3" type="button" onclick="payNow(<?php echo $foodId; ?>)"
                    <?php echo $isAvailable ? "" : "disabled"; ?>><i class="bi bi-lightning-charge-fill"></i> Buy
                    Now</button>
                <button class="btn cart-btn w-100 mt-2" type="button" onclick="addProductToCart(<?php echo $foodId; ?>)"
                    <?php echo $isAvailable ? "" : "disabled"; ?>><i class="bi bi-cart-plus"></i> Add to Cart</button>
            </aside>
        </div>
    </div>
</main>

<script type="text/javascript" src="https://www.payhere.lk/lib/payhere.js"></script>
<script>
function selectProductImage(url, button) {
    document.getElementById("mainProductImage").src = url;
    document.querySelectorAll(".thumb").forEach(function(thumb) {
        thumb.classList.remove("active");
    });
    button.classList.add("active");
}

function addProductToCart(foodId) {
    const input = document.getElementById("qty_num" + foodId);
    const qty = input ? Math.max(1, parseInt(input.value, 10) || 1) : 1;
    const form = new FormData();
    form.append("food_id", foodId);
    form.append("qty", qty);

    fetch("add_to_cart.php", {
            method: "POST",
            body: form
        })
        .then(function(response) {
            return response.text();
        })
        .then(function(message) {
            if (window.Swal) {
                Swal.fire({
                    icon: message.toLowerCase().includes("success") ? "success" : "info",
                    title: message,
                    showConfirmButton: false,
                    timer: 1600
                });
            } else {
                alert(message);
            }
        })
        .catch(function() {
            alert("Could not add food to cart.");
        });
}
</script>

<?php include "footer.php"; ?>