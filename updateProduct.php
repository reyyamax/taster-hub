<?php
/*
 * updateProduct.php
 * Full replacement for the seller product-update page.
 * Uses the existing updateProductProcess.php fields: t, q, dwc, doc, images[].
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "connection.php";

if (!isset($_SESSION["u"])) {
    header("Location: home.php");
    exit();
}

if (!isset($_SESSION["p"])) {
    header("Location: myProducts.php");
    exit();
}

function editFoodH($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

/* Native SVG icons keep this page visible even if an icon-font CDN cannot load. */
function editFoodIcon($name, $class = "")
{
    $allowed = array(
        "edit",
        "box",
        "check",
        "cancel",
        "list",
        "grid",
        "tag",
        "truck",
        "images",
        "info",
        "image",
        "upload",
        "folder",
        "shield",
        "warning",
        "x"
    );
    $name = in_array($name, $allowed, true) ? $name : "info";
    $class = trim("edit-svg " . $class);

    return '<svg class="' . editFoodH($class) . '" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><use href="#edit-icon-' . $name . '"></use></svg>';
}


/*
 * Supports every image format currently in food_image.img_path:
 *   resources//all_images//old-file.jpg
 *   filename-only records saved by updateProductProcess.php
 *   uploads/img_xxx_Food_Name.jpeg records saved by the existing Add Product flow
 */
function editFoodImageUrl($storedPath)
{
    $storedPath = trim(str_replace("\\", "/", (string)$storedPath));
    $storedPath = preg_replace('#/+#', '/', $storedPath);

    if ($storedPath === "" || $storedPath === "add_p.png") {
        return "";
    }

    if (preg_match('#^(https?://|data:)#i', $storedPath)) {
        return $storedPath;
    }

    $filename = basename($storedPath);
    if ($filename === "" || $filename === "." || $filename === "..") {
        return "";
    }

    $encodedFilename = rawurlencode($filename);
    $storedLocalPath = "";
    $candidates = array();

    if (
        (strpos($storedPath, "resources/") === 0 ||
            strpos($storedPath, "resource/") === 0 ||
            strpos($storedPath, "uploads/") === 0) &&
        strpos($storedPath, "../") === false
    ) {
        $storedLocalPath = $storedPath;
        $candidates[] = $storedPath;
    }

    $candidates[] = "uploads/" . $encodedFilename;
    $candidates[] = "resources/food_images/" . $encodedFilename;
    $candidates[] = "resources/all_images/" . $encodedFilename;
    $candidates[] = "resources/uploads/" . $encodedFilename;
    $candidates[] = "resource/food_images/" . $encodedFilename;
    $candidates[] = "resource/all_images/" . $encodedFilename;

    foreach (array_unique($candidates) as $candidate) {
        $serverPath = __DIR__ . DIRECTORY_SEPARATOR . str_replace(
            "/",
            DIRECTORY_SEPARATOR,
            rawurldecode($candidate)
        );
        if (is_file($serverPath)) {
            return $candidate;
        }
    }

    /* Let the browser try an exact legacy path; the image onerror handler hides it if needed. */
    return $storedLocalPath !== "" ? $storedLocalPath : "resources/food_images/" . $encodedFilename;
}

$foodId = filter_var($_SESSION["p"], FILTER_VALIDATE_INT);
if ($foodId === false || $foodId < 1) {
    unset($_SESSION["p"]);
    header("Location: myProducts.php");
    exit();
}

$foodRs = Database::search("SELECT * FROM `food` WHERE `id`='" . (int)$foodId . "' LIMIT 1");
if (!$foodRs || $foodRs->num_rows !== 1) {
    unset($_SESSION["p"]);
    header("Location: myProducts.php");
    exit();
}
$food = $foodRs->fetch_assoc();

/* Do not let a seller edit another seller's product just because a stale session ID exists. */
$sessionEmail = (string)($_SESSION["u"]["email"] ?? "");
if ($sessionEmail !== "" && isset($food["user_email"]) && strcasecmp($sessionEmail, (string)$food["user_email"]) !== 0) {
    unset($_SESSION["p"]);
    header("Location: myProducts.php");
    exit();
}

$categoryName = "Uncategorised";
$categoryId = (int)($food["category_cat_id"] ?? 0);
if ($categoryId > 0) {
    $categoryRs = Database::search("SELECT `cat_name` FROM `category` WHERE `cat_id`='" . $categoryId . "' LIMIT 1");
    if ($categoryRs && $categoryRs->num_rows > 0) {
        $categoryName = $categoryRs->fetch_assoc()["cat_name"];
    }
}

