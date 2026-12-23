<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "connection.php";

if (!isset($_SESSION["u"])) {
    header("Location: home.php");
    exit();
}

function addFoodH($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}


function addFoodIcon($name, $class = "")
{
    $allowed = array(
        "shop",
        "bagplus",
        "list",
        "plus",
        "tag",
        "box",
        "truck",
        "images",
        "upload",
        "folder",
        "check",
        "shield",
        "folderplus",
        "warning",
        "x",
        "info"
    );
    $name = in_array($name, $allowed, true) ? $name : "info";
    $class = trim("add-svg " . $class);

    return '<svg class="' . addFoodH($class) . '" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><use href="#add-icon-' . $name . '"></use></svg>';
}


$user = is_array($_SESSION["u"]) ? $_SESSION["u"] : array();
$sellerName = trim((string)($user["first_name"] ?? $user["fname"] ?? "") . " " . (string)($user["last_name"] ?? $user["lname"] ?? ""));
if ($sellerName === "") {
    $sellerName = "Seller";
}

$categoryRs = Database::search("SELECT `cat_id`, `cat_name` FROM `category` ORDER BY `cat_name` ASC");

include "header.php";
?>

<style>
:root {
    --add-ink: #152238;
    --add-muted: #667085;
    --add-line: #e6eaf0;
    --add-blue: #1769e0;
    --add-blue-dark: #0e52bd;
    --add-purple: #6d36ce;
    --add-orange: #f59e0b;
    --add-soft: #f6f8fc;
}

body {
    background: var(--add-soft);
}

.add-icon-sprite {
    position: absolute;
    width: 0;
    height: 0;
    overflow: hidden;
}

