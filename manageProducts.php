<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

function manageProductsAdminIsValid($admin)
{
    if (!is_array($admin)) {
        return false;
    }

    return trim((string)($admin["fname"] ?? $admin["first_name"] ?? "")) !== "" ||
        trim((string)($admin["lname"] ?? $admin["last_name"] ?? "")) !== "" ||
        trim((string)($admin["email"] ?? "")) !== "";
}

if (!isset($_SESSION["au"]) || !manageProductsAdminIsValid($_SESSION["au"])) {
    unset($_SESSION["au"]);
    header("Location: adminSignin.php?access=required", true, 303);
    exit();
}

require_once "connection.php";
Database::setUpConnection();
$conn = Database::$connection;

function mpH($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function mpJs($value)
{
    return json_encode((string)$value, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
}

function mpName($firstName, $lastName, $fallback = "Seller")
{
    $name = trim((string)$firstName . " " . (string)$lastName);
    return $name !== "" ? $name : $fallback;
}

function mpProductImage($storedPath)
{
    $storedPath = trim(str_replace("\\", "/", (string)$storedPath));
    $storedPath = preg_replace('#/+#', '/', $storedPath);

    if ($storedPath === "" || $storedPath === "add_p.png" || strpos($storedPath, "../") !== false) {
        return "";
    }
    if (preg_match('#^https?://#i', $storedPath) || preg_match('#^data:image/(png|jpeg|gif|webp);base64,#i', $storedPath)) {
        return $storedPath;
    }

    $filename = basename($storedPath);
    $candidates = array(
        $storedPath,
        "resource/food_images/" . rawurlencode($filename),
        "resources/food_images/" . rawurlencode($filename),
        "resource/all_images/" . rawurlencode($filename),
        "resources/all_images/" . rawurlencode($filename)
    );
    foreach ($candidates as $candidate) {
        $diskPath = __DIR__ . DIRECTORY_SEPARATOR . str_replace("/", DIRECTORY_SEPARATOR, rawurldecode($candidate));
        if (is_file($diskPath)) {
            return $candidate;
        }
    }
    return $candidates[0] ?? "";
}

function mpDescription($product)
{
    foreach (array("description", "food_description", "details", "note") as $key) {
        if (array_key_exists($key, $product) && trim((string)$product[$key]) !== "") {
            return trim((string)$product[$key]);
        }
    }
    return "No description is available for this product.";
}

function mpDateParts($value)
{
    $timestamp = strtotime((string)$value);
    if (!$timestamp) {
        return array("—", "");
    }
    return array(date("d M Y", $timestamp), date("h:i A", $timestamp));
}

if (empty($_SESSION["admin_products_action_token"])) {
    $_SESSION["admin_products_action_token"] = bin2hex(random_bytes(32));
}
$productActionToken = (string)$_SESSION["admin_products_action_token"];

$admin = is_array($_SESSION["au"]) ? $_SESSION["au"] : array();
$adminName = mpName($admin["fname"] ?? $admin["first_name"] ?? "", $admin["lname"] ?? $admin["last_name"] ?? "", "Administrator");
$adminEmail = trim((string)($admin["email"] ?? ""));
$adminInitials = strtoupper(substr(trim((string)($admin["fname"] ?? $admin["first_name"] ?? "")), 0, 1) . substr(trim((string)($admin["lname"] ?? $admin["last_name"] ?? "")), 0, 1));
if ($adminInitials === "") {
    $adminInitials = "AD";
}

$resultsPerPage = 20;
$totalRs = $conn->query("SELECT COUNT(*) AS total_products FROM `food`");
$totalProducts = ($totalRs && ($totalRow = $totalRs->fetch_assoc())) ? (int)$totalRow["total_products"] : 0;
$totalPages = max(1, (int)ceil($totalProducts / $resultsPerPage));
$currentPage = max(1, (int)($_GET["page"] ?? 1));
$currentPage = min($currentPage, $totalPages);
$offset = ($currentPage - 1) * $resultsPerPage;

$activeRs = $conn->query("SELECT COUNT(*) AS total FROM `food` WHERE `status_status_id`=1");
$activeProducts = ($activeRs && ($activeRow = $activeRs->fetch_assoc())) ? (int)$activeRow["total"] : 0;
$blockedRs = $conn->query("SELECT COUNT(*) AS total FROM `food` WHERE `status_status_id`!=1");
$blockedProducts = ($blockedRs && ($blockedRow = $blockedRs->fetch_assoc())) ? (int)$blockedRow["total"] : 0;
$categoryRs = $conn->query("SELECT * FROM `category` ORDER BY `cat_name` ASC");
$categories = array();
if ($categoryRs) {
    while ($category = $categoryRs->fetch_assoc()) {
        $categories[] = $category;
    }
}
$categoryCount = count($categories);

$productsSql = "SELECT f.*, u.`first_name` AS seller_first_name, u.`last_name` AS seller_last_name, " .
    "(SELECT fi.`img_path` FROM `food_image` fi WHERE fi.`food_id`=f.`id` LIMIT 1) AS product_image " .
    "FROM `food` f LEFT JOIN `user` u ON f.`user_email`=u.`email` " .
    "ORDER BY f.`datetime_added` DESC, f.`id` DESC LIMIT " . $resultsPerPage . " OFFSET " . $offset;
$productsRs = $conn->query($productsSql);
$products = array();
if ($productsRs) {
    while ($product = $productsRs->fetch_assoc()) {
        $product["resolved_image"] = mpProductImage($product["product_image"] ?? "");
        $product["seller_name"] = mpName($product["seller_first_name"] ?? "", $product["seller_last_name"] ?? "", $product["user_email"] ?? "Unknown seller");
        $product["safe_description"] = mpDescription($product);
        $products[] = $product;
    }
}

$shownProducts = count($products);
$firstShown = $totalProducts > 0 ? $offset + 1 : 0;
$lastShown = $totalProducts > 0 ? $offset + $shownProducts : 0;
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#172554">
    <title>Manage Products | Taster Hub Admin</title>
    <link rel="stylesheet" href="bootstrap.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="icon" href="resources/logo.png">
    <style>
    :root {
        --ink: #172033;
        --muted: #667085;
        --line: #e5eaf1;
        --blue: #2768f4;
        --navy: #172554;
        --canvas: #f5f7fc;
        --green: #059669;
        --red: #dc4556;
        --purple: #7c3aed;
    }

    * {
        box-sizing: border-box;
    }

    body {
        min-width: 320px;
        margin: 0;
        color: var(--ink);
        background: var(--canvas);
        font-family: Inter, Arial, Helvetica, sans-serif;
    }

    .admin-app {
        display: grid;
        grid-template-columns: 274px minmax(0, 1fr);
        min-height: 100vh;
    }

    /* Sidebar */
    .sidebar {
        position: sticky;
        top: 0;
        z-index: 30;
        display: flex;
        height: 100vh;
        flex-direction: column;
        overflow-y: auto;
        color: #cbd5e1;
        background: linear-gradient(180deg, #101828 0%, #172554 100%);
    }

    .sidebar-brand {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 24px 22px;
        border-bottom: 1px solid rgba(255, 255, 255, .1);
        color: #fff;
        font-family: Georgia, serif;
        font-size: 22px;
        font-weight: 800;
        text-decoration: none;
    }

    .sidebar-brand img {
        width: 37px;
        height: 37px;
        border-radius: 12px;
        background: #fff;
        object-fit: cover;
    }

    .sidebar-user {
        display: flex;
        align-items: center;
        gap: 11px;
        margin: 19px 15px 5px;
        padding: 13px;
        border: 1px solid rgba(255, 255, 255, .1);
        border-radius: 15px;
        background: rgba(255, 255, 255, .055);
    }

    .user-initials {
        display: grid;
        width: 43px;
        height: 43px;
        flex: 0 0 43px;
        place-items: center;
        border: 2px solid #f8c450;
        border-radius: 14px;
        color: #172554;
        background: #fff2c7;
        font-size: 14px;
        font-weight: 900;
    }

    .sidebar-user h2 {
        overflow: hidden;
        margin: 0;
        color: #fff;
        font-size: 14px;
        font-weight: 800;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .sidebar-user p {
        margin: 4px 0 0;
        color: #aab6c7;
        font-size: 11px;
    }

    .navigation {
        display: grid;
        gap: 6px;
        margin: 16px 14px;
    }

    .nav-caption {
        margin: 4px 10px 5px;
        color: #8392a6;
        font-size: 10px;
        font-weight: 800;
        letter-spacing: .09em;
        text-transform: uppercase;
    }

    .navigation a {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px 13px;
        border-radius: 10px;
        color: #c9d4e3;
        font-size: 14px;
        font-weight: 800;
        text-decoration: none;
        transition: .18s;
    }

    .navigation a i {
        width: 19px;
        color: #8ca3c1;
        font-size: 17px;
        text-align: center;
    }

    .navigation a:hover {
        color: #fff;
        background: rgba(255, 255, 255, .08);
        transform: translateX(2px);
    }

    .navigation a.active {
        color: #fff;
        background: linear-gradient(135deg, #2a72f8, #5f45e5);
        box-shadow: 0 10px 22px rgba(0, 0, 0, .2);
    }

    .navigation a.active i {
        color: #fff;
    }

    .sidebar-summary {
        margin: 3px 14px 17px;
        padding: 16px;
        border: 1px solid rgba(255, 255, 255, .1);
        border-radius: 15px;
        background: rgba(255, 255, 255, .055);
    }

    .sidebar-summary h3 {
        display: flex;
        align-items: center;
        gap: 8px;
        margin: 0 0 11px;
        color: #fff;
        font-size: 13px;
        font-weight: 800;
    }

    .sidebar-summary h3 i {
        color: #f7bd47;
    }

    .summary-line {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 8px 0;
        border-top: 1px solid rgba(255, 255, 255, .09);
        color: #cbd5e1;
        font-size: 12px;
    }

    .summary-line strong {
        color: #fff;
        font-size: 13px;
    }

    .summary-line:first-of-type {
        border-top: 0;
    }

    .summary-dot {
        display: inline-block;
        width: 7px;
        height: 7px;
        margin-right: 6px;
        border-radius: 50%;
        background: #4de59d;
    }

    .summary-dot.blocked {
        background: #ff8090;
    }

    .sidebar-signout {
        margin-top: auto;
        padding: 15px;
        border-top: 1px solid rgba(255, 255, 255, .1);
    }

    .sidebar-signout a {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 11px;
        border: 1px solid rgba(255, 255, 255, .16);
        border-radius: 10px;
        color: #fecaca;
        font-size: 13px;
        font-weight: 800;
        text-decoration: none;
        transition: .18s;
    }

    .sidebar-signout a:hover {
        color: #fff;
        border-color: #e14c59;
        background: #dc4353;
    }

    /* Main */
    .main {
        min-width: 0;
        padding: 31px;
    }

    .mobile-head,
    .sidebar-toggle,
    .sidebar-close,
    .sidebar-backdrop {
        display: none;
    }

    .page-top {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 20px;
        margin-bottom: 24px;
    }

    .page-kicker {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 10px;
        border-radius: 999px;
        color: #3959bf;
        background: #e8edff;
        font-size: 11px;
        font-weight: 900;
    }

    .page-top h1 {
        margin: 10px 0 4px;
        color: #111c32;
        font-size: 35px;
        font-weight: 900;
        letter-spacing: -1.2px;
    }

    .page-top p {
        margin: 0;
        color: var(--muted);
        font-size: 14px;
    }

    .back-dashboard {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 11px 14px;
        border: 1px solid #d8e0ec;
        border-radius: 11px;
        color: #38506f;
        background: #fff;
        box-shadow: 0 7px 18px rgba(16, 24, 40, .04);
        font-size: 12px;
        font-weight: 900;
        text-decoration: none;
        transition: .18s;
    }

    .back-dashboard:hover {
        color: #155dbc;
        border-color: #b8cdf0;
        background: #f8fbff;
    }

    .product-stats {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 15px;
        margin-bottom: 20px;
    }

    .stat-card {
        padding: 18px 19px;
        border: 1px solid var(--line);
        border-radius: 16px;
        background: #fff;
        box-shadow: 0 8px 20px rgba(16, 24, 40, .045);
    }

    .stat-icon {
        display: grid;
        width: 42px;
        height: 42px;
        place-items: center;
        margin-bottom: 12px;
        border-radius: 13px;
        color: #1f63cc;
        background: #e8f1ff;
        font-size: 19px;
    }

    .green .stat-icon {
        color: #087443;
        background: #dcfae6;
    }

    .red .stat-icon {
        color: #b42338;
        background: #fee8ec;
    }

    .purple .stat-icon {
        color: #6938b7;
        background: #f0e9ff;
    }

    .stat-label {
        display: block;
        color: #667085;
        font-size: 12px;
        font-weight: 800;
    }

    .stat-value {
        display: block;
        margin-top: 4px;
        color: #172033;
        font-size: 24px;
        font-weight: 900;
    }

    .stat-note {
        display: block;
        margin-top: 4px;
        color: #98a2b3;
        font-size: 10px;
        font-weight: 700;
    }

    .products-panel,
    .categories-panel {
        overflow: hidden;
        border: 1px solid var(--line);
        border-radius: 18px;
        background: #fff;
        box-shadow: 0 9px 23px rgba(16, 24, 40, .05);
    }

    .categories-panel {
        margin-top: 20px;
    }

    .panel-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 18px;
        padding: 18px 20px;
        border-bottom: 1px solid #edf0f4;
    }

    .panel-title {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .panel-title-icon {
        display: grid;
        width: 39px;
        height: 39px;
        place-items: center;
        border-radius: 12px;
        color: #2768f4;
        background: #e7f0ff;
        font-size: 18px;
    }

    .panel-title h2 {
        margin: 0;
        color: #172033;
        font-size: 17px;
        font-weight: 900;
    }

    .panel-title p {
        margin: 4px 0 0;
        color: #98a2b3;
        font-size: 11px;
    }

    .panel-tools {
        display: flex;
        align-items: center;
        gap: 11px;
    }

    .record-count {
        padding: 7px 10px;
        border-radius: 999px;
        color: #155dbc;
        background: #eaf2ff;
        font-size: 11px;
        font-weight: 900;
        white-space: nowrap;
    }

    .search-wrap {
        position: relative;
        width: 245px;
    }

    .search-wrap i {
        position: absolute;
        top: 50%;
        left: 12px;
        color: #75849a;
        font-size: 14px;
        transform: translateY(-50%);
    }

    .search-wrap input {
        min-height: 39px;
        padding-left: 34px;
        border: 1px solid #dce3ed;
        border-radius: 9px;
        box-shadow: none;
        color: #344054;
        font-size: 12px;
    }

    .search-wrap input:focus {
        border-color: #5a91ed;
        box-shadow: 0 0 0 .2rem rgba(39, 104, 244, .1);
    }

    .products-table {
        min-width: 815px;
        margin: 0;
    }

    .products-table th {
        padding: 13px 16px;
        border: 0;
        color: #667085;
        background: #fbfcff;
        font-size: 10px;
        font-weight: 900;
        letter-spacing: .065em;
        text-transform: uppercase;
    }

    .products-table td {
        padding: 14px 16px;
        border-color: #edf0f4;
        color: #475467;
        font-size: 12px;
        vertical-align: middle;
    }

    .products-table tbody tr {
        transition: background .15s;
    }

    .products-table tbody tr:hover {
        background: #fbfdff;
    }

    .product-cell {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 205px;
    }

    .product-thumb {
        position: relative;
        display: grid;
        width: 47px;
        height: 47px;
        flex: 0 0 47px;
        place-items: center;
        overflow: hidden;
        border: 1px solid #d9e4f3;
        border-radius: 12px;
        color: #1e64d1;
        background: #eaf2ff;
        font-size: 19px;
    }

    .product-thumb img {
        position: absolute;
        inset: 0;
        z-index: 1;
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .product-thumb.has-image .thumb-icon {
        opacity: 0;
    }

    .product-name {
        display: block;
        overflow: hidden;
        max-width: 185px;
        border: 0;
        padding: 0;
        color: #172033;
        background: transparent;
        font-size: 13px;
        font-weight: 900;
        text-align: left;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .product-name:hover {
        color: #185fc7;
    }

    .product-meta {
        display: block;
        overflow: hidden;
        max-width: 185px;
        margin-top: 3px;
        color: #98a2b3;
        font-size: 10px;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .price {
        color: #172033;
        font-weight: 900;
        white-space: nowrap;
    }

    .qty,
    .date-cell {
        color: #475467;
        font-weight: 700;
        white-space: nowrap;
    }

    .status-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 6px 8px;
        border-radius: 999px;
        font-size: 10px;
        font-weight: 900;
        white-space: nowrap;
    }

    .status-pill.active {
        color: #087443;
        background: #dcfae6;
    }

    .status-pill.blocked {
        color: #b42338;
        background: #fee8ec;
    }

    .product-actions {
        display: flex;
        justify-content: flex-end;
        gap: 7px;
    }

    .view-button {
        display: grid;
        width: 34px;
        height: 34px;
        place-items: center;
        border: 1px solid #cfe0ff;
        border-radius: 8px;
        color: #1761ca;
        background: #eef5ff;
    }

    .view-button:hover {
        border-color: #83afea;
        color: #0d4ca8;
        background: #e4efff;
    }

    .block-action {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 88px;
        min-height: 34px;
        padding: 7px 9px;
        border-radius: 8px;
        font-size: 11px;
        font-weight: 800;
    }

    .block-action:disabled {
        cursor: not-allowed;
        opacity: .7;
    }

    .products-empty {
        padding: 52px 20px;
        color: #75849a;
        text-align: center;
    }

    .products-empty i {
        display: block;
        margin-bottom: 10px;
        color: #aebbc9;
        font-size: 36px;
    }

    .search-empty[hidden] {
        display: none;
    }

    .search-empty {
        padding: 30px 20px;
        border-top: 1px solid #edf0f4;
        color: #75849a;
        text-align: center;
        font-size: 12px;
    }

    .list-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 13px;
        padding: 15px 20px;
        border-top: 1px solid #edf0f4;
    }

    .list-footer p {
        margin: 0;
        color: #8793a5;
        font-size: 11px;
        font-weight: 700;
    }

    .pagination {
        gap: 5px;
        margin: 0;
    }

    .pagination .page-link {
        display: grid;
        width: 34px;
        height: 34px;
        place-items: center;
        padding: 0;
        border: 1px solid #dce3ed;
        border-radius: 8px !important;
        color: #536176;
        background: #fff;
        font-size: 12px;
        font-weight: 900;
    }

    .pagination .page-item.active .page-link {
        border-color: #2768f4;
        background: #2768f4;
        box-shadow: 0 5px 11px rgba(39, 104, 244, .18);
    }

    .pagination .page-item.disabled .page-link {
        color: #b8c1ce;
        background: #f7f8fa;
    }

    .category-content {
        padding: 18px 20px 20px;
    }

    .category-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(190px, 1fr));
        gap: 10px;
    }

    .category {
        display: flex;
        align-items: center;
        gap: 9px;
        min-height: 48px;
        padding: 11px 12px;
        border: 1px solid #e3e9f1;
        border-radius: 10px;
        color: #344054;
        background: #fff;
        font-size: 12px;
        font-weight: 800;
    }

    .category i {
        color: #7c3aed;
        font-size: 16px;
    }

    .category-empty {
        padding: 10px 0;
        color: #8793a5;
        font-size: 12px;
    }

    .add-category {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        min-height: 39px;
        border: 0;
        border-radius: 9px;
        background: #2768f4;
        font-size: 11px;
        font-weight: 900;
    }

    .add-category:hover {
        background: #175bc9;
    }

    .detail-modal .modal-content,
    .category-modal .modal-content {
        overflow: hidden;
        border: 0;
        border-radius: 17px;
        box-shadow: 0 20px 48px rgba(15, 23, 42, .23);
    }

    .detail-modal .modal-header,
    .category-modal .modal-header {
        padding: 18px 20px;
        border: 0;
        color: #fff;
        background: linear-gradient(135deg, #172554, #2768f4);
    }

    .detail-modal .modal-title,
    .category-modal .modal-title {
        font-size: 17px;
        font-weight: 900;
    }

    .detail-modal .btn-close,
    .category-modal .btn-close {
        filter: brightness(0) invert(1);
    }

    .detail-modal .modal-body,
    .category-modal .modal-body {
        padding: 20px;
    }

    .detail-image {
        position: relative;
        display: grid;
        width: 100%;
        height: 210px;
        place-items: center;
        overflow: hidden;
        margin-bottom: 17px;
        border-radius: 13px;
        color: #2164d0;
        background: #edf3fb;
        font-size: 42px;
    }

    .detail-image img {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .detail-image.has-image .detail-icon {
        opacity: 0;
    }

    .detail-row {
        display: grid;
        grid-template-columns: 105px minmax(0, 1fr);
        gap: 10px;
        padding: 10px 0;
        border-bottom: 1px solid #eef1f5;
        font-size: 12px;
    }

    .detail-row:last-child {
        border-bottom: 0;
    }

    .detail-label {
        color: #46556b;
        font-weight: 900;
    }

    .detail-description {
        color: #475467;
        line-height: 1.55;
        white-space: pre-wrap;
    }

    .detail-modal .modal-footer,
    .category-modal .modal-footer {
        padding: 14px 20px;
        border: 0;
        border-top: 1px solid #edf0f4;
    }

    .category-modal .form-label {
        color: #344054;
        font-size: 12px;
        font-weight: 800;
    }

    .category-modal .form-control {
        min-height: 43px;
        border-radius: 9px;
        font-size: 13px;
    }

    .category-modal .btn {
        min-height: 40px;
        border-radius: 9px;
        font-size: 12px;
        font-weight: 900;
    }

    .admin-toast {
        position: fixed;
        right: 18px;
        bottom: 18px;
        z-index: 2000;
        display: flex;
        align-items: flex-start;
        gap: 10px;
        width: min(365px, calc(100vw - 36px));
        padding: 14px;
        border: 1px solid #b9e8d0;
        border-radius: 12px;
        color: #08673e;
        background: #effdf5;
        box-shadow: 0 14px 32px rgba(15, 23, 42, .16);
        opacity: 0;
        pointer-events: none;
        transform: translateY(14px);
        transition: .22s;
    }

    .admin-toast.show {
        opacity: 1;
        transform: translateY(0);
    }

    .admin-toast.error {
        border-color: #f7c8cc;
        color: #b42338;
        background: #fff4f4;
    }

    .admin-toast i {
        font-size: 18px;
    }

    .admin-toast strong {
        display: block;
        font-size: 13px;
    }

    .admin-toast span {
        display: block;
        margin-top: 2px;
        font-size: 12px;
        line-height: 1.45;
    }

    @media(max-width:900px) {
        .admin-app {
            display: block;
        }

        .mobile-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 15px;
            color: #fff;
            background: #101828;
        }

        .mobile-head a {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #fff;
            font-family: Georgia, serif;
            font-size: 19px;
            font-weight: 800;
            text-decoration: none;
        }

        .mobile-head img {
            width: 31px;
            height: 31px;
            border-radius: 9px;
            background: #fff;
            object-fit: cover;
        }

        .sidebar-toggle {
            display: grid;
            width: 39px;
            height: 39px;
            place-items: center;
            border: 1px solid rgba(255, 255, 255, .25);
            border-radius: 9px;
            color: #fff;
            background: rgba(255, 255, 255, .06);
        }

        .sidebar {
            position: fixed;
            z-index: 1051;
            width: 278px;
            max-width: 84vw;
            height: 100dvh;
            transform: translateX(-106%);
            transition: transform .25s ease;
            box-shadow: 15px 0 38px rgba(15, 23, 42, .32);
        }

        .sidebar.open {
            transform: translateX(0);
        }

        .sidebar-close {
            position: absolute;
            top: 13px;
            right: 12px;
            display: grid;
            width: 34px;
            height: 34px;
            place-items: center;
            border: 1px solid rgba(255, 255, 255, .15);
            border-radius: 8px;
            color: #fff;
            background: rgba(255, 255, 255, .06);
        }

        .sidebar-brand {
            padding-right: 56px;
        }

        .sidebar-backdrop {
            position: fixed;
            z-index: 1050;
            inset: 0;
            background: rgba(15, 23, 42, .52);
        }

        .sidebar-backdrop.show {
            display: block;
        }

        .main {
            padding: 24px 14px 42px;
        }

        .page-top {
            flex-direction: column;
        }

        .back-dashboard {
            align-self: flex-start;
        }

        .panel-top {
            align-items: flex-start;
            flex-direction: column;
        }

        .panel-tools {
            width: 100%;
            justify-content: space-between;
        }

        .search-wrap {
            flex: 1;
            width: auto;
            max-width: 310px;
        }

        .product-stats {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media(max-width:620px) {
        .main {
            padding: 20px 12px 38px;
        }

        .page-top h1 {
            font-size: 29px;
        }

        .product-stats {
            grid-template-columns: 1fr;
            gap: 10px;
        }

        .stat-card {
            min-height: 103px;
        }

        .panel-top {
            padding: 16px;
        }

        .panel-tools {
            align-items: stretch;
            flex-direction: column;
        }

        .record-count {
            align-self: flex-start;
        }

        .search-wrap {
            width: 100%;
            max-width: none;
        }

        .list-footer {
            align-items: flex-start;
            flex-direction: column;
            padding: 14px 16px;
        }

        .pagination {
            flex-wrap: wrap;
        }

        .products-table {
            min-width: 740px;
        }

        .product-actions {
            justify-content: flex-start;
        }

        .detail-row {
            grid-template-columns: 85px minmax(0, 1fr);
        }

        .detail-image {
            height: 180px;
        }
    }
    </style>
</head>

<body>
    <div class="mobile-head"><a href="adminPanel.php"><img src="resources/logo.png"
                onerror="this.onerror=null;this.src='resource/logo.svg';" alt="Taster Hub">Taster Hub Admin</a><button
            id="openSidebar" class="sidebar-toggle" type="button" aria-label="Open menu"><i
                class="bi bi-list"></i></button></div>
    <div id="backdrop" class="sidebar-backdrop"></div>

    <div class="admin-app">
        <aside id="sidebar" class="sidebar">
            <button id="closeSidebar" class="sidebar-close" type="button" aria-label="Close menu"><i
                    class="bi bi-x-lg"></i></button>
            <a class="sidebar-brand" href="adminPanel.php"><img src="resources/logo.png"
                    onerror="this.onerror=null;this.src='resource/logo.svg';" alt="Taster Hub"><span>Taster
                    Hub</span></a>
            <div class="sidebar-user"><span class="user-initials"><?php echo mpH($adminInitials); ?></span>
                <div>
                    <h2><?php echo mpH($adminName); ?></h2>
                    <p>System administrator</p>
                </div>
            </div>
            <nav class="navigation" aria-label="Admin navigation"><span class="nav-caption">Main menu</span><a
                    href="adminPanel.php"><i class="bi bi-grid-1x2-fill"></i> Dashboard</a><a href="manageUsers.php"><i
                        class="bi bi-people-fill"></i> Manage Users</a><a class="active" href="manageProducts.php"><i
                        class="bi bi-box-seam-fill"></i> Manage Products</a></nav>
            <section class="sidebar-summary" aria-label="Product summary">
                <h3><i class="bi bi-box-seam-fill"></i> Product overview</h3>
                <div class="summary-line"><span>All products</span><strong
                        data-total-count><?php echo number_format($totalProducts); ?></strong></div>
                <div class="summary-line"><span><i class="summary-dot"></i>Active</span><strong
                        data-active-count><?php echo number_format($activeProducts); ?></strong></div>
                <div class="summary-line"><span><i class="summary-dot blocked"></i>Blocked</span><strong
                        data-blocked-count><?php echo number_format($blockedProducts); ?></strong></div>
            </section>
            <div class="sidebar-signout"><a href="adminSignout.php"><i class="bi bi-box-arrow-right"></i> Sign out</a>
            </div>
        </aside>

        <main id="manageProductsApp" class="main" data-action-token="<?php echo mpH($productActionToken); ?>">
            <header class="page-top">
                <div><span class="page-kicker"><i class="bi bi-boxes"></i> Product administration</span>
                    <h1>Manage Products</h1>
                    <p>Review marketplace listings, availability, and seller product access.</p>
                </div><a href="adminPanel.php" class="back-dashboard"><i class="bi bi-arrow-left"></i> Back to
                    Dashboard</a>
            </header>
            <section class="product-stats" aria-label="Product statistics">
                <article class="stat-card"><span class="stat-icon"><i class="bi bi-box-seam-fill"></i></span><span
                        class="stat-label">Total Products</span><strong class="stat-value"
                        data-total-count><?php echo number_format($totalProducts); ?></strong><span
                        class="stat-note">All marketplace listings</span></article>
                <article class="stat-card green"><span class="stat-icon"><i
                            class="bi bi-check-circle-fill"></i></span><span class="stat-label">Active
                        Products</span><strong class="stat-value"
                        data-active-count><?php echo number_format($activeProducts); ?></strong><span
                        class="stat-note">Visible to customers</span></article>
                <article class="stat-card red"><span class="stat-icon"><i class="bi bi-lock-fill"></i></span><span
                        class="stat-label">Blocked Products</span><strong class="stat-value"
                        data-blocked-count><?php echo number_format($blockedProducts); ?></strong><span
                        class="stat-note">Hidden from customers</span></article>
                <article class="stat-card purple"><span class="stat-icon"><i class="bi bi-tags-fill"></i></span><span
                        class="stat-label">Categories</span><strong
                        class="stat-value"><?php echo number_format($categoryCount); ?></strong><span
                        class="stat-note">Available food categories</span></article>
            </section>

            <section class="products-panel">
                <div class="panel-top">
                    <div class="panel-title"><span class="panel-title-icon"><i class="bi bi-card-list"></i></span>
                        <div>
                            <h2>Product Directory</h2>
                            <p id="directorySubtext">Showing
                                <?php echo number_format($firstShown); ?>–<?php echo number_format($lastShown); ?> of
                                <?php echo number_format($totalProducts); ?> products</p>
                        </div>
                    </div>
                    <div class="panel-tools"><span class="record-count"><i class="bi bi-database-fill"></i>
                            <?php echo number_format($totalProducts); ?> records</span><label class="search-wrap"
                            for="productSearch"><i class="bi bi-search"></i><input type="search" id="productSearch"
                                class="form-control" placeholder="Search this page"></label></div>
                </div>
                <?php if ($shownProducts > 0) { ?>
                <div class="table-responsive">
                    <table class="table products-table align-middle">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Price</th>
                                <th>Quantity</th>
                                <th>Added</th>
                                <th>Status</th>
                                <th class="text-end">Access</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($products as $product) {
                                    $productId = (int)($product["id"] ?? 0);
                                    $title = trim((string)($product["title"] ?? ""));
                                    if ($title === "") {
                                        $title = "Untitled product";
                                    }
                                    $imagePath = $product["resolved_image"] ?? "";
                                    $isActive = (int)($product["status_status_id"] ?? 1) === 1;
                                    $dateParts = mpDateParts($product["datetime_added"] ?? "");
                                    $searchText = strtolower($title . " " . ($product["seller_name"] ?? "") . " " . ($product["price"] ?? "")); ?>
                            <tr data-product-row data-search="<?php echo mpH($searchText); ?>">
                                <td>
                                    <div class="product-cell"><span
                                            class="product-thumb<?php echo $imagePath !== "" ? " has-image" : ""; ?>"><i
                                                class="bi bi-image thumb-icon"></i><?php if ($imagePath !== "") { ?><img
                                                src="<?php echo mpH($imagePath); ?>" alt="<?php echo mpH($title); ?>"
                                                onerror="this.remove();this.parentElement.classList.remove('has-image');"><?php } ?></span><span><button
                                                type="button" class="product-name"
                                                title="View <?php echo mpH($title); ?>"
                                                onclick="openProductModal(<?php echo $productId; ?>);"><?php echo mpH($title); ?></button><small
                                                class="product-meta">#<?php echo $productId; ?> &middot;
                                                <?php echo mpH($product["seller_name"] ?? "Unknown seller"); ?></small></span>
                                    </div>
                                </td>
                                <td><span class="price">Rs.
                                        <?php echo number_format((float)($product["price"] ?? 0), 2); ?></span></td>
                                <td><span class="qty"><?php echo max(0, (int)($product["qty"] ?? 0)); ?> left</span>
                                </td>
                                <td><span class="date-cell"><?php echo mpH($dateParts[0]); ?><small
                                            class="d-block text-muted mt-1"><?php echo mpH($dateParts[1]); ?></small></span>
                                </td>
                                <td><span class="status-pill <?php echo $isActive ? "active" : "blocked"; ?>"><i
                                            class="bi <?php echo $isActive ? "bi-check-circle-fill" : "bi-lock-fill"; ?>"></i><?php echo $isActive ? "Active" : "Blocked"; ?></span>
                                </td>
                                <td>
                                    <div class="product-actions"><button type="button" class="view-button"
                                            title="View product"
                                            onclick="openProductModal(<?php echo $productId; ?>);"><i
                                                class="bi bi-eye-fill"></i></button><button
                                            id="pb<?php echo $productId; ?>"
                                            data-active="<?php echo $isActive ? "1" : "0"; ?>" type="button"
                                            onclick="toggleProductStatus(<?php echo $productId; ?>, this);"
                                            class="btn <?php echo $isActive ? "btn-danger" : "btn-success"; ?> block-action"><i
                                                class="bi <?php echo $isActive ? "bi-lock-fill" : "bi-unlock-fill"; ?>"></i>
                                            <?php echo $isActive ? "Block" : "Unblock"; ?></button></div>
                                </td>
                            </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
                <div id="searchEmpty" class="search-empty" hidden><i class="bi bi-search"></i>No matching products on
                    this page.</div>
                <?php } else { ?>
                <div class="products-empty"><i class="bi bi-box-seam"></i><strong class="d-block mb-1">No products
                        found</strong>There are no marketplace products to display yet.</div>
                <?php } ?>
                <footer class="list-footer">
                    <p id="listSummary">Showing
                        <?php echo number_format($firstShown); ?>–<?php echo number_format($lastShown); ?> of
                        <?php echo number_format($totalProducts); ?> products</p><?php if ($totalPages > 1) { ?><nav
                        aria-label="Product pages">
                        <ul class="pagination">
                            <li class="page-item <?php echo $currentPage <= 1 ? "disabled" : ""; ?>"><a
                                    class="page-link"
                                    href="<?php echo $currentPage <= 1 ? "#" : "?page=" . ($currentPage - 1); ?>"
                                    aria-label="Previous"><i class="bi bi-chevron-left"></i></a></li>
                            <?php for ($page = 1; $page <= $totalPages; $page++) {
                                                                                            if ($totalPages > 7 && $page > 2 && $page < $totalPages - 1 && abs($page - $currentPage) > 1) {
                                                                                                if ($page === 3 || $page === $totalPages - 2) { ?>
                            <li class="page-item disabled"><span class="page-link">…</span></li><?php }
                                                                                                            continue;
                                                                                                        } ?>
                            <li class="page-item <?php echo $page === $currentPage ? "active" : ""; ?>"><a
                                    class="page-link" href="?page=<?php echo $page; ?>"><?php echo $page; ?></a></li>
                            <?php } ?><li
                                class="page-item <?php echo $currentPage >= $totalPages ? "disabled" : ""; ?>"><a
                                    class="page-link"
                                    href="<?php echo $currentPage >= $totalPages ? "#" : "?page=" . ($currentPage + 1); ?>"
                                    aria-label="Next"><i class="bi bi-chevron-right"></i></a></li>
                        </ul>
                    </nav><?php } ?>
                </footer>
            </section>

            <section class="categories-panel">
                <div class="panel-top">
                    <div class="panel-title"><span class="panel-title-icon"><i class="bi bi-tags-fill"></i></span>
                        <div>
                            <h2>Categories</h2>
                            <p><?php echo number_format($categoryCount); ?> food categories in your marketplace</p>
                        </div>
                    </div><button id="openCategoryModal" type="button" class="btn btn-primary add-category"><i
                            class="bi bi-plus-lg"></i> Add Category</button>
                </div>
                <div class="category-content"><?php if ($categoryCount > 0) { ?><div class="category-grid">
                        <?php foreach ($categories as $category) { ?><div class="category"><i
                                class="bi bi-tag-fill"></i><span><?php echo mpH($category["cat_name"] ?? "Unnamed category"); ?></span>
                        </div><?php } ?></div><?php } else { ?><div class="category-empty">No categories are available
                        yet.</div><?php } ?></div>
            </section>
        </main>
    </div>

    <?php foreach ($products as $product) {
        $productId = (int)($product["id"] ?? 0);
        $title = trim((string)($product["title"] ?? ""));
        if ($title === "") {
            $title = "Untitled product";
        }
        $imagePath = $product["resolved_image"] ?? ""; ?>
    <div class="modal fade detail-modal" id="viewProductModal<?php echo $productId; ?>" tabindex="-1"
        aria-labelledby="viewProductModalTitle<?php echo $productId; ?>" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="viewProductModalTitle<?php echo $productId; ?>">
                        <?php echo mpH($title); ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"
                        aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="detail-image<?php echo $imagePath !== "" ? " has-image" : ""; ?>"><i
                            class="bi bi-image detail-icon"></i><?php if ($imagePath !== "") { ?><img
                            src="<?php echo mpH($imagePath); ?>" alt="<?php echo mpH($title); ?>"
                            onerror="this.remove();this.parentElement.classList.remove('has-image');"><?php } ?></div>
                    <div class="detail-row"><span class="detail-label">Price</span><span>Rs.
                            <?php echo number_format((float)($product["price"] ?? 0), 2); ?></span></div>
                    <div class="detail-row"><span
                            class="detail-label">Quantity</span><span><?php echo max(0, (int)($product["qty"] ?? 0)); ?>
                            products left</span></div>
                    <div class="detail-row"><span
                            class="detail-label">Seller</span><span><?php echo mpH($product["seller_name"] ?? "Unknown seller"); ?></span>
                    </div>
                    <div class="detail-row"><span class="detail-label">Description</span><span
                            class="detail-description"><?php echo mpH($product["safe_description"] ?? "No description is available for this product."); ?></span>
                    </div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-secondary"
                        data-bs-dismiss="modal">Close</button></div>
            </div>
        </div>
    </div>
    <?php } ?>

    <div class="modal fade category-modal" id="addCategoryModal" tabindex="-1" aria-labelledby="addCategoryTitle"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addCategoryTitle"><i class="bi bi-tag-fill"></i> Add New Category</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3"><label class="form-label" for="categoryName">Category name</label><input
                            type="text" class="form-control" id="categoryName" placeholder="e.g. Beverages"></div>
                    <div><label class="form-label" for="categoryEmail">Administrator email</label><input type="email"
                            class="form-control" id="categoryEmail" value="<?php echo mpH($adminEmail); ?>"
                            placeholder="admin@example.com"></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light"
                        data-bs-dismiss="modal">Cancel</button><button type="button" id="requestCategoryCode"
                        class="btn btn-primary"><i class="bi bi-shield-check"></i> Send Code</button></div>
            </div>
        </div>
    </div>
    <div class="modal fade category-modal" id="categoryVerificationModal" tabindex="-1"
        aria-labelledby="categoryVerificationTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="categoryVerificationTitle"><i class="bi bi-patch-check-fill"></i> Verify
                        Category</h5><button type="button" class="btn-close" data-bs-dismiss="modal"
                        aria-label="Close"></button>
                </div>
                <div class="modal-body"><label class="form-label" for="categoryCode">Verification code</label><input
                        type="text" autocomplete="one-time-code" maxlength="64" class="form-control" id="categoryCode"
                        placeholder="Enter verification code"></div>
                <div class="modal-footer"><button type="button" class="btn btn-light"
                        data-bs-dismiss="modal">Cancel</button><button type="button" id="saveCategoryButton"
                        class="btn btn-primary"><i class="bi bi-check2-circle"></i> Verify &amp; Save</button></div>
            </div>
        </div>
    </div>

    <div id="adminToast" class="admin-toast" role="status" aria-live="polite"><i id="adminToastIcon"
            class="bi bi-check-circle-fill"></i>
        <div><strong id="adminToastTitle">Updated</strong><span id="adminToastMessage"></span></div>
    </div>

    <script src="bootstrap.bundle.js"></script>
    <script>
    (function() {
        var sidebar = document.getElementById("sidebar");
        var backdrop = document.getElementById("backdrop");
        var app = document.getElementById("manageProductsApp");
        var actionToken = app ? (app.getAttribute("data-action-token") || "") : "";
        var toastTimer;
        var categoryModal = new bootstrap.Modal(document.getElementById("addCategoryModal"));
        var verificationModal = new bootstrap.Modal(document.getElementById("categoryVerificationModal"));
        var pendingCategory = {
            name: "",
            email: ""
        };

        function closeSidebar() {
            sidebar.classList.remove("open");
            backdrop.classList.remove("show");
        }
        document.getElementById("openSidebar").addEventListener("click", function() {
            sidebar.classList.add("open");
            backdrop.classList.add("show");
        });
        document.getElementById("closeSidebar").addEventListener("click", closeSidebar);
        backdrop.addEventListener("click", closeSidebar);

        function showToast(type, title, message) {
            var toast = document.getElementById("adminToast");
            var icon = document.getElementById("adminToastIcon");
            document.getElementById("adminToastTitle").textContent = title;
            document.getElementById("adminToastMessage").textContent = message;
            toast.classList.toggle("error", type === "error");
            icon.className = type === "error" ? "bi bi-exclamation-triangle-fill" : "bi bi-check-circle-fill";
            toast.classList.add("show");
            clearTimeout(toastTimer);
            toastTimer = setTimeout(function() {
                toast.classList.remove("show");
            }, 4300);
        }

        function readCount(element) {
            return Number((element.textContent || "0").replace(/[^0-9]/g, "")) || 0;
        }

        function updateCount(selector, amount) {
            document.querySelectorAll(selector).forEach(function(element) {
                element.textContent = Math.max(0, readCount(element) + amount).toLocaleString();
            });
        }
        async function postText(url, values) {
            var response = await fetch(url, {
                method: "POST",
                headers: {
                    "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8"
                },
                body: new URLSearchParams(values).toString()
            });
            var text = await response.text();
            if (!response.ok) {
                throw new Error(text || "Server request failed.");
            }
            return text.trim();
        }

        window.openProductModal = function(productId) {
            var modal = document.getElementById("viewProductModal" + productId);
            if (modal) {
                bootstrap.Modal.getOrCreateInstance(modal).show();
            }
        };

        window.toggleProductStatus = async function(productId, button) {
            var normalHtml = button.innerHTML;
            var wasActive = button.getAttribute("data-active") === "1";
            if (wasActive && !window.confirm("Block this product? It will be hidden from customers.")) {
                return;
            }
            button.disabled = true;
            button.innerHTML =
                '<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span> Saving';
            try {
                var response = await fetch("blockProductProcess.php", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8"
                    },
                    body: new URLSearchParams({
                        id: productId,
                        token: actionToken
                    }).toString()
                });
                var raw = await response.text();
                var data;
                try {
                    data = JSON.parse(raw);
                } catch (error) {
                    throw new Error(raw || "Invalid server response.");
                }
                if (!response.ok || data.status !== "success") {
                    throw new Error(data.message || "Could not update this product.");
                }
                var isActive = !!data.is_active;
                var row = button.closest("tr");
                var status = row ? row.querySelector(".status-pill") : null;
                if (status) {
                    status.className = "status-pill " + (isActive ? "active" : "blocked");
                    status.innerHTML = '<i class="bi ' + (isActive ? "bi-check-circle-fill" :
                        "bi-lock-fill") + '"></i>' + (isActive ? "Active" : "Blocked");
                }
                button.setAttribute("data-active", isActive ? "1" : "0");
                button.classList.remove("btn-danger", "btn-success");
                button.classList.add(isActive ? "btn-danger" : "btn-success");
                button.innerHTML = '<i class="bi ' + (isActive ? "bi-lock-fill" : "bi-unlock-fill") +
                    '"></i> ' + (isActive ? "Block" : "Unblock");
                if (wasActive !== isActive) {
                    updateCount("[data-active-count]", isActive ? 1 : -1);
                    updateCount("[data-blocked-count]", isActive ? -1 : 1);
                }
                showToast("success", "Product updated", data.message ||
                    "Product access was updated successfully.");
            } catch (error) {
                button.innerHTML = normalHtml;
                showToast("error", "Update failed", error.message || "Please try again.");
            } finally {
                button.disabled = false;
            }
        };

        document.getElementById("openCategoryModal").addEventListener("click", function() {
            document.getElementById("categoryName").value = "";
            document.getElementById("categoryCode").value = "";
            categoryModal.show();
        });
        document.getElementById("requestCategoryCode").addEventListener("click", async function() {
            var button = this;
            var name = document.getElementById("categoryName").value.trim();
            var email = document.getElementById("categoryEmail").value.trim();
            if (!name || !/^\S+@\S+\.\S+$/.test(email)) {
                showToast("error", "Check category details",
                    "Enter a category name and a valid administrator email.");
                return;
            }
            var normal = button.innerHTML;
            button.disabled = true;
            button.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Sending';
            try {
                var reply = await postText("addNewCategoryProcess.php", {
                    email: email,
                    name: name
                });
                if (reply.toLowerCase() !== "success") {
                    throw new Error(reply || "Could not send the category verification code.");
                }
                pendingCategory = {
                    name: name,
                    email: email
                };
                categoryModal.hide();
                verificationModal.show();
                showToast("success", "Code sent",
                    "Check your administrator email for the category verification code.");
            } catch (error) {
                showToast("error", "Could not send code", error.message || "Please try again.");
            } finally {
                button.disabled = false;
                button.innerHTML = normal;
            }
        });
        document.getElementById("saveCategoryButton").addEventListener("click", async function() {
            var button = this;
            var code = document.getElementById("categoryCode").value.trim();
            if (!pendingCategory.name || !code) {
                showToast("error", "Enter the code", "Enter the verification code sent to your email.");
                return;
            }
            var normal = button.innerHTML;
            button.disabled = true;
            button.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Saving';
            try {
                var reply = await postText("saveCategoryProcess.php", {
                    t: code,
                    e: pendingCategory.email,
                    n: pendingCategory.name
                });
                if (reply.toLowerCase() !== "success") {
                    throw new Error(reply || "Could not save this category.");
                }
                verificationModal.hide();
                showToast("success", "Category added", "The new category was saved successfully.");
                setTimeout(function() {
                    window.location.reload();
                }, 550);
            } catch (error) {
                showToast("error", "Could not save category", error.message || "Please try again.");
            } finally {
                button.disabled = false;
                button.innerHTML = normal;
            }
        });

        var search = document.getElementById("productSearch");
        var rows = Array.prototype.slice.call(document.querySelectorAll("[data-product-row]"));
        var searchEmpty = document.getElementById("searchEmpty");
        var directorySubtext = document.getElementById("directorySubtext");
        var listSummary = document.getElementById("listSummary");
        var originalText = directorySubtext ? directorySubtext.textContent : "";
        var originalSummary = listSummary ? listSummary.textContent : "";
        if (search) {
            search.addEventListener("input", function() {
                var term = this.value.trim().toLowerCase();
                var visible = 0;
                rows.forEach(function(row) {
                    var matches = !term || (row.getAttribute("data-search") || "").indexOf(term) !==
                        -1;
                    row.hidden = !matches;
                    if (matches) {
                        visible++;
                    }
                });
                if (searchEmpty) {
                    searchEmpty.hidden = visible !== 0;
                }
                if (term) {
                    var text = visible + (visible === 1 ? " matching product on this page" :
                        " matching products on this page");
                    if (directorySubtext) {
                        directorySubtext.textContent = text;
                    }
                    if (listSummary) {
                        listSummary.textContent = text;
                    }
                } else {
                    if (directorySubtext) {
                        directorySubtext.textContent = originalText;
                    }
                    if (listSummary) {
                        listSummary.textContent = originalSummary;
                    }
                }
            });
        }
    }());
    </script>
</body>

</html>