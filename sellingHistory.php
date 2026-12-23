<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "connection.php";
Database::setUpConnection();
$conn = Database::$connection;

function sellingH($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

/* Native SVG icons: these render even if an icon-font CDN does not load. */
function sellingIcon($name, $class = "")
{
    $allowed = array(
        "shop", "chart", "receipt", "cash", "check", "clock", "filter", "warning",
        "hash", "calendar", "clipboard", "bag", "user", "box", "activity", "edit",
        "left", "right", "cancel", "truck", "send", "info", "search", "reset"
    );
    $name = in_array($name, $allowed, true) ? $name : "info";
    $class = trim("sell-svg " . $class);

    return '<svg class="' . sellingH($class) . '" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><use href="#sell-icon-' . $name . '"></use></svg>';
}

function sellingMoney($value)
{
    return number_format((float)$value, 2);
}

function sellingValidDate($value)
{
    $value = trim((string)$value);
    if ($value === "") {
        return "";
    }

    $date = DateTime::createFromFormat("Y-m-d", $value);
    return ($date && $date->format("Y-m-d") === $value) ? $value : "";
}

function sellingStatus($status)
{
    /* Existing project status values: 0 to 4. 5 is supported as Cancelled too. */
    $map = array(
        "0" => array("Confirm Order", "confirm", "check"),
        "1" => array("Packing", "packing", "box"),
        "2" => array("Dispatch", "dispatch", "send"),
        "3" => array("Shipping", "shipping", "truck"),
        "4" => array("Delivered", "delivered", "check"),
        "5" => array("Cancelled", "cancelled", "cancel")
    );

    return $map[(string)$status] ?? array("Processing", "processing", "clock");
}

function sellingPageLink($page, $invoiceFilter, $fromDate, $toDate)
{
    $parameters = array("page" => max(1, (int)$page));
    if ($invoiceFilter !== "") {
        $parameters["invoice"] = $invoiceFilter;
    }
    if ($fromDate !== "") {
        $parameters["from"] = $fromDate;
    }
    if ($toDate !== "") {
        $parameters["to"] = $toDate;
    }
    return "sellingHistory.php?" . http_build_query($parameters);
}

if (!isset($_SESSION["u"]["email"])) {
    header("Location: signin.php");
    exit();
}

$sellerEmail = trim((string)$_SESSION["u"]["email"]);
if (!filter_var($sellerEmail, FILTER_VALIDATE_EMAIL)) {
    header("Location: signin.php");
    exit();
}
$safeSellerEmail = $conn->real_escape_string($sellerEmail);

$invoiceFilter = trim((string)($_GET["invoice"] ?? ""));
if ($invoiceFilter !== "" && !ctype_digit($invoiceFilter)) {
    $invoiceFilter = "";
}
$fromDate = sellingValidDate($_GET["from"] ?? "");
$toDate = sellingValidDate($_GET["to"] ?? "");
$dateWarning = "";
if ($fromDate !== "" && $toDate !== "" && $fromDate > $toDate) {
    $dateWarning = "The From Date cannot be after the To Date. Date filtering was ignored.";
    $fromDate = "";
    $toDate = "";
}

$page = filter_var($_GET["page"] ?? 1, FILTER_VALIDATE_INT);
$page = ($page === false || $page < 1) ? 1 : (int)$page;
$resultsPerPage = 10;

$where = array("f.`user_email`='" . $safeSellerEmail . "'");
if ($invoiceFilter !== "") {
    $where[] = "i.`invoice_id`='" . (int)$invoiceFilter . "'";
}
if ($fromDate !== "") {
    $where[] = "DATE(i.`date`) >= '" . $fromDate . "'";
}
if ($toDate !== "") {
    $where[] = "DATE(i.`date`) <= '" . $toDate . "'";
}

$fromSql = " FROM `invoice` i " .
    "INNER JOIN `food` f ON i.`food_id`=f.`id` " .
    "LEFT JOIN `user` buyer ON i.`user_email`=buyer.`email` ";
$whereSql = " WHERE " . implode(" AND ", $where);

$summary = array("orders" => 0, "revenue" => 0, "delivered" => 0, "active" => 0);
$summaryRs = $conn->query(
    "SELECT COUNT(i.`invoice_id`) AS orders, " .
        "COALESCE(SUM(i.`total`), 0) AS revenue, " .
        "COALESCE(SUM(CASE WHEN i.`status`='4' THEN 1 ELSE 0 END), 0) AS delivered, " .
        "COALESCE(SUM(CASE WHEN i.`status` IN ('0','1','2','3') THEN 1 ELSE 0 END), 0) AS active " .
        $fromSql . $whereSql
);
if ($summaryRs && $summaryRs->num_rows > 0) {
    $summary = $summaryRs->fetch_assoc();
}

$totalOrders = (int)($summary["orders"] ?? 0);
$totalPages = max(1, (int)ceil($totalOrders / $resultsPerPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $resultsPerPage;

$orderRs = $conn->query(
    "SELECT i.*, f.`title` AS product_title, " .
        "buyer.`first_name` AS buyer_first_name, buyer.`last_name` AS buyer_last_name " .
        $fromSql . $whereSql .
        " ORDER BY i.`date` DESC, i.`invoice_id` DESC " .
        " LIMIT " . $resultsPerPage . " OFFSET " . $offset
);

include "header.php";
?>

<style>
:root {
    --sell-ink: #172033;
    --sell-muted: #667085;
    --sell-line: #e4e9f0;
    --sell-blue: #087cf0;
    --sell-deep: #1754ab;
    --sell-bg: #f5f7fb;
}

body {
    background: var(--sell-bg);
}

.selling-icon-sprite {
    position: absolute;
    width: 0;
    height: 0;
    overflow: hidden;
}

.sell-svg {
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

.selling-page {
    max-width: 1320px;
    margin: 0 auto;
    padding: 34px 18px 66px;
}

.selling-hero {
    position: relative;
    overflow: hidden;
    margin-top: 4px;
    padding: clamp(25px, 4vw, 39px);
    border-radius: 22px;
    color: #fff;
    background: linear-gradient(118deg, #15335f, #146ec9 53%, #643bb9);
    box-shadow: 0 16px 38px rgba(29, 87, 174, .22);
}

.selling-hero:before,
.selling-hero:after {
    position: absolute;
    border-radius: 50%;
    content: "";
    pointer-events: none;
}

.selling-hero:before {
    width: 350px;
    height: 350px;
    top: -245px;
    right: -76px;
    border: 38px solid rgba(255, 255, 255, .1);
}

.selling-hero:after {
    width: 160px;
    height: 160px;
    right: 210px;
    bottom: -115px;
    background: rgba(255, 255, 255, .07);
}

.selling-hero-content {
    position: relative;
    z-index: 1;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 24px;
}

.hero-kicker {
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

.hero-kicker .sell-svg {
    width: 14px;
    height: 14px;
}

.selling-hero h1 {
    margin: 0;
    font-size: clamp(28px, 4vw, 42px);
    font-weight: 800;
    letter-spacing: -1.2px;
}

.selling-hero p {
    max-width: 650px;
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

.hero-icon .sell-svg {
    width: 42px;
    height: 42px;
}

.metric-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
    margin: 22px 0;
}

.metric-card {
    display: flex;
    align-items: center;
    gap: 13px;
    padding: 17px;
    border: 1px solid var(--sell-line);
    border-radius: 15px;
    background: #fff;
    box-shadow: 0 7px 17px rgba(16, 24, 40, .045);
}

.metric-icon {
    display: grid;
    width: 43px;
    height: 43px;
    flex: 0 0 43px;
    place-items: center;
    border-radius: 12px;
}

.metric-icon .sell-svg {
    width: 20px;
    height: 20px;
}

.metric-icon.orders {
    color: #1769e0;
    background: #e8f1ff;
}

.metric-icon.revenue {
    color: #087443;
    background: #dcfae6;
}

.metric-icon.delivered {
    color: #6632b8;
    background: #efe7ff;
}

.metric-icon.active {
    color: #ad6800;
    background: #fff3cf;
}

.metric-card span {
    display: block;
    color: #667085;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: .03em;
    text-transform: uppercase;
}

.metric-card strong {
    display: block;
    overflow: hidden;
    margin-top: 3px;
    color: var(--sell-ink);
    font-size: 19px;
    font-weight: 800;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.filter-panel,
.orders-panel {
    border: 1px solid var(--sell-line);
    border-radius: 18px;
    background: #fff;
    box-shadow: 0 10px 25px rgba(16, 24, 40, .055);
}

.filter-panel {
    padding: 23px;
}

.panel-heading {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 18px;
}

.heading-with-icon {
    display: flex;
    align-items: center;
    gap: 9px;
    margin: 0;
    color: var(--sell-ink);
    font-size: 20px;
    font-weight: 800;
}

.heading-with-icon .sell-svg {
    color: var(--sell-blue);
    width: 20px;
    height: 20px;
}

.panel-heading p {
    margin: 4px 0 0;
    color: var(--sell-muted);
    font-size: 12px;
}

.filter-icon {
    display: grid;
    width: 35px;
    height: 35px;
    place-items: center;
    border-radius: 10px;
    color: var(--sell-blue);
    background: #e9f3ff;
}

.filter-icon .sell-svg {
    width: 18px;
    height: 18px;
}

.filter-panel .form-label {
    margin-bottom: 7px;
    color: #344054;
    font-size: 12px;
    font-weight: 800;
}

.filter-label-icon {
    width: 13px;
    height: 13px;
    margin-right: 4px;
    color: #3b78ce;
}

.filter-input {
    position: relative;
    display: block;
}

.filter-input>.sell-svg {
    position: absolute;
    z-index: 2;
    top: 50%;
    left: 13px;
    width: 14px;
    height: 14px;
    color: #6993c9;
    pointer-events: none;
    transform: translateY(-50%);
}

.filter-panel .form-control {
    min-height: 45px;
    padding-left: 38px;
    border: 1px solid #d9e1eb;
    border-radius: 10px;
    box-shadow: none;
}

.filter-panel .form-control:focus {
    border-color: #3b82f6;
    box-shadow: 0 0 0 .22rem rgba(59, 130, 246, .12);
}

.filter-btn,
.clear-filter {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    min-height: 45px;
    border-radius: 10px;
    font-weight: 800;
}

.filter-btn .sell-svg,
.clear-filter .sell-svg {
    width: 15px;
    height: 15px;
}

.clear-filter {
    color: #475467;
    border-color: #cbd5e1;
}

.orders-panel {
    margin-top: 21px;
    overflow: hidden;
}

.orders-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    padding: 22px 23px 17px;
    border-bottom: 1px solid var(--sell-line);
}

.orders-head p {
    margin: 4px 0 0;
    color: var(--sell-muted);
    font-size: 12px;
}

.result-pill {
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

.result-pill .sell-svg {
    width: 14px;
    height: 14px;
}

.history-table {
    min-width: 930px;
    margin: 0;
}

.history-table thead th {
    padding: 14px 16px;
    border: 0;
    color: #667085;
    background: #fbfcfe;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: .05em;
    text-transform: uppercase;
    white-space: nowrap;
}

.table-heading-icon {
    width: 12px;
    height: 12px;
    margin-right: 4px;
    color: #7c9bc4;
}

.history-table tbody td {
    padding: 16px;
    border-color: #edf0f4;
    color: #344054;
    vertical-align: middle;
}

.history-table tbody tr {
    transition: background .18s;
}

.history-table tbody tr:hover {
    background: #fbfdff;
}

.invoice-number {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    color: #1769e0;
    font-weight: 800;
}

.invoice-number .sell-svg {
    width: 14px;
    height: 14px;
}

.product-cell {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 150px;
}

.product-mark {
    display: grid;
    width: 34px;
    height: 34px;
    flex: 0 0 34px;
    place-items: center;
    border-radius: 9px;
    color: #1769e0;
    background: #eaf2ff;
}

.product-mark .sell-svg {
    width: 17px;
    height: 17px;
}

.product-name {
    max-width: 205px;
    overflow: hidden;
    color: #172033;
    font-weight: 800;
    white-space: nowrap;
    text-overflow: ellipsis;
}

.buyer-cell {
    display: flex;
    align-items: center;
    gap: 9px;
    min-width: 155px;
}

.buyer-avatar {
    display: grid;
    width: 31px;
    height: 31px;
    flex: 0 0 31px;
    place-items: center;
    border-radius: 50%;
    color: #2a5e9f;
    background: #e6f1ff;
    font-size: 12px;
    font-weight: 800;
}

.buyer-name {
    max-width: 165px;
    overflow: hidden;
    color: #344054;
    font-weight: 700;
    white-space: nowrap;
    text-overflow: ellipsis;
}

.amount,
.date-text {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    color: #667085;
    font-size: 12px;
    white-space: nowrap;
}

.amount {
    color: #172033;
    font-size: inherit;
    font-weight: 800;
}

.date-text .sell-svg {
    width: 14px;
    height: 14px;
    color: #6b91c8;
}

.amount .sell-svg {
    width: 14px;
    height: 14px;
    color: #0c8b61;
}

.quantity-pill {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 5px 8px;
    border-radius: 8px;
    color: #475467;
    background: #f2f5f9;
    font-size: 12px;
    font-weight: 800;
    white-space: nowrap;
}

.quantity-pill .sell-svg {
    width: 14px;
    height: 14px;
    color: #8b5bd3;
}

.status-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 9px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 800;
    white-space: nowrap;
}

.status-badge .sell-svg {
    width: 13px;
    height: 13px;
}

.status-badge.confirm {
    color: #956800;
    background: #fff3c4;
}

.status-badge.packing {
    color: #145fab;
    background: #e6f1ff;
}

.status-badge.dispatch {
    color: #6631b7;
    background: #eee8ff;
}

.status-badge.shipping {
    color: #057a55;
    background: #dcfae6;
}

.status-badge.delivered {
    color: #087443;
    background: #ccf4dd;
}

.status-badge.cancelled {
    color: #b42318;
    background: #fee4e2;
}

.status-badge.processing {
    color: #475467;
    background: #eaecf0;
}

.status-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 800;
    white-space: nowrap;
}

.status-btn .sell-svg {
    width: 14px;
    height: 14px;
}

.empty-sales {
    display: grid;
    min-height: 270px;
    place-items: center;
    padding: 30px;
    color: #667085;
    text-align: center;
}

.empty-sales .empty-icon {
    width: 50px;
    height: 50px;
    color: #1769e0;
}

.empty-sales h3 {
    margin: 12px 0 6px;
    color: #172033;
    font-size: 21px;
    font-weight: 800;
}

.empty-sales p {
    margin: 0;
}

.pagination-wrap {
    display: flex;
    justify-content: center;
    padding: 21px;
    border-top: 1px solid var(--sell-line);
}

.pagination {
    margin: 0;
}

.pagination .page-link {
    display: grid;
    min-width: 40px;
    min-height: 38px;
    place-items: center;
    color: #1769e0;
    text-align: center;
    font-weight: 800;
}

.pagination .page-link .sell-svg {
    width: 15px;
    height: 15px;
}

.pagination .page-item.active .page-link {
    border-color: #1769e0;
    background: #1769e0;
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
    border: 1px solid #fecaca;
    border-radius: 12px;
    color: #b42318;
    background: #fff5f5;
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

.page-toast .sell-svg {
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

@media(max-width:991px) {
    .metric-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media(max-width:767px) {
    .selling-page {
        padding: 20px 12px 42px;
    }

    .selling-hero-content {
        align-items: flex-start;
    }

    .hero-icon {
        display: none;
    }

    .filter-panel {
        padding: 18px;
    }

    .orders-head {
        align-items: flex-start;
        flex-direction: column;
        padding: 18px;
    }

    .metric-grid {
        gap: 10px;
    }

    .metric-card {
        padding: 13px;
    }

    .metric-card strong {
        font-size: 16px;
    }

    .history-table {
        min-width: 835px;
    }
}

@media(max-width:420px) {
    .metric-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<!-- Self-contained native SVG icon sprite: no external icon font is needed for this page. -->
<svg class="selling-icon-sprite" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
    <defs>
        <symbol id="sell-icon-shop" viewBox="0 0 24 24">
            <path d="M3 10h18v10H3z" />
            <path
                d="M2 10 4 4h16l2 6M8 21v-6h8v6M3 10c0 1.1.9 2 2 2s2-.9 2-2c0 1.1.9 2 2 2s2-.9 2-2c0 1.1.9 2 2 2s2-.9 2-2c0 1.1.9 2 2 2s2-.9 2-2" />
        </symbol>
        <symbol id="sell-icon-chart" viewBox="0 0 24 24">
            <path d="M4 19V5M4 19h16M7 15l4-4 3 2 5-6" />
            <path d="m16 7 3-1v3" />
        </symbol>
        <symbol id="sell-icon-receipt" viewBox="0 0 24 24">
            <path d="M6 3h12v18l-3-2-3 2-3-2-3 2z" />
            <path d="M9 8h6M9 12h6M9 16h4" />
        </symbol>
        <symbol id="sell-icon-cash" viewBox="0 0 24 24">
            <rect x="3" y="6" width="18" height="12" rx="2" />
            <circle cx="12" cy="12" r="2.5" />
            <path d="M7 10h.01M17 14h.01" />
        </symbol>
        <symbol id="sell-icon-check" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="9" />
            <path d="m8 12 2.5 2.5L16 9" />
        </symbol>
        <symbol id="sell-icon-clock" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="9" />
            <path d="M12 7v5l3 2" />
        </symbol>
        <symbol id="sell-icon-filter" viewBox="0 0 24 24">
            <path d="M3 5h18l-7 8v5l-4 2v-7z" />
        </symbol>
        <symbol id="sell-icon-warning" viewBox="0 0 24 24">
            <path d="M12 3 2.8 20h18.4z" />
            <path d="M12 9v4M12 17h.01" />
        </symbol>
        <symbol id="sell-icon-hash" viewBox="0 0 24 24">
            <path d="m9 3-2 18M17 3l-2 18M4 9h16M3 15h16" />
        </symbol>
        <symbol id="sell-icon-calendar" viewBox="0 0 24 24">
            <rect x="3" y="5" width="18" height="16" rx="2" />
            <path d="M7 3v4M17 3v4M3 10h18" />
            <path d="M8 14h.01M12 14h.01M16 14h.01M8 17h.01M12 17h.01" />
        </symbol>
        <symbol id="sell-icon-clipboard" viewBox="0 0 24 24">
            <rect x="5" y="4" width="14" height="17" rx="2" />
            <path d="M9 4V3h6v1M8 10h8M8 14h5" />
            <path d="m14 17 1.5 1.5L19 15" />
        </symbol>
        <symbol id="sell-icon-bag" viewBox="0 0 24 24">
            <path d="M5 8h14l-1 13H6z" />
            <path d="M9 9V6a3 3 0 0 1 6 0v3" />
            <path d="M9.5 15.5c1.5 1.4 3.5 1.4 5 0" />
        </symbol>
        <symbol id="sell-icon-user" viewBox="0 0 24 24">
            <circle cx="12" cy="8" r="3.5" />
            <path d="M5 21c.5-4 3-6 7-6s6.5 2 7 6" />
        </symbol>
        <symbol id="sell-icon-box" viewBox="0 0 24 24">
            <path d="m3 7 9-4 9 4-9 4zM3 7v10l9 4 9-4V7M12 11v10" />
            <path d="m8 5 9 4" />
        </symbol>
        <symbol id="sell-icon-activity" viewBox="0 0 24 24">
            <path d="M3 12h4l2-5 4 10 2-5h6" />
        </symbol>
        <symbol id="sell-icon-edit" viewBox="0 0 24 24">
            <path d="m4 20 4.5-1 10-10a2.1 2.1 0 0 0-3-3l-10 10z" />
            <path d="m13.5 8.5 3 3" />
        </symbol>
        <symbol id="sell-icon-left" viewBox="0 0 24 24">
            <path d="m14 6-6 6 6 6" />
        </symbol>
        <symbol id="sell-icon-right" viewBox="0 0 24 24">
            <path d="m10 6 6 6-6 6" />
        </symbol>
        <symbol id="sell-icon-cancel" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="9" />
            <path d="m9 9 6 6m0-6-6 6" />
        </symbol>
        <symbol id="sell-icon-truck" viewBox="0 0 24 24">
            <path d="M3 6h11v10H3zM14 10h4l3 3v3h-7z" />
            <circle cx="7" cy="18" r="2" />
            <circle cx="18" cy="18" r="2" />
        </symbol>
        <symbol id="sell-icon-send" viewBox="0 0 24 24">
            <path d="m3 11 18-8-6 18-3-7z" />
            <path d="m12 14 9-11" />
        </symbol>
        <symbol id="sell-icon-info" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="9" />
            <path d="M12 11v5M12 8h.01" />
        </symbol>
        <symbol id="sell-icon-search" viewBox="0 0 24 24">
            <circle cx="11" cy="11" r="6" />
            <path d="m16 16 5 5" />
        </symbol>
        <symbol id="sell-icon-reset" viewBox="0 0 24 24">
            <path d="M4 8V4m0 0h4M4 4l3 3a8 8 0 1 1-1.2 9.9" />
        </symbol>
    </defs>
</svg>

<main class="selling-page">
    <section class="selling-hero">
        <div class="selling-hero-content">
            <div>
                <span class="hero-kicker"><?php echo sellingIcon("shop"); ?> Seller workspace</span>
                <h1>Selling History</h1>
                <p>Track your food orders, buyer details, earnings, and delivery progress from one organised workspace.
                </p>
            </div>
            <div class="hero-icon" aria-hidden="true"><?php echo sellingIcon("chart"); ?></div>
        </div>
    </section>

    <section class="metric-grid" aria-label="Selling summary">
        <article class="metric-card">
            <div class="metric-icon orders"><?php echo sellingIcon("receipt"); ?></div>
            <div><span>Total orders</span><strong><?php echo number_format($totalOrders); ?></strong></div>
        </article>
        <article class="metric-card">
            <div class="metric-icon revenue"><?php echo sellingIcon("cash"); ?></div>
            <div><span>Order value</span><strong>Rs. <?php echo sellingMoney($summary["revenue"] ?? 0); ?></strong>
            </div>
        </article>
        <article class="metric-card">
            <div class="metric-icon delivered"><?php echo sellingIcon("check"); ?></div>
            <div><span>Delivered</span><strong><?php echo number_format((int)($summary["delivered"] ?? 0)); ?></strong>
            </div>
        </article>
        <article class="metric-card">
            <div class="metric-icon active"><?php echo sellingIcon("clock"); ?></div>
            <div><span>Active orders</span><strong><?php echo number_format((int)($summary["active"] ?? 0)); ?></strong>
            </div>
        </article>
    </section>

    <form class="filter-panel" method="get" action="sellingHistory.php">
        <div class="panel-heading">
            <div>
                <h2 class="heading-with-icon"><?php echo sellingIcon("filter"); ?> Find an order</h2>
                <p>Use an invoice ID or a date range to narrow the order list.</p>
            </div>
            <span class="filter-icon" aria-hidden="true"><?php echo sellingIcon("filter"); ?></span>
        </div>
        <?php if ($dateWarning !== "") { ?>
        <div class="alert alert-warning py-2 small mb-3"><?php echo sellingIcon("warning", "filter-label-icon"); ?>
            <?php echo sellingH($dateWarning); ?></div>
        <?php } ?>
        <div class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label" for="searchtxt"><?php echo sellingIcon("receipt", "filter-label-icon"); ?>
                    Invoice ID</label>
                <span class="filter-input"><?php echo sellingIcon("hash"); ?><input id="searchtxt" name="invoice"
                        type="text" inputmode="numeric" class="form-control"
                        value="<?php echo sellingH($invoiceFilter); ?>" placeholder="Example: 11"></span>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="from"><?php echo sellingIcon("calendar", "filter-label-icon"); ?> From
                    date</label>
                <span class="filter-input"><?php echo sellingIcon("calendar"); ?><input id="from" name="from"
                        type="date" class="form-control" value="<?php echo sellingH($fromDate); ?>"></span>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="to"><?php echo sellingIcon("calendar", "filter-label-icon"); ?> To
                    date</label>
                <span class="filter-input"><?php echo sellingIcon("calendar"); ?><input id="to" name="to" type="date"
                        class="form-control" value="<?php echo sellingH($toDate); ?>"></span>
            </div>
            <div class="col-md-2 d-grid gap-2">
                <button class="btn btn-primary filter-btn" type="submit"><?php echo sellingIcon("search"); ?>
                    Filter</button>
                <a class="btn clear-filter" href="sellingHistory.php"><?php echo sellingIcon("reset"); ?> Clear</a>
            </div>
        </div>
    </form>

    <section class="orders-panel">
        <div class="orders-head">
            <div>
                <h2 class="heading-with-icon"><?php echo sellingIcon("clipboard"); ?> Orders</h2>
                <p>Newest orders are shown first. Update a status using your existing order-status action.</p>
            </div>
            <span class="result-pill"><?php echo sellingIcon("receipt"); ?><?php echo number_format($totalOrders); ?>
                result<?php echo $totalOrders === 1 ? "" : "s"; ?></span>
        </div>

        <?php if ($orderRs && $orderRs->num_rows > 0) { ?>
        <div class="table-responsive">
            <table class="table history-table align-middle">
                <thead>
                    <tr>
                        <th><?php echo sellingIcon("receipt", "table-heading-icon"); ?>Invoice</th>
                        <th><?php echo sellingIcon("bag", "table-heading-icon"); ?>Product</th>
                        <th><?php echo sellingIcon("user", "table-heading-icon"); ?>Buyer</th>
                        <th><?php echo sellingIcon("calendar", "table-heading-icon"); ?>Date</th>
                        <th class="text-end"><?php echo sellingIcon("cash", "table-heading-icon"); ?>Amount</th>
                        <th class="text-center"><?php echo sellingIcon("box", "table-heading-icon"); ?>Qty</th>
                        <th><?php echo sellingIcon("activity", "table-heading-icon"); ?>Status</th>
                        <th class="text-end"><?php echo sellingIcon("edit", "table-heading-icon"); ?>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($order = $orderRs->fetch_assoc()) {
                            $status = sellingStatus($order["status"] ?? "");
                            $invoiceTitleSnapshot = $order["food_title"] ?? "";
                            $title = $invoiceTitleSnapshot !== "" ? $invoiceTitleSnapshot : ($order["product_title"] ?? "Food item");
                            $buyerName = trim((string)($order["buyer_first_name"] ?? "") . " " . (string)($order["buyer_last_name"] ?? ""));
                            if ($buyerName === "") {
                                $buyerName = (string)($order["user_email"] ?? "Customer");
                            }
                            $buyerInitial = strtoupper(substr($buyerName, 0, 1));
                            $time = strtotime((string)($order["date"] ?? ""));
                            $displayDate = $time ? date("d M Y, h:i A", $time) : ($order["date"] ?? "-");
                        ?>
                    <tr>
                        <td><span
                                class="invoice-number"><?php echo sellingIcon("receipt"); ?>#<?php echo (int)$order["invoice_id"]; ?></span>
                        </td>
                        <td>
                            <div class="product-cell"><span
                                    class="product-mark"><?php echo sellingIcon("bag"); ?></span><span
                                    class="product-name"
                                    title="<?php echo sellingH($title); ?>"><?php echo sellingH($title); ?></span></div>
                        </td>
                        <td>
                            <div class="buyer-cell"><span
                                    class="buyer-avatar"><?php echo sellingH($buyerInitial); ?></span><span
                                    class="buyer-name"
                                    title="<?php echo sellingH($buyerName); ?>"><?php echo sellingH($buyerName); ?></span>
                            </div>
                        </td>
                        <td><span
                                class="date-text"><?php echo sellingIcon("calendar"); ?><?php echo sellingH($displayDate); ?></span>
                        </td>
                        <td class="text-end"><span class="amount"><?php echo sellingIcon("cash"); ?>Rs.
                                <?php echo sellingMoney($order["total"] ?? 0); ?></span></td>
                        <td class="text-center"><span
                                class="quantity-pill"><?php echo sellingIcon("box"); ?><?php echo max(0, (int)($order["qty"] ?? 0)); ?></span>
                        </td>
                        <td><span
                                class="status-badge <?php echo sellingH($status[1]); ?>"><?php echo sellingIcon($status[2]); ?><?php echo sellingH($status[0]); ?></span>
                        </td>
                        <td class="text-end"><button type="button" class="btn btn-outline-primary btn-sm status-btn"
                                onclick="openSellingStatus(<?php echo (int)$order["invoice_id"]; ?>)"><?php echo sellingIcon("edit"); ?>
                                Update</button></td>
                    </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPages > 1) { ?>
        <nav class="pagination-wrap" aria-label="Selling history pages">
            <ul class="pagination">
                <li class="page-item <?php echo $page <= 1 ? "disabled" : ""; ?>"><a class="page-link"
                        href="<?php echo sellingH($page <= 1 ? "#" : sellingPageLink($page - 1, $invoiceFilter, $fromDate, $toDate)); ?>"
                        aria-label="Previous page"><?php echo sellingIcon("left"); ?></a></li>
                <?php for ($number = 1; $number <= $totalPages; $number++) { ?>
                <li class="page-item <?php echo $number === $page ? "active" : ""; ?>"><a class="page-link"
                        href="<?php echo sellingH(sellingPageLink($number, $invoiceFilter, $fromDate, $toDate)); ?>"><?php echo $number; ?></a>
                </li>
                <?php } ?>
                <li class="page-item <?php echo $page >= $totalPages ? "disabled" : ""; ?>"><a class="page-link"
                        href="<?php echo sellingH($page >= $totalPages ? "#" : sellingPageLink($page + 1, $invoiceFilter, $fromDate, $toDate)); ?>"
                        aria-label="Next page"><?php echo sellingIcon("right"); ?></a></li>
            </ul>
        </nav>
        <?php } ?>
        <?php } else { ?>
        <div class="empty-sales">
            <div>
                <?php echo sellingIcon("receipt", "empty-icon"); ?>
                <h3>No matching sales found</h3>
                <p>When customers order your food items, their orders will appear here.</p>
                <?php if ($invoiceFilter !== "" || $fromDate !== "" || $toDate !== "") { ?><a
                    class="btn btn-primary btn-sm mt-3" href="sellingHistory.php"><?php echo sellingIcon("reset"); ?>
                    Clear filters</a><?php } ?>
            </div>
        </div>
        <?php } ?>
    </section>
</main>

<div id="pageToast" class="page-toast" role="status" aria-live="polite"><?php echo sellingIcon("info"); ?><div><strong
            id="toastTitle">Order status</strong><span id="toastMessage"></span></div>
</div>

<script>
function openSellingStatus(invoiceId) {
    /* Keep compatibility with the status-change function already in the user's script.js. */
    if (typeof window.changeInvoiceStatus === "function") {
        window.changeInvoiceStatus(invoiceId);
        return;
    }

    var toast = document.getElementById("pageToast");
    document.getElementById("toastTitle").textContent = "Status update is unavailable";
    document.getElementById("toastMessage").textContent =
        "Keep your existing changeInvoiceStatus function in script.js, then this Update button will use it.";
    toast.classList.add("show");
    window.setTimeout(function() {
        toast.classList.remove("show");
    }, 4600);
}
</script>

<?php include "footer.php"; ?>