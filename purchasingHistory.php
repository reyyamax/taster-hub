<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "connection.php";
Database::setUpConnection();
$conn = Database::$connection;

function purchaseH($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

/* Native SVG icon helper: page icons do not depend on the Bootstrap icon font. */
function purchaseIcon($name, $class = "")
{
    $allowed = array(
        "bag",
        "receipt",
        "search",
        "cash",
        "check",
        "chat",
        "shop",
        "clock",
        "box",
        "trash",
        "thumb-up",
        "minus",
        "thumb-down",
        "warning",
        "info",
        "cancel",
        "flame",
        "activity",
        "heart",
        "edit"
    );
    $name = in_array($name, $allowed, true) ? $name : "info";
    $class = trim("purchase-svg " . $class);

    return '<svg class="' . purchaseH($class) . '" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><use href="#purchase-icon-' . $name . '"></use></svg>';
}

function purchaseMoney($value)
{
    return number_format((float)$value, 2);
}

function purchaseStatus($status)
{
    $statusMap = array(
        "0" => array("Confirm order", "confirm", "check"),
        "1" => array("Waiting to accept", "waiting", "clock"),
        "2" => array("Accepted", "accepted", "check"),
        "3" => array("Preparing", "preparing", "flame"),
        "4" => array("Completed", "completed", "check"),
        "5" => array("Cancelled", "cancelled", "cancel")
    );

    return $statusMap[(string)$status] ?? array("Processing", "processing", "activity");
}

function purchaseFeedbackName($type)
{
    $types = array(1 => "Good", 2 => "Average", 3 => "Bad");
    return $types[(int)$type] ?? "Feedback";
}

function purchaseImageUrl($storedPath)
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
    $candidates = array();

    if (strpos($storedPath, "resources/") === 0) {
        $candidates[] = $storedPath;
    } else {
        /* New upload records store only a filename. */
        $candidates[] = "resources/food_images/" . rawurlencode($filename);
        /* Supports a legacy filename-only row if one exists. */
        $candidates[] = "resources/all_images/" . rawurlencode($filename);
    }

    foreach ($candidates as $candidate) {
        $diskCandidate = rawurldecode($candidate);
        $serverPath = __DIR__ . DIRECTORY_SEPARATOR . str_replace("/", DIRECTORY_SEPARATOR, $diskCandidate);
        if (is_file($serverPath)) {
            return $candidate;
        }
    }

    return $candidates[0] ?? "";
}

function purchaseDate($value)
{
    $timestamp = strtotime((string)$value);
    return $timestamp ? date("d M Y · h:i A", $timestamp) : ((string)$value ?: "-");
}

if (!isset($_SESSION["u"]["email"])) {
    include "header.php";
    echo '<main class="container py-5"><div class="alert alert-danger text-center shadow-sm">Please login first to view your purchasing history.</div></main>';
    include "footer.php";
    exit();
}

$userEmail = trim((string)$_SESSION["u"]["email"]);
$safeEmail = $conn->real_escape_string($userEmail);

$invoiceRs = Database::search(
    "SELECT * FROM `invoice` WHERE `user_email`='" . $safeEmail . "' " .
        "ORDER BY `date` DESC, `invoice_id` DESC"
);

$orders = array();
$summary = array("orders" => 0, "spent" => 0, "completed" => 0, "feedback" => 0);

if ($invoiceRs) {
    while ($invoice = $invoiceRs->fetch_assoc()) {
        $foodId = (int)($invoice["food_id"] ?? 0);
        $food = null;
        $sellerName = "Seller unavailable";
        $storedImagePath = "";
        $savedFeedback = null;

        if ($foodId > 0) {
            $foodRs = Database::search("SELECT * FROM `food` WHERE `id`='" . $foodId . "' LIMIT 1");

            if ($foodRs && $foodRs->num_rows > 0) {
                $food = $foodRs->fetch_assoc();

                $imageRs = Database::search(
                    "SELECT `img_path` FROM `food_image` WHERE `food_id`='" . $foodId . "' LIMIT 1"
                );
                if ($imageRs && $imageRs->num_rows > 0) {
                    $storedImagePath = $imageRs->fetch_assoc()["img_path"] ?? "";
                }

                $sellerEmail = trim((string)($food["user_email"] ?? ""));
                if ($sellerEmail !== "") {
                    $safeSellerEmail = $conn->real_escape_string($sellerEmail);
                    $sellerRs = Database::search(
                        "SELECT `first_name`, `last_name` FROM `user` WHERE `email`='" . $safeSellerEmail . "' LIMIT 1"
                    );
                    if ($sellerRs && $sellerRs->num_rows > 0) {
                        $seller = $sellerRs->fetch_assoc();
                        $sellerName = trim((string)($seller["first_name"] ?? "") . " " . (string)($seller["last_name"] ?? ""));
                        if ($sellerName === "") {
                            $sellerName = $sellerEmail;
                        }
                    }
                }
            }

            /* Actual feedback table: feed_id, type, date, feed, user_email, food_id */
            $feedbackRs = Database::search(
                "SELECT * FROM `feedback` WHERE `food_id`='" . $foodId . "' " .
                    "AND `user_email`='" . $safeEmail . "' ORDER BY `date` DESC LIMIT 1"
            );
            if ($feedbackRs && $feedbackRs->num_rows > 0) {
                $savedFeedback = $feedbackRs->fetch_assoc();
            }
        }

        $invoiceTitle = $invoice["food_title"] ?? "";
        $title = $invoiceTitle !== "" ? $invoiceTitle : ($food["title"] ?? "Food item no longer available");
        $status = purchaseStatus($invoice["status"] ?? "1");
        $imageUrl = purchaseImageUrl($storedImagePath);

        $orders[] = array(
            "invoice" => $invoice,
            "food_id" => $foodId,
            "title" => $title,
            "seller" => $sellerName,
            "image" => $imageUrl,
            "status_text" => $status[0],
            "status_class" => $status[1],
            "status_icon" => $status[2],
            "feedback" => $savedFeedback
        );

        $summary["orders"]++;
        $summary["spent"] += (float)($invoice["total"] ?? 0);
        if ((string)($invoice["status"] ?? "") === "4") {
            $summary["completed"]++;
        }
        if ($savedFeedback) {
            $summary["feedback"]++;
        }
    }
}

