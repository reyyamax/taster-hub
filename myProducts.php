<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "connection.php";
Database::setUpConnection();
$conn = Database::$connection;

if (!isset($_SESSION["u"]["email"])) {
    header("Location: home.php");
    exit();
}

function mpH($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

/* Uses the same uploads/ path first, with safe fallbacks for old records. */
function mpImageUrl($storedPath)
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

$email = trim((string)$_SESSION["u"]["email"]);
$safeEmail = $conn->real_escape_string($email);

$firstName = trim((string)($_SESSION["u"]["first_name"] ?? ""));
$lastName = trim((string)($_SESSION["u"]["last_name"] ?? ""));
$ownerName = trim($firstName . " " . $lastName);
if ($ownerName === "") {
    $ownerName = "Seller";
}

$profilePath = "resources/logo.png";
$profileRs = Database::search(
    "SELECT `path` FROM `profile_img` WHERE `user_email`='" . $safeEmail . "' LIMIT 1"
);
if ($profileRs && $profileRs->num_rows > 0) {
    $profile = $profileRs->fetch_assoc();
    if (!empty($profile["path"])) {
        $profilePath = $profile["path"];
    }
}

$page = filter_var($_GET["page"] ?? 1, FILTER_VALIDATE_INT);
$page = ($page === false || $page < 1) ? 1 : $page;
$perPage = 6;

$countRs = Database::search(
    "SELECT COUNT(*) AS total FROM `food` WHERE `user_email`='" . $safeEmail . "'"
);
$countData = $countRs ? $countRs->fetch_assoc() : array("total" => 0);
$totalProducts = (int)($countData["total"] ?? 0);
$totalPages = max(1, (int)ceil($totalProducts / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$productsRs = Database::search(
    "SELECT * FROM `food` WHERE `user_email`='" . $safeEmail . "' " .
    "ORDER BY `id` DESC LIMIT " . $perPage . " OFFSET " . $offset
);

$products = array();
if ($productsRs) {
    while ($food = $productsRs->fetch_assoc()) {
        $foodId = (int)$food["id"];
        $imagePath = "";

        $imageRs = Database::search(
            "SELECT `img_path` FROM `food_image` WHERE `food_id`='" . $foodId . "' LIMIT 1"
        );
        if ($imageRs && $imageRs->num_rows > 0) {
            $imageData = $imageRs->fetch_assoc();
            $imagePath = $imageData["img_path"] ?? "";
        }

        $food["display_image"] = mpImageUrl($imagePath);
        $products[] = $food;
    }
}
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Products | Taster Hub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link rel="icon" href="resources/logo.png">
    <style>
    :root {
        --blue: #087cf0;
        --ink: #182230;
        --muted: #667085;
        --line: #e5eaf1;
        --green: #079669;
        --red: #ef3a50;
    }

    * {
        box-sizing: border-box;
    }

    body {
        margin: 0;
        color: var(--ink);
        background: #f4f7fb;
        font-family: Manrope, Arial, sans-serif;
    }

    .topbar {
        padding: 18px clamp(16px, 4vw, 56px);
        color: #fff;
        background: linear-gradient(115deg, #0767e8, #1498ed);
        box-shadow: 0 8px 25px rgba(7, 91, 203, .22);
    }

    .profile {
        display: flex;
        align-items: center;
        gap: 13px;
    }

    .profile-img {
        width: 65px;
        height: 65px;
        overflow: hidden;
        border: 3px solid rgba(255, 255, 255, .82);
        border-radius: 50%;
        background: #eaf3ff;
    }

    .profile-img img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .profile-name {
        font-size: 15px;
        font-weight: 800;
    }

    .profile-email {
        max-width: 230px;
        overflow: hidden;
        color: rgba(255, 255, 255, .75);
        font-size: 12px;
        white-space: nowrap;
        text-overflow: ellipsis;
    }

    .page-title {
        margin: 0;
        color: #fff;
        font-size: clamp(28px, 3.4vw, 42px);
        font-weight: 800;
        letter-spacing: -1px;
        text-align: center;
    }

    .top-actions {
        display: grid;
        gap: 8px;
        width: 154px;
    }

    .top-actions .btn {
        border-radius: 10px;
        font-weight: 800;
    }

    .shell {
        max-width: 1450px;
        margin: auto;
        padding: 28px 18px 58px;
    }

    .layout {
        display: grid;
        grid-template-columns: 270px minmax(0, 1fr);
        gap: 22px;
        align-items: start;
    }

    .filters,
    .products-panel {
        border: 1px solid var(--line);
        border-radius: 18px;
        background: #fff;
        box-shadow: 0 12px 30px rgba(16, 24, 40, .06);
    }

    .filters {
        position: sticky;
        top: 16px;
        overflow: hidden;
    }

    .filter-head {
        padding: 22px 20px;
        color: #fff;
        background: linear-gradient(145deg, #102e61, #237ae7);
    }

    .filter-head h2 {
        margin: 0 0 5px;
        font-size: 21px;
        font-weight: 800;
    }

    .filter-head p {
        margin: 0;
        color: rgba(255, 255, 255, .76);
        font-size: 12px;
    }

    .filter-body {
        padding: 20px;
    }

    .filter-label {
        display: block;
        margin: 20px 0 9px;
        color: #344054;
        font-size: 12px;
        font-weight: 800;
        letter-spacing: .6px;
        text-transform: uppercase;
    }

    .filter-label:first-child {
        margin-top: 0;
    }

    .search-wrap {
        position: relative;
    }

    .search-wrap i {
        position: absolute;
        top: 50%;
        left: 13px;
        color: #98a2b3;
        transform: translateY(-50%);
    }

    .search-wrap input {
        height: 43px;
        padding-left: 38px;
        border-radius: 11px;
    }

    .radio-row {
        display: flex;
        align-items: center;
        gap: 9px;
        margin: 10px 0;
        color: #475467;
        font-size: 14px;
        cursor: pointer;
    }

    .radio-row input {
        width: 17px;
        height: 17px;
        accent-color: var(--blue);
    }

    .filter-buttons {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 10px;
        margin-top: 24px;
    }

    .filter-buttons .btn {
        border-radius: 10px;
        font-weight: 800;
    }

    .products-panel {
        min-height: 520px;
        padding: 24px;
    }

    .panel-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 14px;
        margin-bottom: 20px;
    }

    .panel-head h2 {
        margin: 0;
        font-size: 23px;
        font-weight: 800;
    }

    .panel-head p {
        margin: 4px 0 0;
        color: var(--muted);
        font-size: 13px;
    }

    .count-pill {
        padding: 8px 12px;
        border-radius: 999px;
        color: #1266d8;
        background: #e9f3ff;
        font-size: 12px;
        font-weight: 800;
        white-space: nowrap;
    }

    .grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
    }

    .product-card {
        display: grid;
        grid-template-columns: 132px minmax(0, 1fr);
        gap: 17px;
        min-height: 203px;
        padding: 13px;
        border: 1px solid #e7ecf3;
        border-radius: 16px;
        background: #fff;
        transition: .2s;
    }

    .product-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 13px 26px rgba(16, 24, 40, .10);
    }

    .product-image {
        width: 132px;
        height: 176px;
        overflow: hidden;
        border-radius: 12px;
        background: #eff4f9;
    }

    .product-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .product-info {
        display: flex;
        flex-direction: column;
        min-width: 0;
        padding: 3px 0;
    }

    .product-title {
        overflow: hidden;
        margin: 0;
        color: var(--ink);
        font-size: 18px;
        font-weight: 800;
        white-space: nowrap;
        text-overflow: ellipsis;
    }

    .price {
        margin: 7px 0 1px;
        color: var(--blue);
        font-size: 16px;
        font-weight: 800;
    }

    .stock {
        margin-top: 2px;
        color: #079669;
        font-size: 13px;
        font-weight: 800;
    }

    .stock.low {
        color: #d97706;
    }

    .stock.out-of-stock {
        color: #d92d20;
    }

    .status-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-top: 12px;
    }

    .badge-status {
        padding: 5px 9px;
        border-radius: 999px;
        font-size: 10px;
        font-weight: 800;
    }

    .active {
        color: #087443;
        background: #dcfae6;
    }

    .inactive {
        color: #9c2a20;
        background: #fee4e2;
    }

    .switch {
        position: relative;
        width: 40px;
        height: 22px;
        flex: 0 0 40px;
    }

    .switch input {
        width: 0;
        height: 0;
        opacity: 0;
    }

    .slider {
        position: absolute;
        inset: 0;
        border-radius: 999px;
        background: #d0d5dd;
        cursor: pointer;
        transition: .2s;
    }

    .slider:before {
        position: absolute;
        bottom: 3px;
        left: 3px;
        width: 16px;
        height: 16px;
        border-radius: 50%;
        background: #fff;
        box-shadow: 0 1px 3px rgba(0, 0, 0, .25);
        content: "";
        transition: .2s;
    }

    .switch input:checked+.slider {
        background: #12b76a;
    }

    .switch input:checked+.slider:before {
        transform: translateX(18px);
    }

    .actions {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 8px;
        margin-top: auto;
    }

    .actions .btn {
        border-radius: 9px;
        font-size: 13px;
        font-weight: 800;
    }

    .update-btn {
        color: #fff;
        background: var(--green);
        border-color: var(--green);
    }

    .update-btn:hover {
        color: #fff;
        background: #057a55;
    }

    .remove-btn {
        color: #fff;
        background: var(--red);
        border-color: var(--red);
    }

    .remove-btn:hover {
        color: #fff;
        background: #cf263c;
    }

    .empty-state {
        display: grid;
        min-height: 330px;
        place-items: center;
        text-align: center;
    }

    .empty-state i {
        color: var(--blue);
        font-size: 54px;
    }

    .empty-state h3 {
        margin: 14px 0 6px;
        font-size: 22px;
        font-weight: 800;
    }

    .empty-state p {
        color: var(--muted);
    }

    .search-empty {
        display: none;
        padding: 35px;
        color: var(--muted);
        text-align: center;
    }

    .search-empty.show {
        display: block;
    }

    .page-link {
        min-width: 42px;
        color: var(--blue);
        text-align: center;
        font-weight: 700;
    }

    .page-item.active .page-link {
        border-color: var(--blue);
        background: var(--blue);
    }

    footer {
        color: #667085;
        background: #fff;
        border-top: 1px solid var(--line);
    }

    footer h5 {
        color: #ff5722;
        font-weight: 800;
    }

    footer p {
        font-size: 14px;
    }

    .social {
        display: inline-grid;
        width: 35px;
        height: 35px;
        margin-right: 7px;
        place-items: center;
        border: 1px solid #fed7cc;
        border-radius: 50%;
        color: #ff5722;
        text-decoration: none;
    }

    .social:hover {
        color: #fff;
        background: #ff5722;
    }

    @media(max-width:1050px) {
        .layout {
            grid-template-columns: 230px minmax(0, 1fr);
        }

        .product-card {
            grid-template-columns: 108px minmax(0, 1fr);
        }

        .product-image {
            width: 108px;
            height: 165px;
        }
    }

    @media(max-width:850px) {
        .layout {
            grid-template-columns: 1fr;
        }

        .filters {
            position: static;
        }

        .filter-body {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0 20px;
        }

        .filter-buttons {
            grid-column: 1/-1;
        }

        .grid {
            grid-template-columns: 1fr;
        }

        .page-title {
            text-align: left;
        }
    }

    @media(max-width:560px) {
        .shell {
            padding: 16px 12px 35px;
        }

        .topbar {
            padding: 16px;
        }

        .top-actions {
            grid-template-columns: 1fr 1fr;
            width: 100%;
        }

        .filter-body {
            grid-template-columns: 1fr;
        }

        .products-panel {
            padding: 17px;
        }

        .product-card {
            grid-template-columns: 95px minmax(0, 1fr);
            gap: 12px;
        }

        .product-image {
            width: 95px;
            height: 150px;
        }

        .product-title {
            font-size: 15px;
        }

        .actions {
            grid-template-columns: 1fr;
        }

        .panel-head {
            align-items: flex-start;
            flex-direction: column;
        }
    }
    </style>
</head>

<body>

    <header class="topbar">
        <div class="row align-items-center g-3">
            <div class="col-12 col-lg-4">
                <div class="profile">
                    <div class="profile-img"><img src="<?php echo mpH($profilePath); ?>"
                            alt="<?php echo mpH($ownerName); ?>" onerror="this.src='resources/logo.png';"></div>
                    <div>
                        <div class="profile-name"><?php echo mpH($ownerName); ?></div>
                        <div class="profile-email"><?php echo mpH($email); ?></div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-lg-5">
                <h1 class="page-title"><i class="bi bi-box-seam-fill"></i>My Products</h1>
            </div>
            <div class="col-12 col-lg-3 d-flex justify-content-lg-end">
                <div class="top-actions"><a href="addProduct.php" class="btn btn-warning"><i
                            class="bi bi-plus-circle"></i> Add Product</a><a href="home.php" class="btn btn-dark"><i
                            class="bi bi-house-door"></i> Home</a></div>
            </div>
        </div>
    </header>

    <main class="shell">
        <div class="layout">
            <aside class="filters">
                <div class="filter-head">
                    <h2>Sort Products</h2>
                    <p>Find and organize your inventory.</p>
                </div>
                <div class="filter-body">
                    <div><label class="filter-label" for="productSearch">Search</label>
                        <div class="search-wrap"><i class="bi bi-search"></i><input type="text" class="form-control"
                                id="productSearch" placeholder="Search products..."></div>
                    </div>
                    <div><label class="filter-label">Added time</label><label class="radio-row"><input type="radio"
                                name="timeSort" value="new">Newest to oldest</label><label class="radio-row"><input
                                type="radio" name="timeSort" value="old">Oldest to newest</label></div>
                    <div><label class="filter-label">By quantity</label><label class="radio-row"><input type="radio"
                                name="qtySort" value="high">High to low</label><label class="radio-row"><input
                                type="radio" name="qtySort" value="low">Low to high</label></div>
                    <div class="filter-buttons"><button class="btn btn-success" type="button"
                            onclick="applyProductFilters()"><i class="bi bi-funnel-fill"></i> Sort</button><button
                            class="btn btn-primary" type="button" onclick="clearProductFilters()"><i
                                class="bi bi-arrow-counterclockwise"></i> Clear</button></div>
                </div>
            </aside>

            <section class="products-panel">
                <div class="panel-head">
                    <div>
                        <h2>Inventory Overview</h2>
                        <p>Manage food items, stock, active status, and product details.</p>
                    </div><span class="count-pill"><?php echo $totalProducts; ?>
                        Product<?php echo $totalProducts === 1 ? "" : "s"; ?></span>
                </div>

                <?php if (empty($products)) { ?>
                <div class="empty-state">
                    <div><i class="bi bi-box2-heart"></i>
                        <h3>No products yet</h3>
                        <p>Add your first food product to begin selling.</p><a class="btn btn-primary fw-bold"
                            href="addProduct.php">Add Product</a>
                    </div>
                </div>
                <?php } else { ?>
                <div class="grid" id="productsGrid">
                    <?php foreach ($products as $food) {
                        $foodId = (int)$food["id"];
                        $qty = (int)($food["qty"] ?? 0);
                        $statusId = (int)($food["status_status_id"] ?? 1);
                        $isActive = $statusId === 1;
                        $stockClass = $qty <= 0 ? "out-of-stock" : ($qty <= 5 ? "low" : "");
                    ?>
                    <article class="product-card" id="product-<?php echo $foodId; ?>"
                        data-title="<?php echo mpH(strtolower($food["title"])); ?>" data-id="<?php echo $foodId; ?>"
                        data-qty="<?php echo $qty; ?>">
                        <div class="product-image"><img src="<?php echo mpH($food["display_image"]); ?>"
                                alt="<?php echo mpH($food["title"]); ?>" onerror="this.src='resources/add_p.png';">
                        </div>
                        <div class="product-info">
                            <h3 class="product-title" title="<?php echo mpH($food["title"]); ?>">
                                <?php echo mpH($food["title"]); ?></h3>
                            <div class="price">Rs. <?php echo number_format((float)($food["price"] ?? 0), 2); ?></div>
                            <div class="stock <?php echo $stockClass; ?>"><i class="bi bi-box-seam"></i>
                                <?php echo $qty; ?> item<?php echo $qty === 1 ? "" : "s"; ?> left</div>
                            <div class="status-row"><span
                                    class="badge-status <?php echo $isActive ? "active" : "inactive"; ?>"><?php echo $isActive ? "Active" : "Inactive"; ?></span><label
                                    class="switch"><input type="checkbox" <?php echo $isActive ? "checked" : ""; ?>
                                        onchange="changeProductStatus(<?php echo $foodId; ?>, this);"><span
                                        class="slider"></span></label></div>
                            <div class="actions"><button class="btn update-btn"
                                    onclick="openProductUpdate(<?php echo $foodId; ?>)"><i
                                        class="bi bi-pencil-square"></i> Update</button><button class="btn remove-btn"
                                    onclick="removeMyProduct(<?php echo $foodId; ?>)"><i class="bi bi-trash3"></i>
                                    Remove</button></div>
                        </div>
                    </article>
                    <?php } ?>
                </div>
                <div class="search-empty" id="searchEmpty"><i class="bi bi-search fs-2"></i>
                    <p class="mt-2 mb-0">No products match your search.</p>
                </div>

                <?php if ($totalPages > 1) { ?>
                <nav class="mt-4" aria-label="Product pages">
                    <ul class="pagination justify-content-center">
                        <li class="page-item <?php echo $page <= 1 ? "disabled" : ""; ?>"><a class="page-link"
                                href="<?php echo $page <= 1 ? "#" : "?page=" . ($page - 1); ?>">&laquo;</a></li>
                        <?php for ($number = 1; $number <= $totalPages; $number++) { ?><li
                            class="page-item <?php echo $number === $page ? "active" : ""; ?>"><a class="page-link"
                                href="?page=<?php echo $number; ?>"><?php echo $number; ?></a></li><?php } ?>
                        <li class="page-item <?php echo $page >= $totalPages ? "disabled" : ""; ?>"><a class="page-link"
                                href="<?php echo $page >= $totalPages ? "#" : "?page=" . ($page + 1); ?>">&raquo;</a>
                        </li>
                    </ul>
                </nav>
                <?php } ?>
                <?php } ?>
            </section>
        </div>
    </main>

    <footer>
        <div class="container py-4">
            <div class="row g-4">
                <div class="col-md-3">
                    <h5>Taster Hub</h5>
                    <p class="mb-0">Quality food, simple ordering, and a better local food marketplace.</p>
                </div>
                <div class="col-md-3">
                    <h5>Contact</h5>
                    <p class="mb-1"><i class="bi bi-house-fill"></i> 111/2A Colombo 2</p>
                    <p class="mb-1">TasterHub@gmail.com</p>
                    <p class="mb-0"><i class="bi bi-telephone-fill"></i> +94 112 356 356</p>
                </div>
                <div class="col-md-3">
                    <h5>Follow Us</h5><a href="#" class="social"><i class="bi bi-facebook"></i></a><a href="#"
                        class="social"><i class="bi bi-whatsapp"></i></a><a href="#" class="social"><i
                            class="bi bi-linkedin"></i></a><a href="#" class="social"><i class="bi bi-youtube"></i></a>
                </div>
                <div class="col-md-3">
                    <h5>Newsletter</h5>
                    <form onsubmit="event.preventDefault(); alert('Thank you for subscribing!');">
                        <div class="input-group"><input class="form-control" type="email" placeholder="Enter your email"
                                required><button class="btn btn-warning" type="submit">Subscribe</button></div>
                    </form>
                </div>
            </div>
            <div class="border-top mt-4 pt-3 text-center small text-secondary">&copy; <?php echo date("Y"); ?> Taster
                Hub. All Rights Reserved.</div>
        </div>
    </footer>

    <script>
    function openProductUpdate(id) {
        const xhr = new XMLHttpRequest();
        xhr.onreadystatechange = function() {
            if (xhr.readyState === 4) {
                if (xhr.status === 200 && xhr.responseText.trim() === "Success") {
                    window.location.href = "updateProduct.php";
                } else {
                    alert(xhr.responseText || "Could not open update page.");
                }
            }
        };
        xhr.open("GET", "sendIdProcess.php?id=" + encodeURIComponent(id), true);
        xhr.send();
    }

    function changeProductStatus(id, checkbox) {
        checkbox.disabled = true;
        const xhr = new XMLHttpRequest();
        xhr.onreadystatechange = function() {
            if (xhr.readyState === 4) {
                const response = xhr.responseText.trim();
                if (xhr.status === 200 && (response === "activated" || response === "deactivated")) {
                    window.location.reload();
                } else {
                    checkbox.checked = !checkbox.checked;
                    checkbox.disabled = false;
                    alert(response || "Could not change product status.");
                }
            }
        };
        xhr.open("GET", "changeStatusProcess.php?id=" + encodeURIComponent(id), true);
        xhr.send();
    }

    function removeMyProduct(id) {
        if (!confirm("Are you sure you want to remove this product?")) return;
        const xhr = new XMLHttpRequest();
        xhr.open("POST", "removeProduct.php", true);
        xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
        xhr.onreadystatechange = function() {
            if (xhr.readyState === 4) {
                if (xhr.status === 200 && xhr.responseText.trim() === "success") {
                    const card = document.getElementById("product-" + id);
                    if (card) card.remove();
                    alert("Product removed successfully!");
                } else {
                    alert(xhr.responseText || "Could not remove product.");
                }
            }
        };
        xhr.send("id=" + encodeURIComponent(id));
    }

    function applyProductFilters() {
        const searchText = document.getElementById("productSearch").value.toLowerCase().trim();
        const timeSort = document.querySelector('input[name="timeSort"]:checked');
        const qtySort = document.querySelector('input[name="qtySort"]:checked');
        const grid = document.getElementById("productsGrid");
        const cards = Array.from(grid.querySelectorAll(".product-card"));

        cards.forEach(function(card) {
            card.style.display = (card.dataset.title || "").includes(searchText) ? "grid" : "none";
        });

        cards.sort(function(a, b) {
            if (timeSort) {
                return timeSort.value === "new" ? Number(b.dataset.id) - Number(a.dataset.id) : Number(a.dataset
                    .id) - Number(b.dataset.id);
            }
            if (qtySort) {
                return qtySort.value === "high" ? Number(b.dataset.qty) - Number(a.dataset.qty) : Number(a
                    .dataset.qty) - Number(b.dataset.qty);
            }
            return 0;
        });

        cards.forEach(function(card) {
            grid.appendChild(card);
        });
        document.getElementById("searchEmpty").classList.toggle("show", cards.filter(function(card) {
            return card.style.display !== "none";
        }).length === 0);
    }

    function clearProductFilters() {
        document.getElementById("productSearch").value = "";
        document.querySelectorAll('input[name="timeSort"], input[name="qtySort"]').forEach(function(input) {
            input.checked = false;
        });
        document.querySelectorAll(".product-card").forEach(function(card) {
            card.style.display = "grid";
        });
        document.getElementById("searchEmpty").classList.remove("show");
    }

    document.getElementById("productSearch")?.addEventListener("input", applyProductFilters);
    </script>
</body>

</html>