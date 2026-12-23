<?php
require_once "auth_check.php";
require_once "connection.php";
Database::setUpConnection();
$conn = Database::$connection;

function homeH($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}


function homeImageUrl($storedPath)
{
    $storedPath = trim(str_replace("\\", "/", (string)$storedPath));
    $storedPath = preg_replace('#/+#', '/', $storedPath);

    if ($storedPath === "" || $storedPath === "add_p.png") {
        return "resources/add_p.png";
    }

    if (preg_match('#^(https?://|data:)#i', $storedPath)) {
        return $storedPath;
    }

    $filename = basename($storedPath);
    if ($filename === "" || $filename === "." || $filename === "..") {
        return "resources/add_p.png";
    }

    $encodedFilename = rawurlencode($filename);
    $candidates = array();


    if (
        (strpos($storedPath, "uploads/") === 0 ||
            strpos($storedPath, "resources/") === 0 ||
            strpos($storedPath, "resource/") === 0) &&
        strpos($storedPath, "../") === false
    ) {
        $candidates[] = $storedPath;
    }


    $candidates[] = "uploads/" . $encodedFilename;
    $candidates[] = "resources/food_images/" . $encodedFilename;
    $candidates[] = "resources/all_images/" . $encodedFilename;
    $candidates[] = "resources/uploads/" . $encodedFilename;
    $candidates[] = "resource/food_images/" . $encodedFilename;
    $candidates[] = "resource/all_images/" . $encodedFilename;
    $candidates[] = "resources/" . $encodedFilename;
    $candidates[] = "images/" . $encodedFilename;
    $candidates[] = $encodedFilename;

    foreach (array_unique($candidates) as $candidate) {
        $diskPath = __DIR__ . DIRECTORY_SEPARATOR . str_replace(
            "/",
            DIRECTORY_SEPARATOR,
            rawurldecode($candidate)
        );
        if (is_file($diskPath)) {
            return $candidate;
        }
    }


    return "resources/add_p.png";
}

$seeAll = filter_var($_GET["see_all"] ?? null, FILTER_VALIDATE_INT);
$seeAll = ($seeAll === false || $seeAll === null) ? 0 : (int)$seeAll;

include "header.php";
?>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<style>
.home-main {
    max-width: 1290px;
    margin: 0 auto;
    padding: 30px 18px 62px;
}

.home-hero {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 25px;
    margin-bottom: 34px;
    padding: 30px clamp(22px, 4vw, 45px);
    overflow: hidden;
    border-radius: 22px;
    color: #fff;
    background: linear-gradient(120deg, #0a74ed, #16a5ef);
    box-shadow: 0 16px 34px rgba(7, 112, 232, .22);
}

.home-hero h1 {
    margin: 0 0 8px;
    font-size: clamp(27px, 4vw, 42px);
    font-weight: 800;
    letter-spacing: -1px;
}

.home-hero p {
    max-width: 610px;
    margin: 0;
    color: rgba(255, 255, 255, .82);
}

.hero-icon {
    display: grid;
    width: 82px;
    height: 82px;
    place-items: center;
    border: 1px solid rgba(255, 255, 255, .28);
    border-radius: 22px;
    background: rgba(255, 255, 255, .15);
}

.home-hero-heart {
    display: block;
    width: 43px;
    height: 43px;
    color: #fff;
    fill: currentColor;
    filter: drop-shadow(0 4px 6px rgba(0, 0, 0, .16));
}

.category-section {
    margin-bottom: 44px;
}

.category-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 18px;
    margin-bottom: 17px;
}

.category-title {
    margin: 0;
    color: #172033;
    font-size: 25px;
    font-weight: 800;
}

.category-subtitle {
    margin: 4px 0 0;
    color: #667085;
    font-size: 13px;
}

.see-all {
    color: #087cf0;
    font-size: 14px;
    font-weight: 800;
    text-decoration: none;
}

.see-all:hover {
    text-decoration: underline;
}

.food-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 18px;
}

.food-card {
    display: flex;
    flex-direction: column;
    overflow: hidden;
    min-height: 355px;
    border: 1px solid #e7ebf1;
    border-radius: 16px;
    background: #fff;
    box-shadow: 0 7px 18px rgba(16, 24, 40, .05);
    transition: transform .2s ease, box-shadow .2s ease;
}

.food-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 16px 29px rgba(16, 24, 40, .13);
}

.food-image {
    width: 100%;
    height: 190px;
    overflow: hidden;
    background: #f0f4f8;
}

.food-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform .3s ease;
}

.food-card:hover .food-image img {
    transform: scale(1.05);
}

.food-content {
    flex: 1;
    padding: 15px 16px 12px;
    text-align: center;
}

.food-name {
    overflow: hidden;
    margin: 0 0 8px;
    color: #172033;
    font-size: 16px;
    font-weight: 800;
    white-space: nowrap;
    text-overflow: ellipsis;
}

.food-price {
    color: #e63946;
    font-size: 16px;
    font-weight: 800;
}

.stock-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    margin-top: 8px;
    padding: 5px 9px;
    border-radius: 999px;
    color: #087443;
    background: #dcfae6;
    font-size: 11px;
    font-weight: 800;
}

.stock-badge.out {
    color: #b42318;
    background: #fee4e2;
}

.food-actions {
    display: grid;
    grid-template-columns: 1fr;
    gap: 8px;
    padding: 0 16px 16px;
}

.food-actions .btn {
    border-radius: 9px;
    font-size: 13px;
    font-weight: 800;
}

.cart-btn {
    color: #344054;
    border-color: #aab4c2;
}

.cart-btn:hover {
    color: #fff;
    background: #344054;
}