$currentImages = array();
$imageRs = Database::search("SELECT `img_path` FROM `food_image` WHERE `food_id`='" . (int)$foodId . "'");
if ($imageRs) {
    while ($image = $imageRs->fetch_assoc()) {
        $imageUrl = editFoodImageUrl($image["img_path"] ?? "");
        if ($imageUrl !== "") {
            $currentImages[] = $imageUrl;
        }
    }
}

$stock = max(0, (int)($food["qty"] ?? 0));
$price = (float)($food["price"] ?? 0);

include "header.php";
?>

<style>
:root {
    --edit-ink: #162238;
    --edit-muted: #667085;
    --edit-line: #e5eaf0;
    --edit-blue: #1769e0;
    --edit-purple: #673ab7;
    --edit-green: #078b5a;
    --edit-bg: #f5f7fb;
}

body {
    background: var(--edit-bg);
}

.edit-icon-sprite {
    position: absolute;
    width: 0;
    height: 0;
    overflow: hidden;
}

.edit-svg {
    display: inline-block;
    width: 1em;
    height: 1em;
    flex: 0 0 auto;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.9;
    stroke-linecap: round;
    stroke-linejoin: round;
    vertical-align: -.14em;
}

.hero-eyebrow .edit-svg {
    width: 14px;
    height: 14px;
}

.hero-icon .edit-svg {
    width: 41px;
    height: 41px;
}

.product-state .edit-svg {
    width: 14px;
    height: 14px;
}

.section-icon .edit-svg,
.input-group-text .edit-svg {
    width: 17px;
    height: 17px;
}

.replace-zone .browse .edit-svg,
.update-btn .edit-svg {
    width: 14px;
    height: 14px;
}

.edit-page {
    max-width: 1180px;
    margin: 0 auto;
    padding: 34px 18px 66px;
}

.edit-hero {
    position: relative;
    overflow: hidden;
    min-height: 180px;
    padding: clamp(25px, 4vw, 40px);
    border-radius: 22px;
    color: #fff;
    background: linear-gradient(120deg, #172e5e 0%, #1e75de 52%, #713cc9 100%);
    box-shadow: 0 16px 38px rgba(31, 82, 168, .22);
}

.edit-hero:before,
.edit-hero:after {
    position: absolute;
    border-radius: 50%;
    content: "";
    pointer-events: none;
}

.edit-hero:before {
    width: 330px;
    height: 330px;
    top: -230px;
    right: -90px;
    border: 38px solid rgba(255, 255, 255, .10);
}

.edit-hero:after {
    width: 165px;
    height: 165px;
    right: 175px;
    bottom: -115px;
    background: rgba(255, 255, 255, .07);
}

.edit-hero-content {
    position: relative;
    z-index: 1;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 24px;
}

.hero-eyebrow {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    margin-bottom: 10px;
    padding: 6px 10px;
    border: 1px solid rgba(255, 255, 255, .24);
    border-radius: 999px;
    background: rgba(255, 255, 255, .13);
    font-size: 12px;
    font-weight: 800;
}

.edit-hero h1 {
    margin: 0;
    font-size: clamp(28px, 4vw, 41px);
    font-weight: 800;
    letter-spacing: -1.1px;
}

.edit-hero p {
    max-width: 630px;
    margin: 9px 0 0;
    color: rgba(255, 255, 255, .85);
    font-size: 15px;
    line-height: 1.65;
}

.hero-icon {
    display: grid;
    width: 92px;
    height: 92px;
    flex: 0 0 92px;
    place-items: center;
    border: 1px solid rgba(255, 255, 255, .24);
    border-radius: 24px;
    background: rgba(255, 255, 255, .13);
    font-size: 41px;
}

.edit-shell {
    margin-top: 25px;
    padding: clamp(18px, 3vw, 34px);
    border: 1px solid var(--edit-line);
    border-radius: 21px;
    background: #fff;
    box-shadow: 0 12px 28px rgba(16, 24, 40, .07);
}

.edit-shell-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 20px;
    margin-bottom: 29px;
    padding-bottom: 21px;
    border-bottom: 1px solid var(--edit-line);
}

.edit-shell-header h2 {
    margin: 0;
    color: var(--edit-ink);
    font-size: 23px;
    font-weight: 800;
}

.edit-shell-header p {
    margin: 5px 0 0;
    color: var(--edit-muted);
    font-size: 13px;
}