.add-svg {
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

.seller-kicker .add-svg {
    width: 14px;
    height: 14px;
}

.hero-food-icon .add-svg {
    width: 43px;
    height: 43px;
}

.section-icon .add-svg,
.input-group-text .add-svg {
    width: 17px;
    height: 17px;
}

.add-category-btn .add-svg {
    width: 18px;
    height: 18px;
}

.browse-link .add-svg,
.save-food-btn .add-svg {
    width: 14px;
    height: 14px;
}

.add-food-page {
    max-width: 1210px;
    margin: 0 auto;
    padding: 34px 18px 66px;
}

.seller-hero {
    position: relative;
    overflow: hidden;
    min-height: 190px;
    padding: clamp(25px, 4vw, 42px);
    border-radius: 22px;
    color: #fff;
    background: linear-gradient(121deg, #15386d 0%, #1c70da 50%, #7441cf 100%);
    box-shadow: 0 16px 38px rgba(29, 91, 185, .24);
}

.seller-hero::before,
.seller-hero::after {
    position: absolute;
    border-radius: 50%;
    content: "";
    pointer-events: none;
}

.seller-hero::before {
    width: 350px;
    height: 350px;
    top: -210px;
    right: -85px;
    border: 38px solid rgba(255, 255, 255, .10);
}

.seller-hero::after {
    width: 195px;
    height: 195px;
    bottom: -140px;
    right: 175px;
    background: rgba(255, 255, 255, .07);
}

.seller-hero-content {
    position: relative;
    z-index: 1;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 24px;
}

.seller-kicker {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    margin-bottom: 10px;
    padding: 6px 10px;
    border: 1px solid rgba(255, 255, 255, .25);
    border-radius: 999px;
    background: rgba(255, 255, 255, .13);
    font-size: 12px;
    font-weight: 800;
    letter-spacing: .02em;
}

.seller-hero h1 {
    margin: 0;
    font-size: clamp(28px, 4vw, 42px);
    font-weight: 800;
    letter-spacing: -1.2px;
}

.seller-hero p {
    max-width: 630px;
    margin: 9px 0 0;
    color: rgba(255, 255, 255, .86);
    font-size: 15px;
    line-height: 1.65;
}

.hero-food-icon {
    display: grid;
    width: 94px;
    height: 94px;
    flex: 0 0 94px;
    place-items: center;
    border: 1px solid rgba(255, 255, 255, .26);
    border-radius: 25px;
    background: rgba(255, 255, 255, .14);
    font-size: 43px;
    box-shadow: inset 0 1px rgba(255, 255, 255, .17);
}

.form-shell {
    margin-top: 25px;
    padding: clamp(18px, 3vw, 34px);
    border: 1px solid var(--add-line);
    border-radius: 21px;
    background: #fff;
    box-shadow: 0 12px 28px rgba(16, 24, 40, .07);
}

.form-shell-head {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 20px;
    margin-bottom: 29px;
    padding-bottom: 21px;
    border-bottom: 1px solid var(--add-line);
}

.form-shell-head h2 {
    margin: 0;
    color: var(--add-ink);
    font-size: 23px;
    font-weight: 800;
}

.form-shell-head p {
    margin: 5px 0 0;
    color: var(--add-muted);
    font-size: 13px;
}

.required-note {
    padding: 8px 10px;
    border-radius: 8px;
    color: #344054;
    background: #f2f4f7;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
}

.required-star {
    color: #dc2626;
}

.form-section {
    margin-top: 28px;
}

.form-section:first-of-type {
    margin-top: 0;
}

.form-section-title {
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 0 0 17px;
    color: var(--add-ink);
    font-size: 17px;
    font-weight: 800;
}

.form-section-title .section-icon {
    display: grid;
    width: 31px;
    height: 31px;
    place-items: center;
    border-radius: 9px;
    color: var(--add-blue);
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
    background-color: #fff;
    box-shadow: none;
}

.form-control::placeholder {
    color: #98a2b3;
}

.form-control:focus,
.form-select:focus {
    border-color: #3b82f6;
    box-shadow: 0 0 0 .22rem rgba(59, 130, 246, .13);
}

.input-group-text {
    min-width: 47px;
    justify-content: center;
    border-color: #d9e0e8;
    border-radius: 10px 0 0 10px;
    color: var(--add-blue);
    background: #f8fafc;
}

.input-group .form-control {
    border-radius: 0 10px 10px 0;
}

.category-group .form-select {
    border-radius: 10px 0 0 10px;
}

.add-category-btn {
    min-width: 47px;
    border-radius: 0 10px 10px 0;
    font-size: 20px;
    font-weight: 700;
}

.upload-panel {
    display: grid;
    grid-template-columns: minmax(0, 1.25fr) minmax(270px, .75fr);
    gap: 19px;
    align-items: stretch;
}

.drop-zone {
    position: relative;
    display: flex;
    min-height: 203px;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 24px;
    border: 2px dashed #b9cced;
    border-radius: 15px;
    color: #526477;
    background: linear-gradient(145deg, #f9fbff, #edf5ff);
    text-align: center;
    cursor: pointer;
    transition: .2s ease;
}

.drop-zone:hover,
.drop-zone.is-dragging {
    border-color: var(--add-blue);
    background: #eaf3ff;
    transform: translateY(-1px);
}

.drop-zone-icon {
    display: grid;
    width: 56px;
    height: 56px;
    place-items: center;
    margin-bottom: 10px;
    border-radius: 15px;
    color: var(--add-blue);
    background: #dbeafe;
    font-size: 28px;
}

.drop-zone h3 {
    margin: 0;
    color: var(--add-ink);
    font-size: 16px;
    font-weight: 800;
}

.drop-zone p {
    max-width: 310px;
    margin: 6px 0 0;
    font-size: 12px;
    line-height: 1.55;
}

.browse-link {
    margin-top: 13px;
    padding: 7px 12px;
    border-radius: 8px;
    color: #fff;
    background: var(--add-blue);
    font-size: 12px;
    font-weight: 800;
}

.upload-rules {
    padding: 20px;
    border: 1px solid #e4e9f0;
    border-radius: 15px;
    background: #fbfcfe;
}

.upload-rules h3 {
    margin: 0 0 12px;
    color: var(--add-ink);
    font-size: 15px;
    font-weight: 800;
}

.upload-rules ul {
    display: grid;
    gap: 9px;
    margin: 0;
    padding: 0;
    list-style: none;
    color: #667085;
    font-size: 12px;
}

.upload-rules li {
    display: flex;
    align-items: flex-start;
    gap: 8px;
}

.upload-rules li .add-svg {
    margin-top: 1px;
    color: #15985d;
}

.image-preview-wrap {
    display: none;
    margin-top: 15px;
}

.image-preview-wrap.has-images {
    display: block;
}

.preview-title {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 10px;
    color: #344054;
    font-size: 13px;
    font-weight: 800;
}

.preview-title span {
    color: #667085;
    font-size: 12px;
    font-weight: 600;
}

.preview-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
    gap: 11px;
}

.preview-item {
    position: relative;
    height: 100px;
    overflow: hidden;
    border: 1px solid #dde5ef;
    border-radius: 10px;
    background: #f2f4f7;
}

.preview-item img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.preview-item button {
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
    background: rgba(16, 24, 40, .77);
    font-size: 13px;
}

.preview-item button:hover {
    background: #dc2626;
}

.submit-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 18px;
    margin-top: 30px;
    padding-top: 23px;
    border-top: 1px solid var(--add-line);
}

.submit-help {
    color: #667085;
    font-size: 12px;
    line-height: 1.5;
}

.submit-help .add-svg {
    color: #15985d;
}

.save-food-btn {
    min-width: 186px;
    min-height: 47px;
    border: 0;
    border-radius: 10px;
    color: #fff;
    background: linear-gradient(135deg, #148653, #079669);
    box-shadow: 0 8px 15px rgba(7, 150, 105, .22);
    font-weight: 800;
    transition: .2s ease;
}

.save-food-btn:hover {
    color: #fff;
    background: linear-gradient(135deg, #087a45, #057d57);
    transform: translateY(-2px);
}

.save-food-btn:disabled {
    cursor: wait;
    opacity: .7;
    transform: none;
}

.category-modal .modal-content {
    overflow: hidden;
    border: 0;
    border-radius: 17px;
    box-shadow: 0 18px 55px rgba(16, 24, 40, .24);
}

.category-modal-head {
    padding: 21px 22px;
    color: #fff;
    background: linear-gradient(135deg, var(--add-blue), var(--add-purple));
}

.category-modal-head h5 {
    margin: 0;
    font-weight: 800;
}

.category-modal-head p {
    margin: 4px 0 0;
    color: rgba(255, 255, 255, .80);
    font-size: 12px;
}

.category-modal .modal-body {
    padding: 23px;
}

.category-modal .modal-footer {
    padding: 0 23px 23px;
    border: 0;
}

.category-modal .btn {
    border-radius: 8px;
    font-weight: 700;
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

.page-toast .add-svg {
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

@media (max-width: 767px) {
    .add-food-page {
        padding: 20px 12px 42px;
    }

    .seller-hero-content {
        align-items: flex-start;
    }

    .hero-food-icon {
        display: none;
    }

    .form-shell {
        padding: 18px;
    }

    .form-shell-head {
        align-items: flex-start;
        flex-direction: column;
        gap: 10px;
    }

    .upload-panel {
        grid-template-columns: 1fr;
    }

    .submit-row {
        align-items: stretch;
        flex-direction: column;
    }

    .save-food-btn {
        width: 100%;
    }

    .required-note {
        white-space: normal;
    }
}
</style>


<svg class="add-icon-sprite" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
    <defs>
        <symbol id="add-icon-shop" viewBox="0 0 24 24">
            <path d="M3 10h18v10H3z" />
            <path
                d="M2 10 4 4h16l2 6M8 21v-6h8v6M3 10c0 1.1.9 2 2 2s2-.9 2-2c0 1.1.9 2 2 2s2-.9 2-2c0 1.1.9 2 2 2s2-.9 2-2c0 1.1.9 2 2 2s2-.9 2-2" />
        </symbol>
        <symbol id="add-icon-bagplus" viewBox="0 0 24 24">
            <path d="M5 8h14l-1 13H6z" />
            <path d="M9 9V6a3 3 0 0 1 6 0v3M12 12v6M9 15h6" />
        </symbol>
        <symbol id="add-icon-list" viewBox="0 0 24 24">
            <rect x="4" y="4" width="16" height="16" rx="2" />
            <path d="M9 8h7M9 12h7M9 16h5M7 8h.01M7 12h.01M7 16h.01" />
        </symbol>
        <symbol id="add-icon-plus" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="9" />
            <path d="M12 8v8M8 12h8" />
        </symbol>
        <symbol id="add-icon-tag" viewBox="0 0 24 24">
            <path d="M3 12V5h7l10 10-7 7z" />
            <circle cx="7.5" cy="8.5" r="1" />
        </symbol>
        <symbol id="add-icon-box" viewBox="0 0 24 24">
            <path d="m3 7 9-4 9 4-9 4zM3 7v10l9 4 9-4V7M12 11v10" />
            <path d="m8 5 9 4" />
        </symbol>
        <symbol id="add-icon-truck" viewBox="0 0 24 24">
            <path d="M3 6h11v10H3zM14 10h4l3 3v3h-7z" />
            <circle cx="7" cy="18" r="2" />
            <circle cx="18" cy="18" r="2" />
        </symbol>
        <symbol id="add-icon-images" viewBox="0 0 24 24">
            <rect x="3" y="5" width="14" height="14" rx="2" />
            <path d="m5 16 4-4 3 3 2-2 3 3M7.5 9h.01" />
            <path d="M7 19v1a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-2" />
        </symbol>
        <symbol id="add-icon-upload" viewBox="0 0 24 24">
            <path d="M12 16V4M8 8l4-4 4 4M5 14v5h14v-5" />
        </symbol>
        <symbol id="add-icon-folder" viewBox="0 0 24 24">
            <path d="M3 7h7l2 2h9v10H3z" />
        </symbol>
        <symbol id="add-icon-check" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="9" />
            <path d="m8 12 2.5 2.5L16 9" />
        </symbol>
        <symbol id="add-icon-shield" viewBox="0 0 24 24">
            <path d="M12 3 20 6v5c0 5-3.4 8.2-8 10-4.6-1.8-8-5-8-10V6z" />
            <path d="m8.5 12 2.2 2.2 4.8-4.8" />
        </symbol>
        <symbol id="add-icon-folderplus" viewBox="0 0 24 24">
            <path d="M3 7h7l2 2h9v10H3z" />
            <path d="M16 13v5M13.5 15.5h5" />
        </symbol>
        <symbol id="add-icon-warning" viewBox="0 0 24 24">
            <path d="M12 3 2.8 20h18.4z" />
            <path d="M12 9v4M12 17h.01" />
        </symbol>
        <symbol id="add-icon-x" viewBox="0 0 24 24">
            <path d="m7 7 10 10M17 7 7 17" />
        </symbol>
        <symbol id="add-icon-info" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="9" />
            <path d="M12 11v5M12 8h.01" />
        </symbol>
    </defs>
</svg>

<main class="add-food-page">
    <section class="seller-hero">
        <div class="seller-hero-content">
            <div>
                <span class="seller-kicker"><?php echo addFoodIcon("shop"); ?> Seller workspace</span>
                <h1>Add a delicious new food item</h1>
                <p>Hi <?php echo addFoodH($sellerName); ?>. Create a clear, attractive listing so customers can discover
                    and order your food with confidence.</p>
            </div>
            <div class="hero-food-icon" aria-hidden="true"><?php echo addFoodIcon("bagplus"); ?></div>
        </div>
    </section>

    <form id="addFoodForm" class="form-shell" novalidate>
        <div class="form-shell-head">
            <div>
                <h2>Food listing details</h2>
                <p>Complete the information below. Fields marked <span class="required-star">*</span> are required.</p>
            </div>
            <span class="required-note"><span class="required-star">*</span> Required fields</span>
        </div>

        <section class="form-section" aria-labelledby="foodDetailsHeading">
            <h3 id="foodDetailsHeading" class="form-section-title"><span
                    class="section-icon"><?php echo addFoodIcon("list"); ?></span> Food details</h3>
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="category" class="form-label">Category <span class="required-star">*</span></label>
                    <div class="input-group category-group">
                        <select id="category" class="form-select" required>
                            <option value="0">Choose a category</option>
                            <?php if ($categoryRs) {
                                while ($category = $categoryRs->fetch_assoc()) { ?>
                            <option value="<?php echo (int)$category["cat_id"]; ?>">
                                <?php echo addFoodH($category["cat_name"]); ?></option>
                            <?php }
                            } ?>
                        </select>
                        <button type="button" id="addCategoryBtn" class="btn btn-outline-primary add-category-btn"
                            title="Add a new category"
                            aria-label="Add a new category"><?php echo addFoodIcon("plus"); ?></button>
                    </div>
                    <div class="form-text">Cannot find a category? Use the plus button.</div>
                </div>
                <div class="col-md-6">
                    <label for="title" class="form-label">Food title <span class="required-star">*</span></label>
                    <div class="input-group"><span
                            class="input-group-text"><?php echo addFoodIcon("tag"); ?></span><input type="text"
                            id="title" class="form-control" maxlength="100"
                            placeholder="Example: Fresh Grilled BBQ Chicken" required></div>
                </div>
                <div class="col-md-6">
                    <label for="qty" class="form-label">Available quantity <span class="required-star">*</span></label>
                    <div class="input-group"><span
                            class="input-group-text"><?php echo addFoodIcon("box"); ?></span><input type="number"
                            id="qty" class="form-control" min="1" step="1" value="1" required></div>
                </div>
                <div class="col-md-6">
                    <label for="cost" class="form-label">Price per item (Rs.) <span
                            class="required-star">*</span></label>
                    <div class="input-group"><span class="input-group-text">Rs.</span><input type="number" id="cost"
                            class="form-control" min="0.01" step="0.01" placeholder="0.00" required></div>
                </div>
            </div>
        </section>

        <section class="form-section" aria-labelledby="deliveryHeading">
            <h3 id="deliveryHeading" class="form-section-title"><span
                    class="section-icon"><?php echo addFoodIcon("truck"); ?></span> Delivery charges</h3>
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="dwc" class="form-label">Delivery within Colombo (Rs.)</label>
                    <div class="input-group"><span class="input-group-text">Rs.</span><input type="number" id="dwc"
                            class="form-control" min="0" step="0.01" placeholder="0.00"></div>
                    <div class="form-text">Leave blank if delivery is free.</div>
                </div>
                <div class="col-md-6">
                    <label for="doc" class="form-label">Delivery outside Colombo (Rs.)</label>
                    <div class="input-group"><span class="input-group-text">Rs.</span><input type="number" id="doc"
                            class="form-control" min="0" step="0.01" placeholder="0.00"></div>
                    <div class="form-text">Leave blank if delivery is free.</div>
                </div>
            </div>
        </section>

        <section class="form-section" aria-labelledby="imagesHeading">
            <h3 id="imagesHeading" class="form-section-title"><span
                    class="section-icon"><?php echo addFoodIcon("images"); ?></span> Food photos</h3>
            <div class="upload-panel">
                <input type="file" id="imageuploader" accept="image/jpeg,image/png,image/webp,image/gif" multiple
                    class="d-none">
                <div id="dropZone" class="drop-zone" role="button" tabindex="0" aria-label="Upload food photos">
                    <div class="drop-zone-icon"><?php echo addFoodIcon("upload"); ?></div>
                    <h3>Upload beautiful food photos</h3>
                    <p>Drag photos here, or choose them from your device. The first image will be your main product
                        image.</p>
                    <span class="browse-link"><?php echo addFoodIcon("folder"); ?> Browse images</span>
                </div>
                <aside class="upload-rules">
                    <h3>Photo guidelines</h3>
                    <ul>
                        <li><?php echo addFoodIcon("check"); ?><span>Add up to <strong>5 images</strong> per food
                                item.</span></li>
                        <li><?php echo addFoodIcon("check"); ?><span>Supported: JPG, JPEG, PNG, WEBP and GIF.</span>
                        </li>
                        <li><?php echo addFoodIcon("check"); ?><span>Maximum size: <strong>5 MB</strong> for each
                                image.</span></li>
                        <li><?php echo addFoodIcon("check"); ?><span>Use clear, well-lit images for better customer
                                trust.</span></li>
                    </ul>
                </aside>
            </div>
            <div id="previewWrap" class="image-preview-wrap">
                <div class="preview-title">Selected photos <span id="imageCount">0 / 5</span></div>
                <div id="previewGrid" class="preview-grid"></div>
            </div>
        </section>

        <div class="submit-row">
            <div class="submit-help"><?php echo addFoodIcon("shield"); ?> Your listing will be saved securely. You can
                update its details later from <strong>My Products</strong>.</div>
            <button id="saveFoodBtn" class="btn save-food-btn" type="submit"><?php echo addFoodIcon("check"); ?> Save
                Food Item</button>
        </div>
    </form>
</main>

<div id="categoryModal" class="modal fade category-modal" tabindex="-1" aria-labelledby="categoryModalTitle"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="category-modal-head">
                <h5 id="categoryModalTitle"><?php echo addFoodIcon("folderplus"); ?> Add a new category</h5>
                <p>Create a category if the right one is not available.</p>
            </div>
            <div class="modal-body">
                <label for="newCategoryName" class="form-label">Category name</label>
                <input type="text" id="newCategoryName" class="form-control" maxlength="60"
                    placeholder="Example: Healthy Meals">
                <div class="form-text mt-2">Use a short, clear category name.</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="button" id="saveCategoryBtn" class="btn btn-primary"><?php echo addFoodIcon("plus"); ?>
                    Add Category</button>
            </div>
        </div>
    </div>
</div>

<div id="pageToast" class="page-toast" role="status" aria-live="polite"><svg id="toastIcon" class="add-svg toast-icon"
        viewBox="0 0 24 24" aria-hidden="true">
        <use href="#add-icon-check"></use>
    </svg>
    <div><strong id="toastTitle">Success</strong><span id="toastMessage"></span></div>
</div>

<script>
(function() {
    "use strict";

    var MAX_FILES = 5;
    var MAX_SIZE = 5 * 1024 * 1024;
    var allowedTypes = ["image/jpeg", "image/png", "image/webp", "image/gif"];
    var selectedFiles = [];
    var uploader = document.getElementById("imageuploader");
    var dropZone = document.getElementById("dropZone");
    var previewWrap = document.getElementById("previewWrap");
    var previewGrid = document.getElementById("previewGrid");
    var imageCount = document.getElementById("imageCount");
    var form = document.getElementById("addFoodForm");
    var saveButton = document.getElementById("saveFoodBtn");
    var toastTimer;

    function nativeAddIcon(name, className) {
        return '<svg class="add-svg ' + (className || "") +
            '" viewBox="0 0 24 24" aria-hidden="true"><use href="#add-icon-' + name + '"></use></svg>';
    }

    function setToastIcon(name) {
        var icon = document.getElementById("toastIcon");
        if (icon) {
            icon.innerHTML = '<use href="#add-icon-' + name + '"></use>';
        }
    }

    function showToast(type, title, message) {
        var toast = document.getElementById("pageToast");
        document.getElementById("toastTitle").textContent = title;
        document.getElementById("toastMessage").textContent = message;
        toast.classList.toggle("error", type === "error");
        setToastIcon(type === "error" ? "warning" : "check");
        toast.classList.add("show");
        window.clearTimeout(toastTimer);
        toastTimer = window.setTimeout(function() {
            toast.classList.remove("show");
        }, 4700);
    }

    function syncInputFiles() {
        var transfer = new DataTransfer();
        selectedFiles.forEach(function(file) {
            transfer.items.add(file);
        });
        uploader.files = transfer.files;
    }

    function renderPreviews() {
        previewGrid.innerHTML = "";
        imageCount.textContent = selectedFiles.length + " / " + MAX_FILES;
        previewWrap.classList.toggle("has-images", selectedFiles.length > 0);

        selectedFiles.forEach(function(file, index) {
            var reader = new FileReader();
            reader.onload = function(event) {
                var item = document.createElement("div");
                item.className = "preview-item";
                item.innerHTML = '<img src="' + event.target.result + '" alt="Selected food photo ' + (
                        index + 1) + '"><button type="button" aria-label="Remove image ' + (index + 1) +
                    '">' + nativeAddIcon("x") + '</button>';
                item.querySelector("button").addEventListener("click", function() {
                    selectedFiles.splice(index, 1);
                    syncInputFiles();
                    renderPreviews();
                });
                previewGrid.appendChild(item);
            };
            reader.readAsDataURL(file);
        });
    }

    function addFiles(fileList) {
        var incoming = Array.prototype.slice.call(fileList || []);
        if (!incoming.length) {
            return;
        }

        for (var i = 0; i < incoming.length; i++) {
            var file = incoming[i];
            if (!allowedTypes.includes(file.type)) {
                showToast("error", "Unsupported image", file.name + " is not a supported image format.");
                continue;
            }
            if (file.size > MAX_SIZE) {
                showToast("error", "Image is too large", file.name + " must be 5 MB or smaller.");
                continue;
            }
            if (selectedFiles.length >= MAX_FILES) {
                showToast("error", "Maximum reached", "You can upload a maximum of " + MAX_FILES + " photos.");
                break;
            }
            var duplicate = selectedFiles.some(function(saved) {
                return saved.name === file.name && saved.size === file.size && saved.lastModified === file
                    .lastModified;
            });
            if (!duplicate) {
                selectedFiles.push(file);
            }
        }

        syncInputFiles();
        renderPreviews();
    }

    uploader.addEventListener("change", function() {
        addFiles(uploader.files);
    });
    dropZone.addEventListener("click", function() {
        uploader.click();
    });
    dropZone.addEventListener("keydown", function(event) {
        if (event.key === "Enter" || event.key === " ") {
            event.preventDefault();
            uploader.click();
        }
    });
    ["dragenter", "dragover"].forEach(function(eventName) {
        dropZone.addEventListener(eventName, function(event) {
            event.preventDefault();
            dropZone.classList.add("is-dragging");
        });
    });
    ["dragleave", "drop"].forEach(function(eventName) {
        dropZone.addEventListener(eventName, function(event) {
            event.preventDefault();
            dropZone.classList.remove("is-dragging");
        });
    });
    dropZone.addEventListener("drop", function(event) {
        addFiles(event.dataTransfer.files);
    });

    function validNumber(id, minimum) {
        var raw = document.getElementById(id).value.trim();
        if (raw === "" && minimum === 0) {
            return 0;
        }
        var number = Number(raw);
        return Number.isFinite(number) && number >= minimum ? number : null;
    }

    function resetAddForm() {
        form.reset();
        document.getElementById("qty").value = "1";
        selectedFiles = [];
        syncInputFiles();
        renderPreviews();
    }

    form.addEventListener("submit", function(event) {
        event.preventDefault();

        var category = document.getElementById("category").value;
        var title = document.getElementById("title").value.trim();
        var qty = validNumber("qty", 1);
        var cost = validNumber("cost", 0.01);
        var dwc = validNumber("dwc", 0);
        var doc = validNumber("doc", 0);

        if (category === "0") {
            showToast("error", "Select a category", "Please choose the category for this food item.");
            document.getElementById("category").focus();
            return;
        }
        if (title.length < 2) {
            showToast("error", "Enter a food title", "Use at least two characters for the food title.");
            document.getElementById("title").focus();
            return;
        }
        if (qty === null || !Number.isInteger(qty)) {
            showToast("error", "Invalid quantity", "Quantity must be a whole number greater than zero.");
            document.getElementById("qty").focus();
            return;
        }
        if (cost === null) {
            showToast("error", "Invalid price", "Enter a price greater than zero.");
            document.getElementById("cost").focus();
            return;
        }
        if (dwc === null || doc === null) {
            showToast("error", "Invalid delivery charge",
                "Delivery charges must be zero or a positive amount.");
            return;
        }

        var formData = new FormData();
        formData.append("category", category);
        formData.append("title", title);
        formData.append("qty", qty);
        formData.append("cost", cost.toFixed(2));
        formData.append("dwc", dwc.toFixed(2));
        formData.append("doc", doc.toFixed(2));
        selectedFiles.forEach(function(file) {
            formData.append("images[]", file);
        });

        saveButton.disabled = true;
        saveButton.innerHTML =
            '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Saving food item...';

        var request = new XMLHttpRequest();
        request.open("POST", "addProductProcess.php", true);
        request.onreadystatechange = function() {
            if (request.readyState !== 4) {
                return;
            }
            saveButton.disabled = false;
            saveButton.innerHTML = nativeAddIcon("check") + " Save Food Item";

            if (request.status < 200 || request.status >= 300) {
                showToast("error", "Could not save food", "Server error " + request.status +
                    ". Please try again.");
                return;
            }

            var responseText = request.responseText.trim();
            var response = null;
            try {
                response = JSON.parse(responseText);
            } catch (ignore) {}
            var success = (response && String(response.status).toLowerCase() === "success") ||
                responseText.toLowerCase() === "success";

            if (success) {
                resetAddForm();
                showToast("success", "Food item saved",
                    "Your new food listing was added successfully.");
            } else {
                var message = response && response.message ? response.message : (responseText ||
                    "Unknown error. Please try again.");
                showToast("error", "Could not save food", message);
            }
        };
        request.send(formData);
    });

    function initialiseCategoryModal() {
        var addCategoryButton = document.getElementById("addCategoryBtn");
        var saveCategoryButton = document.getElementById("saveCategoryBtn");
        var modalElement = document.getElementById("categoryModal");
        var modal = window.bootstrap ? new bootstrap.Modal(modalElement) : null;

        addCategoryButton.addEventListener("click", function() {
            document.getElementById("newCategoryName").value = "";
            if (modal) {
                modal.show();
            }
        });

        saveCategoryButton.addEventListener("click", function() {
            var input = document.getElementById("newCategoryName");
            var categoryName = input.value.trim();
            if (categoryName.length < 2) {
                showToast("error", "Enter a category name",
                    "Use at least two characters for the category name.");
                input.focus();
                return;
            }

            saveCategoryButton.disabled = true;
            saveCategoryButton.innerHTML =
                '<span class="spinner-border spinner-border-sm me-1"></span> Adding...';
            var request = new XMLHttpRequest();
            request.open("POST", "addcategoryprocess.php", true);
            request.setRequestHeader("Content-Type", "application/x-www-form-urlencoded; charset=UTF-8");
            request.onreadystatechange = function() {
                if (request.readyState !== 4) {
                    return;
                }
                saveCategoryButton.disabled = false;
                saveCategoryButton.innerHTML = nativeAddIcon("plus") + " Add Category";

                if (request.status < 200 || request.status >= 300) {
                    showToast("error", "Could not add category", "Server error " + request.status +
                        ".");
                    return;
                }

                var raw = request.responseText.trim();
                var response = null;
                try {
                    response = JSON.parse(raw);
                } catch (ignore) {}
                var isSuccess = (response && String(response.status).toLowerCase() === "success") || raw
                    .toLowerCase() === "success";
                if (!isSuccess) {
                    showToast("error", "Could not add category", (response && response.message) ||
                        raw || "Unknown error.");
                    return;
                }

                var newId = (response && (response.id || response.newId)) || request.getResponseHeader(
                    "newId") || request.getResponseHeader("new-id");
                if (newId) {
                    var select = document.getElementById("category");
                    var option = document.createElement("option");
                    option.value = newId;
                    option.textContent = categoryName;
                    option.selected = true;
                    select.appendChild(option);
                    if (modal) {
                        modal.hide();
                    }
                    showToast("success", "Category added", categoryName + " is ready to use.");
                } else {
                    /* Plain old endpoint returned success but not the new category ID. Reload safely. */
                    showToast("success", "Category added", "Refreshing categories now...");
                    window.setTimeout(function() {
                        window.location.reload();
                    }, 800);
                }
            };
            request.send("cat_name=" + encodeURIComponent(categoryName));
        });
    }

    document.addEventListener("DOMContentLoaded", initialiseCategoryModal);
}());
</script>

<?php include "footer.php"; ?>