include "header.php";
?>

<style>
:root {
    --purchase-ink: #172033;
    --purchase-muted: #667085;
    --purchase-line: #e4e9f0;
    --purchase-blue: #087cf0;
    --purchase-deep: #1758b6;
    --purchase-bg: #f5f7fb;
}

body {
    background: var(--purchase-bg);
}

.purchase-icon-sprite {
    position: absolute;
    width: 0;
    height: 0;
    overflow: hidden;
}

.purchase-svg {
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

.purchasing-page {
    max-width: 1260px;
    margin: 0 auto;
    padding: 34px 18px 66px;
}

.purchase-hero {
    position: relative;
    overflow: hidden;
    padding: clamp(26px, 4vw, 40px);
    border-radius: 23px;
    color: #fff;
    background: linear-gradient(118deg, #15355f 0%, #176fd1 52%, #683cb9 100%);
    box-shadow: 0 17px 38px rgba(28, 88, 177, .22);
}

.purchase-hero::before,
.purchase-hero::after {
    position: absolute;
    border-radius: 50%;
    content: "";
    pointer-events: none;
}

.purchase-hero::before {
    width: 350px;
    height: 350px;
    top: -235px;
    right: -82px;
    border: 38px solid rgba(255, 255, 255, .10);
}

.purchase-hero::after {
    width: 180px;
    height: 180px;
    right: 195px;
    bottom: -123px;
    background: rgba(255, 255, 255, .07);
}

.purchase-hero-content {
    position: relative;
    z-index: 1;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 24px;
}

.purchase-kicker {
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
}

.purchase-kicker .purchase-svg {
    width: 14px;
    height: 14px;
}

.purchase-hero h1 {
    margin: 0;
    font-size: clamp(28px, 4vw, 42px);
    font-weight: 800;
    letter-spacing: -1.2px;
}

.purchase-hero p {
    max-width: 630px;
    margin: 9px 0 0;
    color: rgba(255, 255, 255, .86);
    font-size: 15px;
    line-height: 1.65;
}

.hero-icon {
    display: grid;
    width: 94px;
    height: 94px;
    flex: 0 0 94px;
    place-items: center;
    border: 1px solid rgba(255, 255, 255, .25);
    border-radius: 25px;
    background: rgba(255, 255, 255, .13);
}

.hero-icon .purchase-svg {
    width: 42px;
    height: 42px;
}

.browse-hero-btn {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    margin-top: 17px;
    border: 1px solid rgba(255, 255, 255, .7);
    color: #fff;
    font-size: 13px;
    font-weight: 800;
}

.browse-hero-btn .purchase-svg {
    width: 15px;
    height: 15px;
}

.browse-hero-btn:hover {
    border-color: #fff;
    color: #175bb4;
    background: #fff;
}

.summary-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
    margin: 22px 0;
}

.summary-card {
    display: flex;
    align-items: center;
    gap: 13px;
    padding: 17px;
    border: 1px solid var(--purchase-line);
    border-radius: 15px;
    background: #fff;
    box-shadow: 0 7px 17px rgba(16, 24, 40, .045);
}

.summary-icon {
    display: grid;
    width: 43px;
    height: 43px;
    flex: 0 0 43px;
    place-items: center;
    border-radius: 12px;
}

.summary-icon .purchase-svg {
    width: 20px;
    height: 20px;
}

.summary-icon.orders {
    color: #1769e0;
    background: #e8f1ff;
}

.summary-icon.spent {
    color: #087443;
    background: #dcfae6;
}

.summary-icon.completed {
    color: #6939bd;
    background: #eee7ff;
}

.summary-icon.feedback {
    color: #a55b00;
    background: #fff0c7;
}

.summary-card span {
    display: block;
    color: #667085;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: .03em;
    text-transform: uppercase;
}

.summary-card strong {
    display: block;
    overflow: hidden;
    margin-top: 3px;
    color: var(--purchase-ink);
    font-size: 18px;
    font-weight: 800;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.history-heading {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 18px;
    margin: 30px 2px 15px;
}

.history-heading h2 {
    display: flex;
    align-items: center;
    gap: 9px;
    margin: 0;
    color: var(--purchase-ink);
    font-size: 23px;
    font-weight: 800;
}

.history-heading h2 .purchase-svg {
    width: 22px;
    height: 22px;
    color: var(--purchase-blue);
}

.history-heading p {
    margin: 5px 0 0;
    color: var(--purchase-muted);
    font-size: 13px;
}

.history-count {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 7px 10px;
    border-radius: 999px;
    color: #145fab;
    background: #e7f1ff;
    font-size: 12px;
    font-weight: 800;
    white-space: nowrap;
}

.history-count .purchase-svg {
    width: 14px;
    height: 14px;
}

.purchase-list {
    display: grid;
    gap: 15px;
}

.purchase-card {
    display: grid;
    grid-template-columns: 5px 82px minmax(245px, 1.55fr) minmax(150px, .72fr) 137px;
    gap: 17px;
    align-items: center;
    overflow: hidden;
    border: 1px solid #e7ebf1;
    border-radius: 18px;
    background: #fff;
    box-shadow: 0 9px 25px rgba(16, 24, 40, .065);
    transition: .2s ease;
}

.purchase-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 16px 31px rgba(16, 24, 40, .11);
}

.order-rail {
    align-self: stretch;
    background: #667085;
}

.order-rail.confirm {
    background: #f2b807;
}

.order-rail.waiting {
    background: #f59e0b;
}

.order-rail.accepted {
    background: #0f81d9;
}

.order-rail.preparing {
    background: #4f72dc;
}

.order-rail.completed {
    background: #10a965;
}

.order-rail.cancelled {
    background: #df4554;
}

.order-rail.processing {
    background: #98a2b3;
}

.purchase-image {
    position: relative;
    width: 82px;
    height: 82px;
    overflow: hidden;
    border-radius: 15px;
    background: #eaf2ff;
}

.purchase-image img {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.purchase-image .image-fallback {
    position: absolute;
    inset: 0;
    display: none;
    place-items: center;
    color: #1769e0;
}

.purchase-image .image-fallback .purchase-svg {
    width: 30px;
    height: 30px;
}

.purchase-image.empty img {
    display: none;
}

.purchase-image.empty .image-fallback {
    display: grid;
}

.food-info {
    min-width: 0;
    padding: 16px 0;
}

.order-reference {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 5px;
}

.invoice-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 4px 8px;
    border-radius: 7px;
    color: #155db6;
    background: #e7f1ff;
    font-size: 11px;
    font-weight: 800;
}

.invoice-badge .purchase-svg {
    width: 13px;
    height: 13px;
}

.order-date {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    overflow: hidden;
    color: #98a2b3;
    font-size: 11px;
    white-space: nowrap;
    text-overflow: ellipsis;
}

.order-date .purchase-svg {
    width: 13px;
    height: 13px;
}

.food-info h3 {
    overflow: hidden;
    margin: 0;
    color: #172033;
    font-size: 17px;
    font-weight: 800;
    white-space: nowrap;
    text-overflow: ellipsis;
}

.seller-name {
    display: flex;
    align-items: center;
    gap: 5px;
    overflow: hidden;
    margin: 4px 0 8px;
    color: #667085;
    font-size: 12px;
    white-space: nowrap;
    text-overflow: ellipsis;
}

.seller-name .purchase-svg {
    width: 13px;
    height: 13px;
    flex: 0 0 13px;
}

.state-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 9px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 800;
}