.product-state {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 8px 10px;
    border-radius: 999px;
    color: #067647;
    background: #dcfae6;
    font-size: 12px;
    font-weight: 800;
    white-space: nowrap;
}

.product-state.out {
    color: #b42318;
    background: #fee4e2;
}

.edit-section {
    margin-top: 30px;
}

.edit-section:first-of-type {
    margin-top: 0;
}

.section-title {
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 0 0 17px;
    color: var(--edit-ink);
    font-size: 17px;
    font-weight: 800;
}

.section-title .section-icon {
    display: grid;
    width: 31px;
    height: 31px;
    place-items: center;
    border-radius: 9px;
    color: var(--edit-blue);
    background: #e9f2ff;
}

.form-label {
    margin-bottom: 7px;
    color: #344054;
    font-size: 13px;
    font-weight: 800;
}

.form-text {
    color: #7a8494;
    font-size: 12px;
}

.form-control,
.form-select {
    min-height: 47px;
    border: 1px solid #d9e0e8;
    border-radius: 10px;
    color: #172033;
    box-shadow: none;
}

.form-control:focus,
.form-select:focus {
    border-color: #3b82f6;
    box-shadow: 0 0 0 .22rem rgba(59, 130, 246, .13);
}

.form-control:disabled,
.form-select:disabled {
    opacity: 1;
    color: #475467;
    background: #f7f9fc;
}

.input-group-text {
    min-width: 47px;
    justify-content: center;
    border-color: #d9e0e8;
    border-radius: 10px 0 0 10px;
    color: var(--edit-blue);
    background: #f8fafc;
}

.input-group .form-control {
    border-radius: 0 10px 10px 0;
}

.listing-summary {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 13px;
}

.summary-tile {
    padding: 15px;
    border: 1px solid #e1e8f0;
    border-radius: 12px;
    background: #fbfcfe;
}

.summary-tile span {
    display: block;
    color: #667085;
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: .04em;
}

.summary-tile strong {
    display: block;
    overflow: hidden;
    margin-top: 5px;
    color: var(--edit-ink);
    font-size: 16px;
    font-weight: 800;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.photo-note {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    margin-bottom: 17px;
    padding: 12px 14px;
    border: 1px solid #cce1ff;
    border-radius: 11px;
    color: #285a94;
    background: #f1f7ff;
    font-size: 12px;
    line-height: 1.5;
}

.photo-note .edit-svg {
    margin-top: 1px;
    font-size: 17px;
}

.current-photo-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(128px, 1fr));
    gap: 12px;
}

.current-photo {
    position: relative;
    height: 132px;
    overflow: hidden;
    border: 1px solid #dce4ee;
    border-radius: 12px;
    background: #f2f4f7;
}

.current-photo img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.current-photo .main-tag {
    position: absolute;
    top: 7px;
    left: 7px;
    padding: 4px 7px;
    border-radius: 999px;
    color: #fff;
    background: rgba(16, 24, 40, .74);
    font-size: 10px;
    font-weight: 800;
}

.no-current-photos {
    display: flex;
    min-height: 125px;
    align-items: center;
    justify-content: center;
    gap: 10px;
    border: 1px dashed #c8d2df;
    border-radius: 12px;
    color: #667085;
    background: #fbfcfe;
    font-size: 13px;
}

.no-current-photos .edit-svg {
    color: #98a2b3;
    font-size: 27px;
}

.replace-zone {
    position: relative;
    display: flex;
    min-height: 178px;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    margin-top: 18px;
    padding: 22px;
    border: 2px dashed #b9cced;
    border-radius: 15px;
    color: #526477;
    background: linear-gradient(145deg, #f9fbff, #edf5ff);
    text-align: center;
    cursor: pointer;
    transition: .2s ease;
}

.replace-zone:hover,
.replace-zone.is-dragging {
    border-color: var(--edit-blue);
    background: #eaf3ff;
    transform: translateY(-1px);
}

.replace-icon {
    display: grid;
    width: 51px;
    height: 51px;
    place-items: center;
    margin-bottom: 8px;
    border-radius: 14px;
    color: var(--edit-blue);
    background: #dbeafe;
    font-size: 26px;
}

.replace-zone h4 {
    margin: 0;
    color: var(--edit-ink);
    font-size: 16px;
    font-weight: 800;
}

.replace-zone p {
    max-width: 500px;
    margin: 6px 0 0;
    font-size: 12px;
    line-height: 1.55;
}

.replace-zone .browse {
    margin-top: 11px;
    padding: 7px 12px;
    border-radius: 8px;
    color: #fff;
    background: var(--edit-blue);
    font-size: 12px;
    font-weight: 800;
}

.new-preview-wrap {
    display: none;
    margin-top: 15px;
}

.new-preview-wrap.show {
    display: block;
}

.new-preview-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 10px;
    color: #344054;
    font-size: 13px;
    font-weight: 800;
}