.category-empty {
    padding: 25px;
    border: 1px dashed #d0d5dd;
    border-radius: 14px;
    color: #667085;
    text-align: center;
}

@media(max-width:1000px) {
    .food-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
}

.home-hero {
    margin-top: 4px;
}

@media(max-width:720px) {
    .food-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }

    .home-hero {
        padding: 25px;
    }

    .hero-icon {
        display: none;
    }

    .food-image {
        height: 160px;
    }
}

.category-title {
    font-size: 22px;
}

@media(max-width:430px) {
    .home-main {
        padding: 18px 12px 42px;
    }

    .food-grid {
        grid-template-columns: 1fr;
    }

    .food-image {
        height: 210px;
    }

    .category-head {
        align-items: flex-start;
        flex-direction: column;
        gap: 6px;
    }
}
</style>

<main class="home-main">
    <section class="home-hero">
        <div>
            <h1>Discover food you will love</h1>
            <p>Explore fresh meals, desserts, drinks, and local favourites from sellers on Taster Hub.</p>
        </div>
        <div class="hero-icon" aria-label="Food you will love"><svg class="home-hero-heart" viewBox="0 0 24 24"
                role="img" aria-hidden="true" focusable="false">
                <path
                    d="M12 21.2 10.55 19.9C5.4 15.3 2 12.2 2 8.4 2 5.3 4.42 3 7.5 3c1.74 0 3.42.81 4.5 2.08C13.08 3.81 14.76 3 16.5 3 19.58 3 22 5.3 22 8.4c0 3.8-3.4 6.9-8.55 11.51z" />
            </svg></div>
    </section>

    <?php
    $categoryRs = Database::search("SELECT * FROM `category` ORDER BY `cat_id` ASC");

    if ($categoryRs && $categoryRs->num_rows > 0) {
        while ($category = $categoryRs->fetch_assoc()) {
            $categoryId = (int)$category["cat_id"];
            $categoryName = $category["cat_name"];
            $isExpanded = $seeAll === $categoryId;
            $limitSql = $isExpanded ? "" : " LIMIT 4";


            $foodsRs = Database::search(
                "SELECT * FROM `food` WHERE `category_cat_id`='" . $categoryId . "' " .
                    "AND `status_status_id`='1' ORDER BY `id` DESC" . $limitSql
            );
    ?>
    <section class="category-section">
        <div class="category-head">
            <div>
                <h2 class="category-title"><?php echo homeH($categoryName); ?></h2>
                <p class="category-subtitle">Browse delicious <?php echo homeH(strtolower($categoryName)); ?> options.
                </p>
            </div>
            <a class="see-all" href="home.php?see_all=<?php echo $isExpanded ? "" : $categoryId; ?>">
                <?php echo $isExpanded ? "Show Less ←" : "See All →"; ?>
            </a>
        </div>

        <?php if ($foodsRs && $foodsRs->num_rows > 0) { ?>
        <div class="food-grid">
            <?php while ($food = $foodsRs->fetch_assoc()) {
                            $foodId = (int)$food["id"];
                            $imagePath = "";
                            $imageRs = Database::search(
                                "SELECT `img_path` FROM `food_image` WHERE `food_id`='" . $foodId . "' LIMIT 1"
                            );
                            if ($imageRs && $imageRs->num_rows > 0) {
                                $imageData = $imageRs->fetch_assoc();
                                $imagePath = $imageData["img_path"] ?? "";
                            }

                            $imageUrl = homeImageUrl($imagePath);
                            $stock = (int)($food["qty"] ?? 0);
                            $inStock = $stock > 0;
                        ?>
            <article class="food-card">
                <a class="food-image" href="singleProductView.php?id=<?php echo $foodId; ?>">
                    <img src="<?php echo homeH($imageUrl); ?>" alt="<?php echo homeH($food["title"]); ?>"
                        onerror="this.onerror=null;this.src='resources/add_p.png';">
                </a>
                <div class="food-content">
                    <h3 class="food-name" title="<?php echo homeH($food["title"]); ?>">
                        <?php echo homeH($food["title"]); ?></h3>
                    <div class="food-price">Rs. <?php echo number_format((float)$food["price"], 2); ?></div>
                    <span class="stock-badge <?php echo $inStock ? "" : "out"; ?>"><i class="bi bi-box-seam"></i>
                        <?php echo $inStock ? "In Stock: " . $stock : "Out of Stock"; ?></span>
                </div>
                <div class="food-actions">
                    <a href="singleProductView.php?id=<?php echo $foodId; ?>" class="btn btn-success"><i
                            class="bi bi-lightning-charge-fill"></i> Buy Now</a>
                    <button type="button" class="btn cart-btn" <?php echo $inStock ? "" : "disabled"; ?>
                        onclick="addHomeCart(<?php echo $foodId; ?>);"><i class="bi bi-cart-plus"></i> Add to
                        Cart</button>
                </div>
            </article>
            <?php } ?>
        </div>
        <?php } else { ?>
        <div class="category-empty">No active products are available in this category right now.</div>
        <?php } ?>
    </section>
    <?php
        }
    } else {
        echo '<div class="category-empty">No categories found.</div>';
    }
    ?>
</main>

<script>
function addHomeCart(id) {
    const xhr = new XMLHttpRequest();
    xhr.open("POST", "addToCartProcess.php", true);
    xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
    xhr.onreadystatechange = function() {
        if (xhr.readyState === 4 && xhr.status === 200) {
            const message = xhr.responseText.trim();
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
        }
    };
    xhr.send("id=" + encodeURIComponent(id));
}
</script>

</script>
<?php include "footer.php"; ?>