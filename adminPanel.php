<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

function adminPanelSessionIsValid($admin)
{
    if (!is_array($admin)) {
        return false;
    }

    return trim((string)($admin["fname"] ?? $admin["first_name"] ?? "")) !== "" ||
        trim((string)($admin["lname"] ?? $admin["last_name"] ?? "")) !== "" ||
        trim((string)($admin["email"] ?? "")) !== "";
}

/* Clear malformed sessions once so adminSignin.php and this page cannot loop. */
if (!isset($_SESSION["au"]) || !adminPanelSessionIsValid($_SESSION["au"])) {
    unset($_SESSION["au"]);
    header("Location: adminSignin.php?access=required", true, 303);
    exit();
}

date_default_timezone_set("Asia/Colombo");
require_once "connection.php";
Database::setUpConnection();
$conn = Database::$connection;

function adH($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function adMoney($value)
{
    return number_format((float)$value, 2);
}

function adDateInput($value)
{
    $value = trim((string)$value);
    if ($value === "") {
        return "";
    }

    $date = DateTime::createFromFormat("Y-m-d", $value);
    return ($date && $date->format("Y-m-d") === $value) ? $value : "";
}

function adRow($conn, $sql, $fallback = array())
{
    $result = $conn->query($sql);
    return ($result && $result->num_rows > 0) ? $result->fetch_assoc() : $fallback;
}

function adStatus($status)
{
    $map = array(
        "0" => array("Confirm order", "pending", "bi-patch-check-fill"),
        "1" => array("Waiting", "waiting", "bi-hourglass-split"),
        "2" => array("Accepted", "accepted", "bi-check-circle-fill"),
        "3" => array("Preparing", "preparing", "bi-fire"),
        "4" => array("Completed", "completed", "bi-check2-circle"),
        "5" => array("Cancelled", "cancelled", "bi-x-circle-fill")
    );

    return $map[(string)$status] ?? array("Processing", "processing", "bi-arrow-repeat");
}

$admin = is_array($_SESSION["au"]) ? $_SESSION["au"] : array();
$firstName = trim((string)($admin["fname"] ?? $admin["first_name"] ?? ""));
$lastName = trim((string)($admin["lname"] ?? $admin["last_name"] ?? ""));
$adminName = trim($firstName . " " . $lastName);
if ($adminName === "") {
    $adminName = "Administrator";
}
$adminInitials = strtoupper(substr($firstName, 0, 1) . substr($lastName, 0, 1));
if ($adminInitials === "") {
    $adminInitials = "AD";
}

/* The filter applies to the key metrics, order status summary and recent activity. */
$fromDate = adDateInput($_GET["from"] ?? "");
$toDate = adDateInput($_GET["to"] ?? "");
$filterWarning = "";
if ($fromDate !== "" && $toDate !== "" && $fromDate > $toDate) {
    $filterWarning = "The From Date cannot be later than the To Date. All records are shown instead.";
    $fromDate = "";
    $toDate = "";
}

$filterParts = array("1=1");
if ($fromDate !== "") {
    $filterParts[] = "DATE(i.`date`) >= '" . $fromDate . "'";
}
if ($toDate !== "") {
    $filterParts[] = "DATE(i.`date`) <= '" . $toDate . "'";
}
$filterSql = implode(" AND ", $filterParts);

if ($fromDate !== "" && $toDate !== "") {
    $rangeLabel = date("d M Y", strtotime($fromDate)) . " – " . date("d M Y", strtotime($toDate));
} elseif ($fromDate !== "") {
    $rangeLabel = "From " . date("d M Y", strtotime($fromDate));
} elseif ($toDate !== "") {
    $rangeLabel = "Until " . date("d M Y", strtotime($toDate));
} else {
    $rangeLabel = "All records";
}

$periodStats = adRow(
    $conn,
    "SELECT COALESCE(SUM(i.`total`),0) AS amount, COALESCE(SUM(i.`qty`),0) AS qty, COUNT(*) AS orders FROM `invoice` i WHERE " . $filterSql,
    array("amount" => 0, "qty" => 0, "orders" => 0)
);
$memberStats = adRow($conn, "SELECT COUNT(*) AS members FROM `user`", array("members" => 0));
$todayStats = adRow(
    $conn,
    "SELECT COALESCE(SUM(`total`),0) AS amount, COUNT(*) AS orders FROM `invoice` WHERE DATE(`date`)='" . date("Y-m-d") . "'",
    array("amount" => 0, "orders" => 0)
);

/* Small seven-day chart, always based on the newest marketplace activity. */
$weeklySales = array();
for ($day = 6; $day >= 0; $day--) {
    $key = date("Y-m-d", strtotime("-" . $day . " days"));
    $weeklySales[$key] = array("label" => date("D", strtotime($key)), "amount" => 0);
}
$weekStart = date("Y-m-d 00:00:00", strtotime("-6 days"));
$weekRs = $conn->query(
    "SELECT DATE(`date`) AS sale_day, COALESCE(SUM(`total`),0) AS amount FROM `invoice` WHERE `date` >= '" . $weekStart . "' GROUP BY DATE(`date`)"
);
if ($weekRs) {
    while ($saleDay = $weekRs->fetch_assoc()) {
        $dayKey = $saleDay["sale_day"] ?? "";
        if (isset($weeklySales[$dayKey])) {
            $weeklySales[$dayKey]["amount"] = (float)($saleDay["amount"] ?? 0);
        }
    }
}
$weekPeak = 0;
$weekTotal = 0;
foreach ($weeklySales as $saleDay) {
    $weekPeak = max($weekPeak, $saleDay["amount"]);
    $weekTotal += $saleDay["amount"];
}

$statusCounts = array("0" => 0, "1" => 0, "2" => 0, "3" => 0, "4" => 0, "5" => 0);
$statusRs = $conn->query("SELECT i.`status`, COUNT(*) AS total FROM `invoice` i WHERE " . $filterSql . " GROUP BY i.`status`");
if ($statusRs) {
    while ($statusRow = $statusRs->fetch_assoc()) {
        $statusKey = (string)($statusRow["status"] ?? "");
        if (array_key_exists($statusKey, $statusCounts)) {
            $statusCounts[$statusKey] = (int)($statusRow["total"] ?? 0);
        }
    }
}
$totalStatusOrders = max(1, array_sum($statusCounts));

$recentOrdersRs = $conn->query(
    "SELECT i.*, f.`title` AS live_food_title, u.`first_name` AS buyer_first_name, u.`last_name` AS buyer_last_name " .
        "FROM `invoice` i LEFT JOIN `food` f ON i.`food_id`=f.`id` " .
        "LEFT JOIN `user` u ON i.`user_email`=u.`email` " .
        "WHERE " . $filterSql . " ORDER BY i.`date` DESC, i.`invoice_id` DESC LIMIT 6"
);
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#172554">
    <title>Admin Dashboard | Taster Hub</title>
    <link rel="stylesheet" href="bootstrap.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="icon" href="resources/logo.png">
    <style>
    :root {
        --navy: #172554;
        --deep: #101828;
        --blue: #2768f4;
        --ink: #172033;
        --muted: #667085;
        --line: #e4eaf2;
        --canvas: #f5f7fb;
        --green: #079669;
        --orange: #f59e0b;
        --red: #dc4556;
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
        grid-template-columns: 250px minmax(0, 1fr);
        min-height: 100vh;
    }

    /* Compact side navigation */
    .sidebar {
        position: sticky;
        top: 0;
        z-index: 30;
        display: flex;
        height: 100vh;
        flex-direction: column;
        overflow-y: auto;
        color: #cbd5e1;
        background: linear-gradient(180deg, #101828, #172554);
    }

    .brand {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 23px 20px;
        border-bottom: 1px solid rgba(255, 255, 255, .1);
        color: #fff;
        font-family: Georgia, serif;
        font-size: 21px;
        font-weight: 800;
        text-decoration: none;
    }

    .brand img {
        width: 37px;
        height: 37px;
        border-radius: 11px;
        background: #fff;
        object-fit: cover;
    }

    .admin-mini {
        display: flex;
        align-items: center;
        gap: 10px;
        margin: 18px 14px 9px;
        padding: 12px;
        border: 1px solid rgba(255, 255, 255, .1);
        border-radius: 13px;
        background: rgba(255, 255, 255, .055);
    }

    .admin-initials {
        display: grid;
        width: 39px;
        height: 39px;
        flex: 0 0 39px;
        place-items: center;
        border-radius: 12px;
        color: #172554;
        background: #fff0c7;
        font-size: 13px;
        font-weight: 900;
    }

    .admin-mini strong {
        display: block;
        overflow: hidden;
        max-width: 148px;
        color: #fff;
        font-size: 13px;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .admin-mini small {
        display: block;
        margin-top: 3px;
        color: #aab6c7;
        font-size: 10px;
    }

    .nav-menu {
        display: grid;
        gap: 5px;
        margin: 14px;
    }

    .nav-caption {
        margin: 5px 10px 6px;
        color: #8392a6;
        font-size: 10px;
        font-weight: 800;
        letter-spacing: .09em;
        text-transform: uppercase;
    }

    .nav-menu a {
        display: flex;
        align-items: center;
        gap: 11px;
        padding: 11px 12px;
        border-radius: 9px;
        color: #c9d4e3;
        font-size: 13px;
        font-weight: 800;
        text-decoration: none;
        transition: .18s;
    }

    .nav-menu a i {
        width: 18px;
        color: #92a5bd;
        font-size: 16px;
        text-align: center;
    }

    .nav-menu a:hover {
        color: #fff;
        background: rgba(255, 255, 255, .08);
    }

    .nav-menu a.active {
        color: #fff;
        background: #2868ec;
        box-shadow: 0 8px 18px rgba(0, 0, 0, .18);
    }

    .nav-menu a.active i {
        color: #fff;
    }

    .sidebar-note {
        display: flex;
        align-items: center;
        gap: 8px;
        margin: 5px 14px 18px;
        padding: 11px;
        border: 1px solid rgba(86, 224, 162, .16);
        border-radius: 11px;
        color: #d9ffee;
        background: rgba(7, 150, 105, .13);
        font-size: 10px;
        font-weight: 800;
    }

    .sidebar-note span {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: #4de59d;
        box-shadow: 0 0 0 4px rgba(77, 229, 157, .11);
    }

    .signout {
        margin-top: auto;
        padding: 14px;
        border-top: 1px solid rgba(255, 255, 255, .1);
    }

    .signout a {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 10px;
        border: 1px solid rgba(255, 255, 255, .16);
        border-radius: 9px;
        color: #fecaca;
        font-size: 12px;
        font-weight: 900;
        text-decoration: none;
    }

    .signout a:hover {
        color: #fff;
        border-color: #e14c59;
        background: #dc4353;
    }

    /* Main dashboard */
    .main {
        min-width: 0;
        padding: 30px;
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
        gap: 18px;
        margin-bottom: 20px;
    }

    .eyebrow {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 9px;
        border-radius: 999px;
        color: #355fc3;
        background: #e9efff;
        font-size: 10px;
        font-weight: 900;
    }

    .page-top h1 {
        margin: 10px 0 5px;
        color: #111c32;
        font-size: 31px;
        font-weight: 900;
        letter-spacing: -1px;
    }

    .page-top p {
        margin: 0;
        color: var(--muted);
        font-size: 13px;
    }

    .today-card {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 10px 12px;
        border: 1px solid var(--line);
        border-radius: 11px;
        color: #536176;
        background: #fff;
        box-shadow: 0 6px 16px rgba(16, 24, 40, .04);
        font-size: 11px;
        font-weight: 800;
        white-space: nowrap;
    }

    .today-card i {
        color: var(--blue);
        font-size: 16px;
    }

    .filter-card {
        display: flex;
        align-items: end;
        gap: 11px;
        margin-bottom: 18px;
        padding: 14px 16px;
        border: 1px solid var(--line);
        border-radius: 14px;
        background: #fff;
        box-shadow: 0 7px 18px rgba(16, 24, 40, .035);
    }

    .filter-heading {
        min-width: 122px;
        padding-bottom: 3px;
    }

    .filter-heading strong {
        display: flex;
        align-items: center;
        gap: 7px;
        color: #26344c;
        font-size: 13px;
    }

    .filter-heading strong i {
        color: var(--blue);
    }

    .filter-heading span {
        display: block;
        margin-top: 4px;
        color: #98a2b3;
        font-size: 10px;
    }

    .filter-field {
        width: 150px;
    }

    .filter-field label {
        display: block;
        margin-bottom: 5px;
        color: #667085;
        font-size: 10px;
        font-weight: 800;
    }

    .filter-field .form-control {
        min-height: 38px;
        border-color: #dce3ed;
        border-radius: 8px;
        font-size: 11px;
    }

    .filter-card .btn {
        min-height: 38px;
        border-radius: 8px;
        font-size: 11px;
        font-weight: 900;
    }

    .clear-filter {
        padding: 10px 4px;
        color: #65748a;
        font-size: 11px;
        font-weight: 800;
        text-decoration: none;
        white-space: nowrap;
    }

    .clear-filter:hover {
        color: #1b5fc9;
    }

    .filter-alert {
        margin-bottom: 18px;
        border-radius: 11px;
        font-size: 12px;
    }

    .metrics {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 14px;
    }

    .metric {
        min-height: 126px;
        padding: 17px;
        border: 1px solid var(--line);
        border-radius: 15px;
        background: #fff;
        box-shadow: 0 8px 20px rgba(16, 24, 40, .045);
    }

    .metric-icon {
        display: grid;
        width: 39px;
        height: 39px;
        place-items: center;
        margin-bottom: 13px;
        border-radius: 12px;
        color: #1761ca;
        background: #e8f1ff;
        font-size: 18px;
    }

    .metric.green .metric-icon {
        color: #087443;
        background: #dcfae6;
    }

    .metric.orange .metric-icon {
        color: #a35d00;
        background: #fff1cf;
    }

    .metric.purple .metric-icon {
        color: #6636b7;
        background: #efe7ff;
    }

    .metric-label {
        display: block;
        color: #667085;
        font-size: 11px;
        font-weight: 800;
    }

    .metric-value {
        display: block;
        overflow: hidden;
        margin-top: 5px;
        color: #172033;
        font-size: 19px;
        font-weight: 900;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .metric-note {
        display: block;
        overflow: hidden;
        margin-top: 5px;
        color: #98a2b3;
        font-size: 10px;
        font-weight: 700;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .section-head {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 14px;
        margin: 25px 1px 12px;
    }

    .section-head h2 {
        margin: 0;
        color: #172033;
        font-size: 19px;
        font-weight: 900;
    }

    .section-head p {
        margin: 4px 0 0;
        color: #778397;
        font-size: 11px;
    }

    .range-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 7px 9px;
        border-radius: 999px;
        color: #506078;
        background: #e9edf4;
        font-size: 10px;
        font-weight: 800;
        white-space: nowrap;
    }

    .insights {
        display: grid;
        grid-template-columns: minmax(0, 1.15fr) minmax(275px, .85fr);
        gap: 15px;
    }

    .panel {
        border: 1px solid var(--line);
        border-radius: 16px;
        background: #fff;
        box-shadow: 0 8px 20px rgba(16, 24, 40, .045);
    }

    .panel-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 16px 17px 10px;
    }

    .panel-title {
        display: flex;
        align-items: center;
        gap: 9px;
    }

    .panel-title-icon {
        display: grid;
        width: 34px;
        height: 34px;
        place-items: center;
        border-radius: 10px;
        color: #2164d0;
        background: #e8f1ff;
    }

    .panel-title h3 {
        margin: 0;
        color: #172033;
        font-size: 15px;
        font-weight: 900;
    }

    .panel-title p {
        margin: 3px 0 0;
        color: #98a2b3;
        font-size: 10px;
    }

    .panel-total {
        color: #175dbf;
        font-size: 12px;
        font-weight: 900;
        white-space: nowrap;
    }

    .chart {
        display: flex;
        height: 188px;
        align-items: flex-end;
        gap: 10px;
        padding: 10px 18px 20px;
    }

    .bar-wrap {
        display: flex;
        height: 100%;
        min-width: 0;
        flex: 1;
        flex-direction: column;
        align-items: center;
        justify-content: flex-end;
        gap: 7px;
    }

    .bar-amount {
        overflow: hidden;
        max-width: 100%;
        color: #6a7789;
        font-size: 9px;
        font-weight: 800;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .bar-track {
        display: flex;
        width: 100%;
        height: 140px;
        align-items: flex-end;
        overflow: hidden;
        border-radius: 7px 7px 3px 3px;
        background: #f1f4f9;
    }

    .bar {
        width: 100%;
        min-height: 6px;
        border-radius: 7px 7px 2px 2px;
        background: #4f85f8;
    }

    .bar-wrap.current .bar {
        background: #7b4ce1;
    }

    .bar-label {
        color: #667085;
        font-size: 10px;
        font-weight: 800;
    }

    .status-list {
        display: grid;
        gap: 10px;
        padding: 8px 18px 19px;
    }

    .status-row {
        display: grid;
        grid-template-columns: 1fr auto;
        gap: 6px 9px;
        align-items: center;
    }

    .status-name {
        display: flex;
        align-items: center;
        gap: 7px;
        color: #506078;
        font-size: 11px;
        font-weight: 800;
    }

    .status-name i {
        font-size: 14px;
    }

    .status-count {
        color: #172033;
        font-size: 11px;
        font-weight: 900;
    }

    .status-progress {
        grid-column: 1/-1;
        height: 6px;
        overflow: hidden;
        border-radius: 999px;
        background: #eef1f5;
    }

    .status-progress span {
        display: block;
        height: 100%;
        border-radius: inherit;
    }

    .pending span,
    .waiting span {
        background: #f0ad25;
    }

    .accepted span {
        background: #2784dc;
    }

    .preparing span {
        background: #6f66db;
    }

    .completed span {
        background: #14a168;
    }

    .cancelled span {
        background: #dc4556;
    }

    .orders-panel {
        overflow: hidden;
        border: 1px solid var(--line);
        border-radius: 16px;
        background: #fff;
        box-shadow: 0 8px 20px rgba(16, 24, 40, .045);
    }

    .orders-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 16px 18px;
        border-bottom: 1px solid #edf0f4;
    }

    .orders-top h3 {
        display: flex;
        align-items: center;
        gap: 8px;
        margin: 0;
        color: #172033;
        font-size: 15px;
        font-weight: 900;
    }

    .orders-top h3 i {
        color: #2768f4;
    }

    .orders-top a {
        color: #2768f4;
        font-size: 11px;
        font-weight: 900;
        text-decoration: none;
    }

    .orders-table {
        min-width: 750px;
        margin: 0;
    }

    .orders-table th {
        padding: 12px 15px;
        border: 0;
        color: #667085;
        background: #fbfcff;
        font-size: 9px;
        font-weight: 900;
        letter-spacing: .065em;
        text-transform: uppercase;
    }

    .orders-table td {
        padding: 13px 15px;
        border-color: #edf0f4;
        color: #4c5a6e;
        font-size: 11px;
        vertical-align: middle;
    }

    .orders-table tbody tr:hover {
        background: #fbfdff;
    }

    .invoice-id {
        color: #2768f4;
        font-weight: 900;
    }

    .item-title,
    .buyer {
        display: block;
        overflow: hidden;
        max-width: 170px;
        color: #27354b;
        font-weight: 800;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .amount {
        color: #172033;
        font-weight: 900;
        white-space: nowrap;
    }

    .status {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 5px 7px;
        border-radius: 999px;
        font-size: 9px;
        font-weight: 900;
        white-space: nowrap;
    }

    .status.pending,
    .status.waiting {
        color: #856000;
        background: #fff2cc;
    }

    .status.accepted {
        color: #075c82;
        background: #dff4ff;
    }

    .status.preparing {
        color: #254fb2;
        background: #e8efff;
    }

    .status.completed {
        color: #166534;
        background: #dcfce7;
    }

    .status.cancelled {
        color: #b42318;
        background: #fee4e2;
    }

    .status.processing {
        color: #475467;
        background: #eaecf0;
    }

    .orders-empty {
        padding: 40px 20px;
        color: #758397;
        font-size: 12px;
        text-align: center;
    }

    .orders-empty i {
        display: block;
        margin-bottom: 8px;
        color: #aebbc9;
        font-size: 32px;
    }

    @media(max-width:1110px) {
        .metrics {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .insights {
            grid-template-columns: 1fr;
        }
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
            width: 258px;
            max-width: 84vw;
            height: 100dvh;
            transform: translateX(-106%);
            transition: transform .25s;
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
            border: 1px solid rgba(255, 255, 255, .16);
            border-radius: 8px;
            color: #fff;
            background: rgba(255, 255, 255, .06);
        }

        .brand {
            padding-right: 55px;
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

        .today-card {
            align-self: flex-start;
        }

        .filter-card {
            align-items: stretch;
            flex-wrap: wrap;
        }

        .filter-heading {
            width: 100%;
        }

        .filter-field {
            flex: 1;
            min-width: 140px;
        }

        .filter-card .btn {
            min-width: 116px;
        }
    }

    @media(max-width:560px) {
        .main {
            padding: 20px 12px 38px;
        }

        .page-top h1 {
            font-size: 28px;
        }

        .metrics {
            grid-template-columns: 1fr;
            gap: 10px;
        }

        .metric {
            min-height: 106px;
        }

        .filter-card {
            gap: 9px;
            padding: 13px;
        }

        .filter-field {
            flex-basis: 100%;
            width: 100%;
        }

        .filter-card .btn {
            flex: 1;
        }

        .clear-filter {
            padding: 10px;
        }

        .section-head {
            align-items: flex-start;
            flex-direction: column;
            margin-top: 22px;
        }

        .range-chip {
            white-space: normal;
        }

        .chart {
            gap: 6px;
            padding: 10px 13px 19px;
        }

        .bar-amount {
            display: none;
        }

        .orders-top {
            align-items: flex-start;
            flex-direction: column;
        }

        .orders-table {
            min-width: 690px;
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
            <a class="brand" href="adminPanel.php"><img src="resources/logo.png"
                    onerror="this.onerror=null;this.src='resource/logo.svg';" alt="Taster Hub"><span>Taster
                    Hub</span></a>
            <div class="admin-mini"><span class="admin-initials"><?php echo adH($adminInitials); ?></span>
                <div><strong><?php echo adH($adminName); ?></strong><small>System administrator</small></div>
            </div>
            <nav class="nav-menu" aria-label="Admin navigation">
                <span class="nav-caption">Main menu</span>
                <a class="active" href="adminPanel.php"><i class="bi bi-grid-1x2-fill"></i> Dashboard</a>
                <a href="manageUsers.php"><i class="bi bi-people-fill"></i> Manage Users</a>
                <a href="manageProducts.php"><i class="bi bi-box-seam-fill"></i> Manage Products</a>
            </nav>
            <div class="sidebar-note"><span></span> Taster Hub systems online</div>
            <div class="signout"><a href="adminSignout.php"><i class="bi bi-box-arrow-right"></i> Sign out</a></div>
        </aside>

        <main class="main">
            <header class="page-top">
                <div><span class="eyebrow"><i class="bi bi-speedometer2"></i> Administration dashboard</span>
                    <h1>Dashboard Overview</h1>
                    <p>Welcome back, <?php echo adH($adminName); ?>. Here is your marketplace summary.</p>
                </div>
                <span class="today-card"><i class="bi bi-calendar3"></i><?php echo adH(date("d M Y")); ?></span>
            </header>

            <form class="filter-card" method="get" action="adminPanel.php">
                <div class="filter-heading"><strong><i class="bi bi-funnel-fill"></i> Date filter</strong><span>Apply it
                        to the dashboard data</span></div>
                <div class="filter-field"><label for="from">From date</label><input id="from" name="from" type="date"
                        class="form-control" value="<?php echo adH($fromDate); ?>"></div>
                <div class="filter-field"><label for="to">To date</label><input id="to" name="to" type="date"
                        class="form-control" value="<?php echo adH($toDate); ?>"></div>
                <button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> Apply</button>
                <?php if ($fromDate || $toDate) { ?><a class="clear-filter" href="adminPanel.php"><i
                        class="bi bi-arrow-counterclockwise"></i> Clear</a><?php } ?>
            </form>
            <?php if ($filterWarning !== "") { ?><div class="alert alert-warning filter-alert"><i
                    class="bi bi-exclamation-triangle-fill"></i> <?php echo adH($filterWarning); ?></div><?php } ?>

            <section class="metrics" aria-label="Marketplace key metrics">
                <article class="metric"><span class="metric-icon"><i class="bi bi-cash-coin"></i></span><span
                        class="metric-label">Period Revenue</span><strong class="metric-value">Rs.
                        <?php echo adMoney($periodStats["amount"] ?? 0); ?></strong><span
                        class="metric-note"><?php echo adH($rangeLabel); ?></span></article>
                <article class="metric green"><span class="metric-icon"><i class="bi bi-bag-check-fill"></i></span><span
                        class="metric-label">Orders</span><strong
                        class="metric-value"><?php echo number_format((int)($periodStats["orders"] ?? 0)); ?></strong><span
                        class="metric-note"><?php echo adH($rangeLabel); ?></span></article>
                <article class="metric orange"><span class="metric-icon"><i class="bi bi-box-seam-fill"></i></span><span
                        class="metric-label">Items Sold</span><strong
                        class="metric-value"><?php echo number_format((int)($periodStats["qty"] ?? 0)); ?></strong><span
                        class="metric-note">From completed invoices</span></article>
                <article class="metric purple"><span class="metric-icon"><i class="bi bi-people-fill"></i></span><span
                        class="metric-label">Registered Users</span><strong
                        class="metric-value"><?php echo number_format((int)($memberStats["members"] ?? 0)); ?></strong><span
                        class="metric-note">Rs. <?php echo adMoney($todayStats["amount"] ?? 0); ?> earned today</span>
                </article>
            </section>

            <div class="section-head">
                <div>
                    <h2>Marketplace Activity</h2>
                    <p>Recent sales and the current order workflow.</p>
                </div><span class="range-chip"><i class="bi bi-calendar-range"></i>
                    <?php echo adH($rangeLabel); ?></span>
            </div>
            <section class="insights">
                <article class="panel">
                    <div class="panel-head">
                        <div class="panel-title"><span class="panel-title-icon"><i
                                    class="bi bi-bar-chart-fill"></i></span>
                            <div>
                                <h3>Last 7 Days Revenue</h3>
                                <p>Latest marketplace sales</p>
                            </div>
                        </div><strong class="panel-total">Rs. <?php echo adMoney($weekTotal); ?></strong>
                    </div>
                    <div class="chart">
                        <?php foreach ($weeklySales as $saleDay) {
                            $height = $weekPeak > 0 ? max(6, (int)round(($saleDay["amount"] / $weekPeak) * 100)) : 6;
                            $isCurrent = $saleDay["label"] === date("D"); ?>
                        <div class="bar-wrap <?php echo $isCurrent ? "current" : ""; ?>"><span class="bar-amount">Rs.
                                <?php echo adMoney($saleDay["amount"]); ?></span>
                            <div class="bar-track"><span class="bar" style="height:<?php echo $height; ?>%"></span>
                            </div><span class="bar-label"><?php echo adH($saleDay["label"]); ?></span>
                        </div>
                        <?php } ?>
                    </div>
                </article>
                <article class="panel">
                    <div class="panel-head">
                        <div class="panel-title"><span class="panel-title-icon"><i class="bi bi-list-check"></i></span>
                            <div>
                                <h3>Order Status</h3>
                                <p>For the selected period</p>
                            </div>
                        </div><strong class="panel-total"><?php echo number_format(array_sum($statusCounts)); ?>
                            orders</strong>
                    </div>
                    <div class="status-list">
                        <?php foreach (array("0", "1", "2", "3", "4", "5") as $statusKey) {
                            $status = adStatus($statusKey);
                            $count = $statusCounts[$statusKey] ?? 0;
                            $percentage = (int)round(($count / $totalStatusOrders) * 100); ?>
                        <div class="status-row"><span class="status-name"><i
                                    class="bi <?php echo adH($status[2]); ?>"></i><?php echo adH($status[0]); ?></span><strong
                                class="status-count"><?php echo number_format($count); ?></strong>
                            <div class="status-progress <?php echo adH($status[1]); ?>"><span
                                    style="width:<?php echo $percentage; ?>%"></span></div>
                        </div>
                        <?php } ?>
                    </div>
                </article>
            </section>

            <div class="section-head">
                <div>
                    <h2>Recent Orders</h2>
                    <p>Latest invoices<?php echo ($fromDate || $toDate) ? " in the selected period" : ""; ?>.</p>
                </div>
            </div>
            <section class="orders-panel">
                <div class="orders-top">
                    <h3><i class="bi bi-clock-history"></i> Order Activity</h3><a href="manageProducts.php">Manage
                        products <i class="bi bi-arrow-right"></i></a>
                </div>
                <?php if ($recentOrdersRs && $recentOrdersRs->num_rows > 0) { ?>
                <div class="table-responsive">
                    <table class="table orders-table align-middle">
                        <thead>
                            <tr>
                                <th>Invoice</th>
                                <th>Food item</th>
                                <th>Buyer</th>
                                <th>Date &amp; time</th>
                                <th class="text-end">Amount</th>
                                <th class="text-center">Qty</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($order = $recentOrdersRs->fetch_assoc()) {
                                    $status = adStatus($order["status"] ?? "");
                                    $snapshotTitle = trim((string)($order["food_title"] ?? ""));
                                    $foodTitle = $snapshotTitle !== "" ? $snapshotTitle : ($order["live_food_title"] ?? "Food item");
                                    $buyerName = trim((string)($order["buyer_first_name"] ?? "") . " " . (string)($order["buyer_last_name"] ?? ""));
                                    if ($buyerName === "") {
                                        $buyerName = $order["user_email"] ?? "Customer";
                                    }
                                    $time = strtotime((string)($order["date"] ?? "")); ?>
                            <tr>
                                <td><span class="invoice-id">#<?php echo (int)($order["invoice_id"] ?? 0); ?></span>
                                </td>
                                <td><span class="item-title"
                                        title="<?php echo adH($foodTitle); ?>"><?php echo adH($foodTitle); ?></span>
                                </td>
                                <td><span class="buyer"
                                        title="<?php echo adH($buyerName); ?>"><?php echo adH($buyerName); ?></span>
                                </td>
                                <td><?php echo adH($time ? date("d M Y, h:i A", $time) : ($order["date"] ?? "-")); ?>
                                </td>
                                <td class="text-end"><span class="amount">Rs.
                                        <?php echo adMoney($order["total"] ?? 0); ?></span></td>
                                <td class="text-center fw-bold"><?php echo max(0, (int)($order["qty"] ?? 0)); ?></td>
                                <td><span class="status <?php echo adH($status[1]); ?>"><i
                                            class="bi <?php echo adH($status[2]); ?>"></i><?php echo adH($status[0]); ?></span>
                                </td>
                            </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
                <?php } else { ?><div class="orders-empty"><i class="bi bi-receipt"></i>No orders were found for this
                    period.</div><?php } ?>
            </section>
        </main>
    </div>

    <script src="bootstrap.bundle.js"></script>
    <script>
    (function() {
        var sidebar = document.getElementById("sidebar");
        var backdrop = document.getElementById("backdrop");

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
    }());
    </script>
</body>

</html>