.new-preview-head span {
    color: #667085;
    font-size: 12px;
    font-weight: 600;
}

.new-preview-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(104px, 1fr));
    gap: 11px;
}

.new-preview {
    position: relative;
    height: 103px;
    overflow: hidden;
    border: 1px solid #dce4ee;
    border-radius: 10px;
    background: #f2f4f7;
}

.new-preview img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.new-preview button {
    position: absolute;
    top: 6px;
    right: 6px;
    display: grid;
    width: 25px;
    height: 25px;
    place-items: center;
    padding: 0;
    border: 0;
    border-radius: 50%;
    color: #fff;
    background: rgba(16, 24, 40, .78);
    font-size: 13px;
}

.new-preview button:hover {
    background: #dc2626;
}

.edit-actions {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 18px;
    margin-top: 30px;
    padding-top: 23px;
    border-top: 1px solid var(--edit-line);
}

.edit-help {
    color: #667085;
    font-size: 12px;
    line-height: 1.5;
}

.edit-help .edit-svg {
    color: #15985d;
}

.action-buttons {
    display: flex;
    gap: 10px;
}

.cancel-btn,
.update-btn {
    min-height: 47px;
    border-radius: 10px;
    font-weight: 800;
}

.cancel-btn {
    border-color: #cbd5e1;
    color: #475467;
}

.cancel-btn:hover {
    color: #172033;
    background: #f2f4f7;
}