.state-pill .purchase-svg {
    width: 13px;
    height: 13px;
}

.state-pill.confirm {
    color: #8a6100;
    background: #fff3cd;
}

.state-pill.waiting {
    color: #8a6100;
    background: #fff3cd;
}

.state-pill.accepted {
    color: #075d82;
    background: #dff4ff;
}

.state-pill.preparing {
    color: #164bb5;
    background: #e8f0ff;
}

.state-pill.completed {
    color: #166534;
    background: #dcfce7;
}

.state-pill.cancelled {
    color: #b42318;
    background: #fee2e2;
}

.state-pill.processing {
    color: #475467;
    background: #eaecf0;
}

.saved-feedback {
    display: flex;
    align-items: flex-start;
    gap: 6px;
    max-width: 100%;
    margin-top: 10px;
    color: #475467;
    font-size: 11px;
    line-height: 1.4;
}

.saved-feedback .purchase-svg {
    width: 13px;
    height: 13px;
    flex: 0 0 13px;
    margin-top: 1px;
    color: #f59e0b;
}

.saved-feedback span {
    overflow: hidden;
    display: -webkit-box;
    -webkit-box-orient: vertical;
}

.order-numbers {
    display: grid;
    gap: 9px;
}

.number-box {
    padding: 9px 10px;
    border: 1px solid #e4eaf2;
    border-radius: 10px;
    background: #fbfcfe;
}

.number-box span {
    display: block;
    color: #667085;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: .04em;
    text-transform: uppercase;
}

.number-box strong {
    display: block;
    margin-top: 3px;
    color: #172033;
    font-size: 14px;
    font-weight: 800;
    white-space: nowrap;
}

.purchase-actions {
    display: grid;
    gap: 7px;
    padding-right: 18px;
}

.purchase-actions .btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 7px 8px;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 800;
    white-space: nowrap;
}