.update-btn {
    min-width: 180px;
    border: 0;
    color: #fff;
    background: linear-gradient(135deg, #148653, #079669);
    box-shadow: 0 8px 15px rgba(7, 150, 105, .22);
}

.update-btn:hover {
    color: #fff;
    background: linear-gradient(135deg, #087a45, #057d57);
    transform: translateY(-2px);
}

.update-btn:disabled {
    cursor: wait;
    opacity: .7;
    transform: none;
}

.page-toast {
    position: fixed;
    right: 19px;
    bottom: 21px;
    z-index: 1085;
    display: flex;
    align-items: flex-start;
    gap: 10px;
    width: min(385px, calc(100vw - 38px));
    padding: 14px 15px;
    border: 1px solid #b7ebd1;
    border-radius: 12px;
    color: #075f39;
    background: #ecfdf3;
    box-shadow: 0 14px 32px rgba(16, 24, 40, .16);
    opacity: 0;
    pointer-events: none;
    transform: translateY(16px);
    transition: .25s ease;
}

.page-toast.show {
    opacity: 1;
    transform: translateY(0);
}

.page-toast.error {
    border-color: #fecaca;
    color: #b42318;
    background: #fff5f5;
}

.page-toast .edit-svg {
    font-size: 19px;
}

.page-toast strong {
    display: block;
    font-size: 13px;
}

.page-toast span {
    display: block;
    margin-top: 2px;
    font-size: 12px;
    line-height: 1.4;
}

@media(max-width:767px) {
    .edit-page {
        padding: 20px 12px 42px;
    }

    .edit-hero-content {
        align-items: flex-start;
    }

    .hero-icon {
        display: none;
    }

    .edit-shell {
        padding: 18px;
    }

    .edit-shell-header {
        align-items: flex-start;
        flex-direction: column;
        gap: 10px;
    }

    .edit-actions {
        align-items: stretch;
        flex-direction: column;
    }

    .action-buttons {
        display: grid;
        grid-template-columns: 1fr 1fr;
    }

    .update-btn {
        min-width: 0;
    }

    .listing-summary {
        grid-template-columns: 1fr;
    }
}

@media(max-width:410px) {
    .action-buttons {
        grid-template-columns: 1fr;
    }
}
</style>



<!-- Self-contained native SVG icon sprite: no Bootstrap icon font is required here. -->
<svg class="edit-icon-sprite" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
    <defs>
        <symbol id="edit-icon-edit" viewBox="0 0 24 24">
            <path d="m4 20 4.5-1 10-10a2.1 2.1 0 0 0-3-3l-10 10z" />
            <path d="m13.5 8.5 3 3" />
        </symbol>
        <symbol id="edit-icon-box" viewBox="0 0 24 24">
            <path d="m3 7 9-4 9 4-9 4zM3 7v10l9 4 9-4V7M12 11v10" />
            <path d="m8 5 9 4" />
        </symbol>
        <symbol id="edit-icon-check" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="9" />
            <path d="m8 12 2.5 2.5L16 9" />
        </symbol>
        <symbol id="edit-icon-cancel" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="9" />
            <path d="m9 9 6 6m0-6-6 6" />
        </symbol>
        <symbol id="edit-icon-list" viewBox="0 0 24 24">
            <rect x="4" y="4" width="16" height="16" rx="2" />
            <path d="M9 8h7M9 12h7M9 16h5M7 8h.01M7 12h.01M7 16h.01" />
        </symbol>
        <symbol id="edit-icon-grid" viewBox="0 0 24 24">
            <rect x="4" y="4" width="6" height="6" rx="1" />
            <rect x="14" y="4" width="6" height="6" rx="1" />
            <rect x="4" y="14" width="6" height="6" rx="1" />
            <rect x="14" y="14" width="6" height="6" rx="1" />
        </symbol>
        <symbol id="edit-icon-tag" viewBox="0 0 24 24">
            <path d="M3 12V5h7l10 10-7 7z" />
            <circle cx="7.5" cy="8.5" r="1" />
        </symbol>
        <symbol id="edit-icon-truck" viewBox="0 0 24 24">
            <path d="M3 6h11v10H3zM14 10h4l3 3v3h-7z" />
            <circle cx="7" cy="18" r="2" />
            <circle cx="18" cy="18" r="2" />
        </symbol>
        <symbol id="edit-icon-images" viewBox="0 0 24 24">
            <rect x="3" y="5" width="14" height="14" rx="2" />
            <path d="m5 16 4-4 3 3 2-2 3 3M7.5 9h.01" />
            <path d="M7 19v1a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-2" />
        </symbol>
        <symbol id="edit-icon-info" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="9" />
            <path d="M12 11v5M12 8h.01" />
        </symbol>
        <symbol id="edit-icon-image" viewBox="0 0 24 24">
            <rect x="3" y="4" width="18" height="16" rx="2" />
            <path d="m4 17 5-5 4 4 3-3 4 4M8 9h.01" />
        </symbol>
        <symbol id="edit-icon-upload" viewBox="0 0 24 24">
            <path d="M12 16V4M8 8l4-4 4 4M5 14v5h14v-5" />
        </symbol>
        <symbol id="edit-icon-folder" viewBox="0 0 24 24">
            <path d="M3 7h7l2 2h9v10H3z" />
        </symbol>
        <symbol id="edit-icon-shield" viewBox="0 0 24 24">
            <path d="M12 3 20 6v5c0 5-3.4 8.2-8 10-4.6-1.8-8-5-8-10V6z" />
            <path d="m8.5 12 2.2 2.2 4.8-4.8" />
        </symbol>
        <symbol id="edit-icon-warning" viewBox="0 0 24 24">
            <path d="M12 3 2.8 20h18.4z" />
            <path d="M12 9v4M12 17h.01" />
        </symbol>
        <symbol id="edit-icon-x" viewBox="0 0 24 24">
            <path d="m7 7 10 10M17 7 7 17" />
        </symbol>
    </defs>
</svg>

<main class="edit-page">
    <section class="edit-hero">
        <div class="edit-hero-content">
            <div>
                <span class="hero-eyebrow"><?php echo editFoodIcon("edit"); ?> Seller workspace</span>
                <h1>Update your food listing</h1>
                <p>Keep your title, stock, delivery charges, and photos accurate so customers always know what they can
                    order.</p>
            </div>
            <div class="hero-icon" aria-hidden="true"><?php echo editFoodIcon("box"); ?></div>
        </div>
    </section>

    <form id="updateFoodForm" class="edit-shell" novalidate>
        <div class="edit-shell-header">
            <div>
                <h2>Editing: <?php echo editFoodH($food["title"]); ?></h2>
                <p>Changes will be visible on your food listing after you save them.</p>
            </div>
            <span id="stockState"
                class="product-state <?php echo $stock > 0 ? "" : "out"; ?>"><?php echo editFoodIcon($stock > 0 ? "check" : "cancel"); ?>
                <span class="stock-state-text"><?php echo $stock > 0 ? "In stock" : "Out of stock"; ?></span></span>
        </div>

        <section class="edit-section" aria-labelledby="listingInformationHeading">
            <h3 id="listingInformationHeading" class="section-title"><span
                    class="section-icon"><?php echo editFoodIcon("list"); ?></span> Listing information</h3>
            <div class="row g-3 align-items-stretch">
                <div class="col-md-6">
                    <label for="categoryDisplay" class="form-label">Food category</label>
                    <div class="input-group"><span
                            class="input-group-text"><?php echo editFoodIcon("grid"); ?></span><input
                            id="categoryDisplay" type="text" class="form-control"
                            value="<?php echo editFoodH($categoryName); ?>" disabled></div>
                    <div class="form-text">Category cannot be changed from this page.</div>
                </div>
                <div class="col-md-6">
                    <div class="listing-summary">
                        <div class="summary-tile"><span>Current price</span><strong>Rs.
                                <?php echo number_format($price, 2); ?></strong></div>
                        <div class="summary-tile"><span>Product ID</span><strong>#<?php echo (int)$foodId; ?></strong>
                        </div>
                    </div>
                    <div class="form-text mt-2">Price is shown for reference and stays unchanged by this update form.
                    </div>
                </div>
                <div class="col-md-6">
                    <label for="t" class="form-label">Food title</label>
                    <div class="input-group"><span
                            class="input-group-text"><?php echo editFoodIcon("tag"); ?></span><input type="text" id="t"
                            class="form-control" maxlength="255" value="<?php echo editFoodH($food["title"]); ?>"
                            required></div>
                </div>
                <div class="col-md-6">
                    <label for="q" class="form-label">Available quantity</label>
                    <div class="input-group"><span
                            class="input-group-text"><?php echo editFoodIcon("box"); ?></span><input type="number"
                            id="q" class="form-control" min="0" step="1" value="<?php echo $stock; ?>" required></div>
                    <div class="form-text">Use 0 when this food is temporarily out of stock.</div>
                </div>
            </div>
        </section>

        <section class="edit-section" aria-labelledby="deliveryHeading">
            <h3 id="deliveryHeading" class="section-title"><span
                    class="section-icon"><?php echo editFoodIcon("truck"); ?></span> Delivery charges</h3>
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="dwc" class="form-label">Delivery within Colombo (Rs.)</label>
                    <div class="input-group"><span class="input-group-text">Rs.</span><input type="number" id="dwc"
                            class="form-control" min="0" step="0.01"
                            value="<?php echo editFoodH(number_format((float)($food["delivery_fee_colombo"] ?? 0), 2, ".", "")); ?>"
                            required></div>
                </div>
                <div class="col-md-6">
                    <label for="doc" class="form-label">Delivery outside Colombo (Rs.)</label>
                    <div class="input-group"><span class="input-group-text">Rs.</span><input type="number" id="doc"
                            class="form-control" min="0" step="0.01"
                            value="<?php echo editFoodH(number_format((float)($food["delivery_fee_other"] ?? 0), 2, ".", "")); ?>"
                            required></div>
                </div>
            </div>
        </section>

        <section class="edit-section" aria-labelledby="photoHeading">
            <h3 id="photoHeading" class="section-title"><span
                    class="section-icon"><?php echo editFoodIcon("images"); ?></span> Product photos</h3>
            <div class="photo-note"><?php echo editFoodIcon("info"); ?><span>Your current photos remain unchanged unless
                    you select new images below. If you upload new photos, they replace the current photo set after a
                    successful update.</span></div>

            <?php if (!empty($currentImages)) { ?>
            <div class="current-photo-grid">
                <?php foreach ($currentImages as $index => $imageUrl) { ?>
                <div class="current-photo"><img src="<?php echo editFoodH($imageUrl); ?>"
                        alt="Current image <?php echo $index + 1; ?> for <?php echo editFoodH($food["title"]); ?>"
                        onerror="this.parentElement.style.display='none';"><span
                        class="main-tag"><?php echo $index === 0 ? "Main photo" : "Photo " . ($index + 1); ?></span>
                </div>
                <?php } ?>
            </div>
            <?php } else { ?>
            <div class="no-current-photos"><?php echo editFoodIcon("image"); ?><span>No product photo has been saved
                    yet.</span></div>
            <?php } ?>

            <input type="file" id="imageuploader" accept="image/jpeg,image/png,image/webp,image/gif" multiple
                class="d-none">
            <div id="replaceZone" class="replace-zone" role="button" tabindex="0"
                aria-label="Choose replacement product photos">
                <div class="replace-icon"><?php echo editFoodIcon("upload"); ?></div>
                <h4>Replace photos only if needed</h4>
                <p>Drag new photos here or click to browse. You can select up to 5 JPG, JPEG, PNG, WEBP, or GIF photos,
                    each up to 5 MB.</p>
                <span class="browse"><?php echo editFoodIcon("folder"); ?> Choose replacement photos</span>
            </div>
            <div id="newPreviewWrap" class="new-preview-wrap">
                <div class="new-preview-head">New photos to save <span id="newImageCount">0 / 5</span></div>
                <div id="newPreviewGrid" class="new-preview-grid"></div>
            </div>
        </section>

        <div class="edit-actions">
            <div class="edit-help"><?php echo editFoodIcon("shield"); ?> Your listing is only updated after the server
                safely saves all selected changes.</div>
            <div class="action-buttons"><a href="myProducts.php" class="btn cancel-btn">Cancel</a><button
                    id="updateFoodBtn" class="btn update-btn" type="submit"><?php echo editFoodIcon("check"); ?> Update
                    Food</button></div>
        </div>
    </form>
</main>

<div id="pageToast" class="page-toast" role="status" aria-live="polite"><svg id="toastIcon" class="edit-svg toast-icon"
        viewBox="0 0 24 24" aria-hidden="true">
        <use href="#edit-icon-check"></use>
    </svg>
    <div><strong id="toastTitle">Success</strong><span id="toastMessage"></span></div>
</div>

<script>
(function() {
    "use strict";
    var MAX_FILES = 5;
    var MAX_SIZE = 5 * 1024 * 1024;
    var types = ["image/jpeg", "image/png", "image/webp", "image/gif"];
    var selectedFiles = [];
    var uploader = document.getElementById("imageuploader");
    var replaceZone = document.getElementById("replaceZone");
    var previewWrap = document.getElementById("newPreviewWrap");
    var previewGrid = document.getElementById("newPreviewGrid");
    var countLabel = document.getElementById("newImageCount");
    var form = document.getElementById("updateFoodForm");
    var updateButton = document.getElementById("updateFoodBtn");
    var toastTimer;

    function nativeEditIcon(name, className) {
        return '<svg class="edit-svg ' + (className || "") +
            '" viewBox="0 0 24 24" aria-hidden="true"><use href="#edit-icon-' + name + '"></use></svg>';
    }

    function setToastIcon(name) {
        var icon = document.getElementById("toastIcon");
        if (icon) {
            icon.innerHTML = '<use href="#edit-icon-' + name + '"></use>';
        }
    }

    function toast(type, title, message) {
        var box = document.getElementById("pageToast");
        document.getElementById("toastTitle").textContent = title;
        document.getElementById("toastMessage").textContent = message;
        box.classList.toggle("error", type === "error");
        setToastIcon(type === "error" ? "warning" : "check");
        box.classList.add("show");
        window.clearTimeout(toastTimer);
        toastTimer = window.setTimeout(function() {
            box.classList.remove("show");
        }, 4800);
    }

    function syncFiles() {
        var transfer = new DataTransfer();
        selectedFiles.forEach(function(file) {
            transfer.items.add(file);
        });
        uploader.files = transfer.files;
    }

    function renderPreviews() {
        previewGrid.innerHTML = "";
        countLabel.textContent = selectedFiles.length + " / " + MAX_FILES;
        previewWrap.classList.toggle("show", selectedFiles.length > 0);

        selectedFiles.forEach(function(file, index) {
            var reader = new FileReader();
            reader.onload = function(event) {
                var item = document.createElement("div");
                item.className = "new-preview";
                item.innerHTML = '<img src="' + event.target.result +
                    '" alt="New selected product photo ' + (index + 1) +
                    '"><button type="button" aria-label="Remove new image ' + (index + 1) + '">' +
                    nativeEditIcon("x") + '</button>';
                item.querySelector("button").addEventListener("click", function() {
                    selectedFiles.splice(index, 1);
                    syncFiles();
                    renderPreviews();
                });
                previewGrid.appendChild(item);
            };
            reader.readAsDataURL(file);
        });
    }

    function receiveFiles(fileList) {
        Array.prototype.slice.call(fileList || []).forEach(function(file) {
            if (!types.includes(file.type)) {
                toast("error", "Unsupported image", file.name + " is not a supported image format.");
                return;
            }
            if (file.size > MAX_SIZE) {
                toast("error", "Image is too large", file.name + " must be 5 MB or smaller.");
                return;
            }
            if (selectedFiles.length >= MAX_FILES) {
                toast("error", "Maximum reached", "You can select a maximum of " + MAX_FILES + " photos.");
                return;
            }
            var duplicate = selectedFiles.some(function(saved) {
                return saved.name === file.name && saved.size === file.size && saved
                    .lastModified === file.lastModified;
            });
            if (!duplicate) {
                selectedFiles.push(file);
            }
        });
        syncFiles();
        renderPreviews();
    }

    uploader.addEventListener("change", function() {
        receiveFiles(uploader.files);
    });
    replaceZone.addEventListener("click", function() {
        uploader.click();
    });
    replaceZone.addEventListener("keydown", function(event) {
        if (event.key === "Enter" || event.key === " ") {
            event.preventDefault();
            uploader.click();
        }
    });
    ["dragenter", "dragover"].forEach(function(eventName) {
        replaceZone.addEventListener(eventName, function(event) {
            event.preventDefault();
            replaceZone.classList.add("is-dragging");
        });
    });
    ["dragleave", "drop"].forEach(function(eventName) {
        replaceZone.addEventListener(eventName, function(event) {
            event.preventDefault();
            replaceZone.classList.remove("is-dragging");
        });
    });
    replaceZone.addEventListener("drop", function(event) {
        receiveFiles(event.dataTransfer.files);
    });

    function numberValue(id, minimum, wholeNumber) {
        var value = document.getElementById(id).value.trim();
        var number = Number(value);
        if (!Number.isFinite(number) || number < minimum || (wholeNumber && !Number.isInteger(number))) {
            return null;
        }
        return number;
    }

    function updateStockState() {
        var stock = numberValue("q", 0, true);
        var state = document.getElementById("stockState");
        var icon = state.querySelector(".edit-svg");
        var label = state.querySelector(".stock-state-text");
        if (stock === null || stock <= 0) {
            state.classList.add("out");
            if (icon) {
                icon.innerHTML = '<use href="#edit-icon-cancel"></use>';
            }
            if (label) {
                label.textContent = "Out of stock";
            }
        } else {
            state.classList.remove("out");
            if (icon) {
                icon.innerHTML = '<use href="#edit-icon-check"></use>';
            }
            if (label) {
                label.textContent = "In stock";
            }
        }
    }
    document.getElementById("q").addEventListener("input", updateStockState);

    form.addEventListener("submit", function(event) {
        event.preventDefault();
        var title = document.getElementById("t").value.trim();
        var quantity = numberValue("q", 0, true);
        var withinColombo = numberValue("dwc", 0, false);
        var outsideColombo = numberValue("doc", 0, false);

        if (title.length < 2) {
            toast("error", "Enter a food title", "Use at least two characters for the food title.");
            document.getElementById("t").focus();
            return;
        }
        if (quantity === null) {
            toast("error", "Invalid quantity", "Quantity must be a whole number, zero or greater.");
            document.getElementById("q").focus();
            return;
        }
        if (withinColombo === null || outsideColombo === null) {
            toast("error", "Invalid delivery charge",
                "Delivery charges must be zero or a positive amount.");
            return;
        }

        var data = new FormData();
        data.append("t", title);
        data.append("q", quantity);
        data.append("dwc", withinColombo.toFixed(2));
        data.append("doc", outsideColombo.toFixed(2));
        selectedFiles.forEach(function(file) {
            data.append("images[]", file);
        });

        updateButton.disabled = true;
        updateButton.innerHTML =
            '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Updating food...';
        var request = new XMLHttpRequest();
        request.open("POST", "updateProductProcess.php", true);
        request.onreadystatechange = function() {
            if (request.readyState !== 4) {
                return;
            }
            updateButton.disabled = false;
            updateButton.innerHTML = nativeEditIcon("check") + " Update Food";

            if (request.status < 200 || request.status >= 300) {
                toast("error", "Could not update food", "Server error " + request.status +
                    ". Please try again.");
                return;
            }

            var raw = request.responseText.trim();
            var response = null;
            try {
                response = JSON.parse(raw);
            } catch (ignore) {}
            var lower = raw.toLowerCase();
            var success = (response && String(response.status).toLowerCase() === "success") ||
                /(^success$|updated successfully|successfully updated)/.test(lower);

            if (success) {
                toast("success", "Food item updated",
                    "Your changes were saved. Returning to My Products...");
                window.setTimeout(function() {
                    window.location.href = "myProducts.php";
                }, 1150);
            } else {
                toast("error", "Could not update food", (response && response.message) || raw ||
                    "Unknown error. Please try again.");
            }
        };
        request.send(data);
    });
}());
</script>

<?php include "footer.php"; ?>