.purchase-actions .purchase-svg {
    width: 14px;
    height: 14px;
}

.feedback-btn {
    color: #5e3dae;
    border-color: #bfaeff;
}

.feedback-btn:hover {
    color: #fff;
    border-color: #6d43cd;
    background: #6d43cd;
}

.history-empty {
    display: grid;
    min-height: 310px;
    place-items: center;
    padding: 34px 24px;
    border: 1px dashed #c9d3e0;
    border-radius: 18px;
    background: #fff;
    text-align: center;
}

.history-empty .empty-icon {
    width: 53px;
    height: 53px;
    color: #1769e0;
}

.history-empty h2 {
    margin: 14px 0 7px;
    color: #172033;
    font-size: 24px;
    font-weight: 800;
}

.history-empty p {
    margin: 0;
    color: #667085;
}

.history-empty .btn {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    margin-top: 17px;
    font-weight: 800;
}

.feedback-modal .modal-content,
.delete-modal .modal-content {
    overflow: hidden;
    border: 0;
    border-radius: 17px;
    box-shadow: 0 18px 55px rgba(16, 24, 40, .25);
}

.feedback-modal-head {
    padding: 21px 23px;
    color: #fff;
    background: linear-gradient(130deg, #1769e0, #7041c8);
}

.feedback-modal-head h5 {
    display: flex;
    align-items: center;
    gap: 8px;
    margin: 0;
    font-weight: 800;
}

.feedback-modal-head h5 .purchase-svg {
    width: 19px;
    height: 19px;
}

.feedback-modal-head p {
    overflow: hidden;
    margin: 5px 0 0;
    color: rgba(255, 255, 255, .84);
    font-size: 12px;
    white-space: nowrap;
    text-overflow: ellipsis;
}

.feedback-modal .modal-body {
    padding: 23px;
}

.feedback-modal .modal-footer {
    padding: 0 23px 23px;
    border: 0;
}

.feedback-choice-input {
    position: absolute;
    opacity: 0;
    pointer-events: none;
}

.feedback-choice {
    display: flex;
    align-items: center;
    gap: 8px;
    flex: 1 1 120px;
    padding: 12px;
    border: 1px solid #dce4ee;
    border-radius: 10px;
    color: #475467;
    background: #fff;
    cursor: pointer;
    font-size: 13px;
    font-weight: 800;
    transition: .18s;
}

.feedback-choice .purchase-svg {
    width: 18px;
    height: 18px;
    color: #9aa4b2;
}

.feedback-choice-input:checked+.feedback-choice {
    border-color: #2d77e5;
    color: #155db6;
    background: #eef6ff;
    box-shadow: 0 0 0 3px rgba(45, 119, 229, .11);
}

.feedback-choice-input:checked+.feedback-choice .purchase-svg {
    color: #f59e0b;
}

.feedback-modal textarea {
    border-color: #d8e0ea;
    border-radius: 10px;
    resize: vertical;
    box-shadow: none;
}

.feedback-modal textarea:focus {
    border-color: #3b82f6;
    box-shadow: 0 0 0 .22rem rgba(59, 130, 246, .12);
}

.feedback-modal .btn,
.delete-modal .btn {
    border-radius: 8px;
    font-weight: 800;
}

.delete-modal-icon {
    display: grid;
    width: 57px;
    height: 57px;
    place-items: center;
    margin: 6px auto 15px;
    border-radius: 50%;
    color: #c01f30;
    background: #fee4e2;
}

.delete-modal-icon .purchase-svg {
    width: 27px;
    height: 27px;
}

.delete-modal .modal-body {
    padding: 26px 25px 10px;
    text-align: center;
}

.delete-modal .modal-footer {
    justify-content: center;
    padding: 15px 25px 25px;
    border: 0;
}

.page-toast {
    position: fixed;
    right: 19px;
    bottom: 21px;
    z-index: 1085;
    display: flex;
    align-items: flex-start;
    gap: 10px;
    width: min(390px, calc(100vw - 38px));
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

.page-toast .purchase-svg {
    width: 19px;
    height: 19px;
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

@media(max-width:1050px) {
    .summary-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .purchase-card {
        grid-template-columns: 5px 76px minmax(220px, 1.4fr) minmax(130px, .72fr) 126px;
        gap: 14px;
    }

    .purchase-image {
        width: 76px;
        height: 76px;
    }

    .purchase-actions {
        padding-right: 14px;
    }
}

@media(max-width:760px) {
    .purchasing-page {
        padding: 20px 12px 42px;
    }

    .purchase-hero-content {
        align-items: flex-start;
    }

    .hero-icon {
        display: none;
    }

    .summary-grid {
        gap: 10px;
    }

    .summary-card {
        padding: 13px;
    }

    .summary-card strong {
        font-size: 16px;
    }

    .history-heading {
        align-items: flex-start;
        flex-direction: column;
        margin-top: 25px;
    }

    .purchase-card {
        grid-template-columns: 5px 68px minmax(0, 1fr);
        gap: 12px;
    }

    .purchase-image {
        width: 68px;
        height: 75px;
    }

    .food-info {
        padding: 15px 0 8px;
    }

    .order-numbers {
        grid-column: 2 / 4;
        grid-template-columns: repeat(2, 1fr);
        padding-bottom: 2px;
    }

    .purchase-actions {
        grid-column: 2 / 4;
        grid-template-columns: repeat(3, 1fr);
        padding: 0 0 16px;
    }

    .purchase-actions .btn {
        padding: 8px 4px;
        font-size: 11px;
    }
}

@media(max-width:430px) {
    .summary-grid {
        grid-template-columns: 1fr;
    }

    .purchase-actions {
        grid-template-columns: 1fr;
    }

    .purchase-actions .btn {
        padding: 9px;
    }
}
</style>

<!-- Self-contained native SVG icon sprite: page icons remain visible without icon-font/CDN loading. -->
<svg class="purchase-icon-sprite" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
    <defs>
        <symbol id="purchase-icon-bag" viewBox="0 0 24 24">
            <path d="M5 8h14l-1 13H6z" />
            <path d="M9 9V6a3 3 0 0 1 6 0v3" />
            <path d="M9.5 15.5c1.5 1.4 3.5 1.4 5 0" />
        </symbol>
        <symbol id="purchase-icon-receipt" viewBox="0 0 24 24">
            <path d="M6 3h12v18l-3-2-3 2-3-2-3 2z" />
            <path d="M9 8h6M9 12h6M9 16h4" />
        </symbol>
        <symbol id="purchase-icon-search" viewBox="0 0 24 24">
            <circle cx="11" cy="11" r="6" />
            <path d="m16 16 5 5" />
        </symbol>
        <symbol id="purchase-icon-cash" viewBox="0 0 24 24">
            <rect x="3" y="6" width="18" height="12" rx="2" />
            <circle cx="12" cy="12" r="2.5" />
            <path d="M7 10h.01M17 14h.01" />
        </symbol>
        <symbol id="purchase-icon-check" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="9" />
            <path d="m8 12 2.5 2.5L16 9" />
        </symbol>
        <symbol id="purchase-icon-chat" viewBox="0 0 24 24">
            <path d="M4 5h16v11H9l-5 4z" />
            <path d="M8 10h8M8 13h5" />
        </symbol>
        <symbol id="purchase-icon-shop" viewBox="0 0 24 24">
            <path d="M3 10h18v10H3z" />
            <path
                d="M2 10 4 4h16l2 6M8 21v-6h8v6M3 10c0 1.1.9 2 2 2s2-.9 2-2c0 1.1.9 2 2 2s2-.9 2-2c0 1.1.9 2 2 2s2-.9 2-2c0 1.1.9 2 2 2s2-.9 2-2" />
        </symbol>
        <symbol id="purchase-icon-clock" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="9" />
            <path d="M12 7v5l3 2" />
        </symbol>
        <symbol id="purchase-icon-box" viewBox="0 0 24 24">
            <path d="m3 7 9-4 9 4-9 4zM3 7v10l9 4 9-4V7M12 11v10" />
            <path d="m8 5 9 4" />
        </symbol>
        <symbol id="purchase-icon-trash" viewBox="0 0 24 24">
            <path d="M4 7h16M9 7V4h6v3M6 7l1 14h10l1-14M10 11v6M14 11v6" />
        </symbol>
        <symbol id="purchase-icon-thumb-up" viewBox="0 0 24 24">
            <path
                d="M7 10v10H4V10zM7 20h9.2a2 2 0 0 0 1.9-1.35l1.3-4A2.5 2.5 0 0 0 17 11h-3l.7-3.5A2.1 2.1 0 0 0 12.6 5L7 10z" />
        </symbol>
        <symbol id="purchase-icon-minus" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="9" />
            <path d="M8 12h8" />
        </symbol>
        <symbol id="purchase-icon-thumb-down" viewBox="0 0 24 24">
            <path
                d="M7 14V4H4v10zM7 4h9.2a2 2 0 0 1 1.9 1.35l1.3 4A2.5 2.5 0 0 1 17 13h-3l.7 3.5a2.1 2.1 0 0 1-2.1 2.5L7 14z" />
        </symbol>
        <symbol id="purchase-icon-warning" viewBox="0 0 24 24">
            <path d="M12 3 2.8 20h18.4z" />
            <path d="M12 9v4M12 17h.01" />
        </symbol>
        <symbol id="purchase-icon-info" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="9" />
            <path d="M12 11v5M12 8h.01" />
        </symbol>
        <symbol id="purchase-icon-cancel" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="9" />
            <path d="m9 9 6 6m0-6-6 6" />
        </symbol>
        <symbol id="purchase-icon-flame" viewBox="0 0 24 24">
            <path
                d="M12 22c4 0 7-2.7 7-6.7 0-3.7-2.4-5.8-4.8-8.4.1 2.7-1.3 4-2.6 5.4C10.5 10.6 10 9.1 10.3 7 6.9 10.1 5 12.4 5 15.5 5 19.3 8 22 12 22z" />
            <path
                d="M12 21c1.7 0 3-1.1 3-2.8 0-1.5-1-2.4-2.1-3.5 0 1.1-.6 1.8-1.2 2.4-.5-.7-.7-1.4-.6-2.3-1.3 1.2-2.1 2.2-2.1 3.6C9 20 10.3 21 12 21z" />
        </symbol>
        <symbol id="purchase-icon-activity" viewBox="0 0 24 24">
            <path d="M3 12h4l2-5 4 10 2-5h6" />
        </symbol>
        <symbol id="purchase-icon-heart" viewBox="0 0 24 24">
            <path d="M20 9c0 6-8 11-8 11S4 15 4 9a4 4 0 0 1 7-2.5A4 4 0 0 1 20 9z" />
        </symbol>
        <symbol id="purchase-icon-edit" viewBox="0 0 24 24">
            <path d="m4 20 4.5-1 10-10a2.1 2.1 0 0 0-3-3l-10 10z" />
            <path d="m13.5 8.5 3 3" />
        </symbol>
    </defs>
</svg>

<main class="purchasing-page">
    <section class="purchase-hero">
        <div class="purchase-hero-content">
            <div>
                <span class="purchase-kicker"><?php echo purchaseIcon("bag"); ?> Customer account</span>
                <h1>Your Purchasing History</h1>
                <p>Review every food order, view invoices, track its status, and share feedback with your sellers.</p>
                <a href="home.php" class="btn browse-hero-btn"><?php echo purchaseIcon("search"); ?> Discover more
                    food</a>
            </div>
            <div class="hero-icon" aria-hidden="true"><?php echo purchaseIcon("receipt"); ?></div>
        </div>
    </section>

    <section class="summary-grid" aria-label="Purchase summary">
        <article class="summary-card">
            <div class="summary-icon orders"><?php echo purchaseIcon("receipt"); ?></div>
            <div><span>Total orders</span><strong><?php echo number_format($summary["orders"]); ?></strong></div>
        </article>
        <article class="summary-card">
            <div class="summary-icon spent"><?php echo purchaseIcon("cash"); ?></div>
            <div><span>Total spent</span><strong>Rs. <?php echo purchaseMoney($summary["spent"]); ?></strong></div>
        </article>
        <article class="summary-card">
            <div class="summary-icon completed"><?php echo purchaseIcon("check"); ?></div>
            <div><span>Completed</span><strong><?php echo number_format($summary["completed"]); ?></strong></div>
        </article>
        <article class="summary-card">
            <div class="summary-icon feedback"><?php echo purchaseIcon("chat"); ?></div>
            <div><span>Feedback given</span><strong><?php echo number_format($summary["feedback"]); ?></strong></div>
        </article>
    </section>

    <div class="history-heading">
        <div>
            <h2><?php echo purchaseIcon("receipt"); ?> Your orders</h2>
            <p>Newest orders appear first. Only you can access or delete these records.</p>
        </div>
        <span class="history-count"><?php echo purchaseIcon("bag"); ?><?php echo number_format($summary["orders"]); ?>
            order<?php echo $summary["orders"] === 1 ? "" : "s"; ?></span>
    </div>

    <?php if (empty($orders)) { ?>
    <section class="history-empty">
        <div>
            <?php echo purchaseIcon("bag", "empty-icon"); ?>
            <h2>No purchases yet</h2>
            <p>Completed food orders will appear here after you place them.</p>
            <a href="home.php" class="btn btn-primary"><?php echo purchaseIcon("search"); ?> Browse Food</a>
        </div>
    </section>
    <?php } else { ?>
    <section class="purchase-list">
        <?php foreach ($orders as $order) {
                $invoice = $order["invoice"];
                $invoiceId = (int)($invoice["invoice_id"] ?? 0);
                $foodId = (int)$order["food_id"];
                $orderId = (string)($invoice["order_id"] ?? "");
                $savedFeedback = $order["feedback"];
                $feedbackType = (int)($savedFeedback["type"] ?? 0);
                $feedbackText = (string)($savedFeedback["feed"] ?? "");
                $feedbackButtonLabel = $savedFeedback ? "Update Feedback" : "Save Feedback";
            ?>
        <article class="purchase-card" id="purchase-<?php echo $invoiceId; ?>">
            <div class="order-rail <?php echo purchaseH($order["status_class"]); ?>"></div>
            <div class="purchase-image<?php echo empty($order["image"]) ? " empty" : ""; ?>">
                <?php if (!empty($order["image"])) { ?><img src="<?php echo purchaseH($order["image"]); ?>"
                    alt="<?php echo purchaseH($order["title"]); ?>"
                    onerror="this.parentElement.classList.add('empty');"><?php } ?>
                <span class="image-fallback"><?php echo purchaseIcon("bag"); ?></span>
            </div>
            <div class="food-info">
                <div class="order-reference">
                    <span class="invoice-badge"><?php echo purchaseIcon("receipt"); ?>#<?php echo $invoiceId; ?></span>
                    <span
                        class="order-date"><?php echo purchaseIcon("clock"); ?><?php echo purchaseH(purchaseDate($invoice["date"] ?? "")); ?></span>
                </div>
                <h3 title="<?php echo purchaseH($order["title"]); ?>"><?php echo purchaseH($order["title"]); ?></h3>
                <p class="seller-name"><?php echo purchaseIcon("shop"); ?> Seller:
                    <?php echo purchaseH($order["seller"]); ?></p>
                <span
                    class="state-pill <?php echo purchaseH($order["status_class"]); ?>"><?php echo purchaseIcon($order["status_icon"]); ?><?php echo purchaseH($order["status_text"]); ?></span>
                <?php if ($savedFeedback) { ?>
                <div class="saved-feedback" title="<?php echo purchaseH($feedbackText); ?>">
                    <?php echo purchaseIcon("chat"); ?><span>Your feedback:
                        <strong><?php echo purchaseH(purchaseFeedbackName($feedbackType)); ?></strong> —
                        <?php echo purchaseH($feedbackText); ?></span></div>
                <?php } ?>
            </div>
            <div class="order-numbers">
                <div class="number-box"><span>Quantity</span><strong><?php echo max(1, (int)($invoice["qty"] ?? 1)); ?>
                        item<?php echo (int)($invoice["qty"] ?? 1) === 1 ? "" : "s"; ?></strong></div>
                <div class="number-box"><span>Order total</span><strong>Rs.
                        <?php echo purchaseMoney($invoice["total"] ?? 0); ?></strong></div>
            </div>
            <div class="purchase-actions">
                <a class="btn btn-outline-primary"
                    href="invoice.php?id=<?php echo rawurlencode($orderId); ?>"><?php echo purchaseIcon("receipt"); ?>
                    Invoice</a>
                <?php if ($foodId > 0) { ?><button type="button" class="btn feedback-btn" data-bs-toggle="modal"
                    data-bs-target="#feedbackModal<?php echo $invoiceId; ?>"><?php echo purchaseIcon("chat"); ?>
                    <?php echo $savedFeedback ? "Edit Feedback" : "Give Feedback"; ?></button><?php } ?>
                <button type="button" class="btn btn-outline-danger"
                    onclick="askDeleteInvoice(<?php echo $invoiceId; ?>)"><?php echo purchaseIcon("trash"); ?>
                    Delete</button>
            </div>
        </article>

        <?php if ($foodId > 0) { ?>
        <div class="modal fade feedback-modal" id="feedbackModal<?php echo $invoiceId; ?>" tabindex="-1"
            aria-labelledby="feedbackTitle<?php echo $invoiceId; ?>" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form class="modal-content"
                    onsubmit="savePurchaseFeedback(event, <?php echo $foodId; ?>, <?php echo $invoiceId; ?>)">
                    <div class="feedback-modal-head">
                        <h5 id="feedbackTitle<?php echo $invoiceId; ?>"><?php echo purchaseIcon("heart"); ?> Share your
                            feedback</h5>
                        <p><?php echo purchaseH($order["title"]); ?></p>
                    </div>
                    <div class="modal-body">
                        <p class="small text-muted mb-3">How was this food order? Your feedback helps sellers improve.
                        </p>
                        <div class="d-flex flex-wrap gap-2 mb-3">
                            <input class="feedback-choice-input" type="radio" id="feedbackGood<?php echo $invoiceId; ?>"
                                name="feedback_type_<?php echo $invoiceId; ?>" value="1"
                                <?php echo $feedbackType === 1 ? "checked" : ""; ?> required>
                            <label class="feedback-choice"
                                for="feedbackGood<?php echo $invoiceId; ?>"><?php echo purchaseIcon("thumb-up"); ?>
                                Good</label>
                            <input class="feedback-choice-input" type="radio"
                                id="feedbackAverage<?php echo $invoiceId; ?>"
                                name="feedback_type_<?php echo $invoiceId; ?>" value="2"
                                <?php echo $feedbackType === 2 ? "checked" : ""; ?>>
                            <label class="feedback-choice"
                                for="feedbackAverage<?php echo $invoiceId; ?>"><?php echo purchaseIcon("minus"); ?>
                                Average</label>
                            <input class="feedback-choice-input" type="radio" id="feedbackBad<?php echo $invoiceId; ?>"
                                name="feedback_type_<?php echo $invoiceId; ?>" value="3"
                                <?php echo $feedbackType === 3 ? "checked" : ""; ?>>
                            <label class="feedback-choice"
                                for="feedbackBad<?php echo $invoiceId; ?>"><?php echo purchaseIcon("thumb-down"); ?>
                                Bad</label>
                        </div>
                        <label class="form-label fw-bold small" for="feedbackText<?php echo $invoiceId; ?>">Your
                            comment</label>
                        <textarea id="feedbackText<?php echo $invoiceId; ?>" class="form-control" rows="4"
                            maxlength="500" placeholder="Tell the seller about your experience..."
                            required><?php echo purchaseH($feedbackText); ?></textarea>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-light"
                            data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary"
                            data-normal-label="<?php echo purchaseH($feedbackButtonLabel); ?>"><?php echo purchaseIcon("check", "button-icon"); ?>
                            <?php echo $feedbackButtonLabel; ?></button></div>
                </form>
            </div>
        </div>
        <?php } ?>
        <?php } ?>
    </section>
    <?php } ?>
</main>

<div class="modal fade delete-modal" id="deleteOrderModal" tabindex="-1" aria-labelledby="deleteOrderTitle"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-body">
                <div class="delete-modal-icon"><?php echo purchaseIcon("trash"); ?></div>
                <h5 id="deleteOrderTitle" class="fw-bold">Delete this order?</h5>
                <p class="mb-0 text-muted small">This removes the selected invoice from your purchasing history. This
                    action cannot be undone.</p>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Keep
                    order</button><button type="button" id="confirmDeleteBtn"
                    class="btn btn-danger"><?php echo purchaseIcon("trash", "button-icon"); ?> Delete order</button>
            </div>
        </div>
    </div>
</div>

<div id="pageToast" class="page-toast" role="status" aria-live="polite">
    <?php echo purchaseIcon("check", "toast-icon"); ?><div><strong id="toastTitle">Success</strong><span
            id="toastMessage"></span></div>
</div>

<script>
(function() {
    "use strict";
    var pendingInvoiceId = null;
    var deleteModal = null;
    var toastTimer;

    function nativeIcon(name, className) {
        return '<svg class="purchase-svg ' + (className || '') +
            '" viewBox="0 0 24 24" aria-hidden="true"><use href="#purchase-icon-' + name + '"></use></svg>';
    }

    function setToastIcon(name) {
        var icon = document.querySelector("#pageToast .toast-icon");
        if (icon) {
            icon.innerHTML = '<use href="#purchase-icon-' + name + '"></use>';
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
        }, 4600);
    }

    function removeInvoice(invoiceId) {
        var deleteButton = document.getElementById("confirmDeleteBtn");
        if (deleteButton) {
            deleteButton.disabled = true;
            deleteButton.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Deleting...';
        }

        fetch("deleteInvoiceProcess.php", {
                method: "POST",
                headers: {
                    "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8"
                },
                body: "id=" + encodeURIComponent(invoiceId)
            })
            .then(function(response) {
                return response.text();
            })
            .then(function(text) {
                if (text.trim().toLowerCase() !== "success") {
                    throw new Error(text || "Could not delete this invoice.");
                }

                if (deleteModal) {
                    deleteModal.hide();
                }
                var card = document.getElementById("purchase-" + invoiceId);
                var feedbackModal = document.getElementById("feedbackModal" + invoiceId);
                if (card) {
                    card.remove();
                }
                if (feedbackModal) {
                    feedbackModal.remove();
                }
                showToast("success", "Order removed", "The invoice was removed from your purchasing history.");

                /* Refresh summary totals and the empty state after the short success message. */
                window.setTimeout(function() {
                    window.location.reload();
                }, 750);
            })
            .catch(function(error) {
                showToast("error", "Could not delete order", error.message || "Please try again.");
            })
            .finally(function() {
                if (deleteButton) {
                    deleteButton.disabled = false;
                    deleteButton.innerHTML = nativeIcon("trash", "button-icon") + " Delete order";
                }
            });
    }

    window.addEventListener("DOMContentLoaded", function() {
        var modalElement = document.getElementById("deleteOrderModal");
        if (window.bootstrap && window.bootstrap.Modal) {
            deleteModal = new window.bootstrap.Modal(modalElement);
        }

        /* Defined after footer scripts load, so old script.js copies cannot override these functions. */
        window.askDeleteInvoice = function(invoiceId) {
            pendingInvoiceId = invoiceId;
            if (deleteModal) {
                deleteModal.show();
            } else if (window.confirm("Delete this invoice from your purchasing history?")) {
                removeInvoice(invoiceId);
            }
        };

        window.deleteInvoice = function(invoiceId) {
            removeInvoice(invoiceId);
        };

        window.savePurchaseFeedback = function(event, foodId, invoiceId) {
            event.preventDefault();
            var selected = document.querySelector('input[name="feedback_type_' + invoiceId +
                '"]:checked');
            var textArea = document.getElementById("feedbackText" + invoiceId);
            var feedback = textArea ? textArea.value.trim() : "";

            if (!selected || feedback === "") {
                showToast("error", "Feedback is incomplete",
                    "Select a rating and write your feedback first.");
                return;
            }

            var submitButton = event.submitter || event.target.querySelector('button[type="submit"]');
            var normalLabel = submitButton ? (submitButton.getAttribute("data-normal-label") ||
                "Save Feedback") : "Save Feedback";
            if (submitButton) {
                submitButton.disabled = true;
                submitButton.innerHTML =
                    '<span class="spinner-border spinner-border-sm me-1"></span> Saving...';
            }

            var form = new FormData();
            form.append("pid", foodId);
            form.append("t", selected.value);
            form.append("f", feedback);

            fetch("saveFeedbackProcess.php", {
                    method: "POST",
                    body: form
                })
                .then(function(response) {
                    return response.text();
                })
                .then(function(text) {
                    if (text.trim().toLowerCase() !== "success") {
                        throw new Error(text || "Could not save feedback.");
                    }
                    showToast("success", "Feedback saved",
                        "Thank you for sharing your food experience.");
                    window.setTimeout(function() {
                        window.location.reload();
                    }, 650);
                })
                .catch(function(error) {
                    showToast("error", "Could not save feedback", error.message ||
                        "Please try again.");
                    if (submitButton) {
                        submitButton.disabled = false;
                        submitButton.innerHTML = nativeIcon("check", "button-icon") + " " +
                            normalLabel;
                    }
                });
        };

        var confirmButton = document.getElementById("confirmDeleteBtn");
        if (confirmButton) {
            confirmButton.addEventListener("click", function() {
                if (pendingInvoiceId !== null) {
                    removeInvoice(pendingInvoiceId);
                }
            });
        }
    });
}());
</script>

<?php include "footer.php"; ?>