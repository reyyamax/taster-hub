<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

function manageUsersAdminIsValid($admin)
{
    if (!is_array($admin)) {
        return false;
    }

    return trim((string)($admin["fname"] ?? $admin["first_name"] ?? "")) !== "" ||
        trim((string)($admin["lname"] ?? $admin["last_name"] ?? "")) !== "" ||
        trim((string)($admin["email"] ?? "")) !== "";
}

if (!isset($_SESSION["au"]) || !manageUsersAdminIsValid($_SESSION["au"])) {
    unset($_SESSION["au"]);
    header("Location: adminSignin.php?access=required", true, 303);
    exit();
}

require_once "connection.php";
Database::setUpConnection();
$conn = Database::$connection;

function muH($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function muJs($value)
{
    return json_encode((string)$value, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
}

function muName($firstName, $lastName, $fallback = "User")
{
    $name = trim((string)$firstName . " " . (string)$lastName);
    return $name !== "" ? $name : $fallback;
}

function muInitials($firstName, $lastName, $fallback = "U")
{
    $first = strtoupper(substr(trim((string)$firstName), 0, 1));
    $last = strtoupper(substr(trim((string)$lastName), 0, 1));
    $initials = $first . $last;

    if ($initials !== "") {
        return $initials;
    }

    return strtoupper(substr(trim((string)$fallback), 0, 2)) ?: "U";
}

function muProfileImage($storedPath)
{
    $path = trim(str_replace("\\", "/", (string)$storedPath));
    $path = preg_replace('#/+#', '/', $path);

    if ($path === "" || strpos($path, "../") !== false) {
        return "";
    }

    if (preg_match('#^https?://#i', $path) || preg_match('#^data:image/(png|jpeg|gif|webp);base64,#i', $path)) {
        return $path;
    }

    return ltrim($path, "/");
}

function muDateParts($value)
{
    $timestamp = strtotime((string)$value);
    if (!$timestamp) {
        return array("—", "");
    }

    return array(date("d M Y", $timestamp), date("h:i A", $timestamp));
}

$admin = is_array($_SESSION["au"]) ? $_SESSION["au"] : array();
$adminFirstName = (string)($admin["fname"] ?? $admin["first_name"] ?? "");
$adminLastName = (string)($admin["lname"] ?? $admin["last_name"] ?? "");
$adminName = muName($adminFirstName, $adminLastName, "Administrator");
$adminInitials = muInitials($adminFirstName, $adminLastName, "AD");

$resultsPerPage = 20;
$totalRs = $conn->query("SELECT COUNT(*) AS total_users FROM `user`");
$totalUsers = ($totalRs && ($totalRow = $totalRs->fetch_assoc())) ? (int)$totalRow["total_users"] : 0;
$totalPages = max(1, (int)ceil($totalUsers / $resultsPerPage));
$currentPage = max(1, (int)($_GET["page"] ?? 1));
$currentPage = min($currentPage, $totalPages);
$offset = ($currentPage - 1) * $resultsPerPage;

$activeRs = $conn->query("SELECT COUNT(*) AS total FROM `user` WHERE `status_status_id`=1");
$activeUsers = ($activeRs && ($activeRow = $activeRs->fetch_assoc())) ? (int)$activeRow["total"] : 0;
$blockedRs = $conn->query("SELECT COUNT(*) AS total FROM `user` WHERE `status_status_id`!=1");
$blockedUsers = ($blockedRs && ($blockedRow = $blockedRs->fetch_assoc())) ? (int)$blockedRow["total"] : 0;

/* One query loads the visible users and their first profile image. */
$usersSql = "SELECT u.*, " .
    "(SELECT pi.`path` FROM `profile_img` pi WHERE pi.`user_email`=u.`email` LIMIT 1) AS profile_path " .
    "FROM `user` u ORDER BY u.`joined_date` DESC, u.`email` ASC LIMIT " . $resultsPerPage . " OFFSET " . $offset;
$usersRs = $conn->query($usersSql);
$users = array();
if ($usersRs) {
    while ($user = $usersRs->fetch_assoc()) {
        $firstName = (string)($user["first_name"] ?? "");
        $lastName = (string)($user["last_name"] ?? "");
        $email = (string)($user["email"] ?? "");
        $user["display_name"] = muName($firstName, $lastName, $email !== "" ? $email : "User");
        $user["initials"] = muInitials($firstName, $lastName, $email);
        $user["image_path"] = muProfileImage($user["profile_path"] ?? "");
        $user["date_parts"] = muDateParts($user["joined_date"] ?? "");
        $user["is_active"] = (int)($user["status_status_id"] ?? 0) === 1;
        $users[] = $user;
    }
}

$shownUsers = count($users);
$firstShown = $totalUsers > 0 ? $offset + 1 : 0;
$lastShown = $totalUsers > 0 ? min($offset + $shownUsers, $totalUsers) : 0;
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#172554">
    <title>Manage Users | Taster Hub Admin</title>
    <link rel="stylesheet" href="bootstrap.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="icon" type="image/png" href="resources/logo.png">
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

    html,
    body {
        min-height: 100%;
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

    .brand-mark {
        display: grid;
        width: 38px;
        height: 38px;
        flex: 0 0 38px;
        place-items: center;
        overflow: hidden;
        border: 2px solid rgba(255, 255, 255, .65);
        border-radius: 12px;
        background: #f49d43;
        box-shadow: 0 4px 10px rgba(0, 0, 0, .14);
    }

    .brand-mark img {
        display: block;
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .brand-logo-fallback {
        display: none;
        width: 100%;
        height: 100%;
        place-items: center;
        color: #14213a;
        font-size: 19px;
    }

    .sidebar-brand {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 22px;
        border-bottom: 1px solid rgba(255, 255, 255, .1);
        color: #fff;
        font-family: Georgia, serif;
        font-size: 22px;
        font-weight: 800;
        text-decoration: none;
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

    .admin-initials {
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

    .user-stats {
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
        transition: transform .18s ease, box-shadow .18s ease;
    }

    .stat-card:hover {
        box-shadow: 0 13px 26px rgba(16, 24, 40, .09);
        transform: translateY(-2px);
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

    .users-panel {
        overflow: hidden;
        border: 1px solid var(--line);
        border-radius: 18px;
        background: #fff;
        box-shadow: 0 9px 23px rgba(16, 24, 40, .05);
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

    .users-table {
        min-width: 900px;
        margin: 0;
    }

    .users-table th {
        padding: 13px 16px;
        border: 0;
        color: #667085;
        background: #fbfcff;
        font-size: 10px;
        font-weight: 900;
        letter-spacing: .065em;
        text-transform: uppercase;
    }

    .users-table td {
        padding: 14px 16px;
        border-color: #edf0f4;
        color: #475467;
        font-size: 12px;
        vertical-align: middle;
    }

    .users-table tbody tr {
        transition: background .15s;
    }

    .users-table tbody tr:hover {
        background: #fbfdff;
    }

    .member-cell {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 215px;
    }

    .user-avatar {
        position: relative;
        display: grid;
        width: 47px;
        height: 47px;
        flex: 0 0 47px;
        place-items: center;
        overflow: hidden;
        padding: 0;
        border: 1px solid #d9e4f3;
        border-radius: 12px;
        color: #1e64d1;
        background: #eaf2ff;
        font-size: 13px;
        font-weight: 900;
        cursor: pointer;
    }

    .user-avatar img {
        position: absolute;
        inset: 0;
        z-index: 1;
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .user-avatar.has-image .avatar-initials {
        opacity: 0;
    }

    .user-name {
        display: block;
        overflow: hidden;
        max-width: 190px;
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

    .user-name:hover {
        color: #185fc7;
    }

    .user-meta {
        display: block;
        overflow: hidden;
        max-width: 190px;
        margin-top: 3px;
        color: #98a2b3;
        font-size: 10px;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .email-cell,
    .mobile-cell,
    .date-cell {
        color: #475467;
        font-weight: 700;
        white-space: nowrap;
    }

    .email-cell {
        display: block;
        overflow: hidden;
        max-width: 230px;
        text-overflow: ellipsis;
    }

    .date-cell small {
        display: block;
        margin-top: 3px;
        color: #98a2b3;
        font-size: 10px;
        font-weight: 700;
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

    .user-actions {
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

    .user-actions [data-user-action] {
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

    .user-actions [data-user-action]:disabled {
        cursor: not-allowed;
        opacity: .7;
    }

    .users-empty {
        padding: 52px 20px;
        color: #75849a;
        text-align: center;
    }

    .users-empty i {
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

    .detail-modal .modal-content {
        overflow: hidden;
        border: 0;
        border-radius: 17px;
        box-shadow: 0 20px 48px rgba(15, 23, 42, .23);
    }

    .detail-modal .modal-header {
        padding: 18px 20px;
        border: 0;
        color: #fff;
        background: linear-gradient(135deg, #172554, #2768f4);
    }

    .detail-modal .modal-title {
        font-size: 17px;
        font-weight: 900;
    }

    .detail-modal .btn-close {
        filter: brightness(0) invert(1);
    }

    .detail-modal .modal-body {
        padding: 20px;
    }

    .detail-modal .modal-footer {
        padding: 14px 20px;
        border: 0;
        border-top: 1px solid #edf0f4;
    }

    .detail-profile {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 16px;
        padding: 13px;
        border: 1px solid #e3eaf4;
        border-radius: 13px;
        background: #f8fbff;
    }

    .detail-avatar {
        position: relative;
        display: grid;
        width: 58px;
        height: 58px;
        flex: 0 0 58px;
        place-items: center;
        overflow: hidden;
        border-radius: 16px;
        color: #1f63cc;
        background: #e7f1ff;
        font-size: 17px;
        font-weight: 900;
    }

    .detail-avatar img {
        position: absolute;
        inset: 0;
        z-index: 1;
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .detail-avatar.has-image .detail-initials {
        opacity: 0;
    }

    .detail-profile strong {
        display: block;
        color: #172033;
        font-size: 15px;
        font-weight: 900;
    }

    .detail-profile small {
        display: block;
        margin-top: 4px;
        color: #78869a;
        font-size: 11px;
    }

    .detail-row {
        display: grid;
        grid-template-columns: 112px minmax(0, 1fr);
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

    .detail-value {
        overflow-wrap: anywhere;
        color: #475467;
        line-height: 1.5;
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

        .mobile-head .brand-mark {
            width: 31px;
            height: 31px;
            flex-basis: 31px;
            border-radius: 9px;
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

        .user-stats {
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

        .user-stats {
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

        .users-table {
            min-width: 810px;
        }

        .user-actions {
            justify-content: flex-start;
        }

        .detail-row {
            grid-template-columns: 88px minmax(0, 1fr);
        }
    }
    </style>
</head>

<body>
    <div class="mobile-head">
        <a href="adminPanel.php"><span class="brand-mark"><img src="resources/logo.png" alt="Taster Hub logo"
                    onerror="this.style.display='none';this.nextElementSibling.style.display='grid';"><i
                    class="bi bi-shop brand-logo-fallback" aria-hidden="true"></i></span>Taster Hub Admin</a>
        <button id="openSidebar" class="sidebar-toggle" type="button" aria-label="Open menu"><i
                class="bi bi-list"></i></button>
    </div>
    <div id="backdrop" class="sidebar-backdrop"></div>

    <div class="admin-app">
        <aside id="sidebar" class="sidebar">
            <button id="closeSidebar" class="sidebar-close" type="button" aria-label="Close menu"><i
                    class="bi bi-x-lg"></i></button>
            <a class="sidebar-brand" href="adminPanel.php"><span class="brand-mark"><img src="resources/logo.png"
                        alt="Taster Hub logo"
                        onerror="this.style.display='none';this.nextElementSibling.style.display='grid';"><i
                        class="bi bi-shop brand-logo-fallback" aria-hidden="true"></i></span><span>Taster Hub</span></a>
            <div class="sidebar-user">
                <span class="admin-initials"><?php echo muH($adminInitials); ?></span>
                <div>
                    <h2><?php echo muH($adminName); ?></h2>
                    <p>System administrator</p>
                </div>
            </div>
            <nav class="navigation" aria-label="Admin navigation">
                <span class="nav-caption">Main menu</span>
                <a href="adminPanel.php"><i class="bi bi-grid-1x2-fill"></i> Dashboard</a>
                <a class="active" href="manageUsers.php"><i class="bi bi-people-fill"></i> Manage Users</a>
                <a href="manageProducts.php"><i class="bi bi-box-seam-fill"></i> Manage Products</a>
            </nav>
            <section class="sidebar-summary" aria-label="User summary">
                <h3><i class="bi bi-people-fill"></i> User overview</h3>
                <div class="summary-line"><span>All users</span><strong
                        data-total-users-count><?php echo number_format($totalUsers); ?></strong></div>
                <div class="summary-line"><span><i class="summary-dot"></i>Active</span><strong
                        data-active-users-count><?php echo number_format($activeUsers); ?></strong></div>
                <div class="summary-line"><span><i class="summary-dot blocked"></i>Blocked</span><strong
                        data-blocked-users-count><?php echo number_format($blockedUsers); ?></strong></div>
            </section>
            <div class="sidebar-signout"><a href="adminSignout.php"><i class="bi bi-box-arrow-right"></i> Sign out</a>
            </div>
        </aside>

        <main id="manageUsersApp" class="main">
            <header class="page-top">
                <div>
                    <span class="page-kicker"><i class="bi bi-people-fill"></i> User administration</span>
                    <h1>Manage Users</h1>
                    <p>Review marketplace members, account status, and customer access.</p>
                </div>
                <a href="adminPanel.php" class="back-dashboard"><i class="bi bi-arrow-left"></i> Back to Dashboard</a>
            </header>

            <section class="user-stats" aria-label="User statistics">
                <article class="stat-card"><span class="stat-icon"><i class="bi bi-people-fill"></i></span><span
                        class="stat-label">Total Users</span><strong class="stat-value"
                        data-total-users-count><?php echo number_format($totalUsers); ?></strong><span
                        class="stat-note">All registered customer accounts</span></article>
                <article class="stat-card green"><span class="stat-icon"><i
                            class="bi bi-person-check-fill"></i></span><span class="stat-label">Active
                        Users</span><strong class="stat-value"
                        data-active-users-count><?php echo number_format($activeUsers); ?></strong><span
                        class="stat-note">Allowed marketplace access</span></article>
                <article class="stat-card red"><span class="stat-icon"><i class="bi bi-person-slash"></i></span><span
                        class="stat-label">Blocked Users</span><strong class="stat-value"
                        data-blocked-users-count><?php echo number_format($blockedUsers); ?></strong><span
                        class="stat-note">Restricted marketplace access</span></article>
                <article class="stat-card purple"><span class="stat-icon"><i class="bi bi-card-list"></i></span><span
                        class="stat-label">This Page</span><strong
                        class="stat-value"><?php echo number_format($shownUsers); ?></strong><span
                        class="stat-note">Users shown on page <?php echo $currentPage; ?></span></article>
            </section>

            <section class="users-panel">
                <div class="panel-top">
                    <div class="panel-title">
                        <span class="panel-title-icon"><i class="bi bi-person-lines-fill"></i></span>
                        <div>
                            <h2>Customer Directory</h2>
                            <p id="directorySubtext">Showing
                                <?php echo number_format($firstShown); ?>–<?php echo number_format($lastShown); ?> of
                                <?php echo number_format($totalUsers); ?> users</p>
                        </div>
                    </div>
                    <div class="panel-tools">
                        <span class="record-count"><i class="bi bi-database-fill"></i>
                            <?php echo number_format($totalUsers); ?> records</span>
                        <label class="search-wrap" for="userSearch"><i class="bi bi-search"></i><input type="search"
                                id="userSearch" class="form-control" placeholder="Search this page"></label>
                    </div>
                </div>

                <?php if ($shownUsers > 0) { ?>
                <div class="table-responsive">
                    <table class="table users-table align-middle">
                        <thead>
                            <tr>
                                <th>Member</th>
                                <th>Mobile</th>
                                <th>Joined</th>
                                <th>Status</th>
                                <th class="text-end">Access</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $userIndex => $user) {
                                    $email = (string)($user["email"] ?? "");
                                    $mobile = (string)($user["mobile"] ?? "—");
                                    $displayName = (string)($user["display_name"] ?? "User");
                                    $imagePath = (string)($user["image_path"] ?? "");
                                    $isActive = !empty($user["is_active"]);
                                    $dateParts = $user["date_parts"] ?? array("—", "");
                                    $searchText = strtolower($displayName . " " . $email . " " . $mobile);
                                ?>
                            <tr data-user-row data-search="<?php echo muH($searchText); ?>">
                                <td>
                                    <div class="member-cell">
                                        <button type="button"
                                            class="user-avatar<?php echo $imagePath !== "" ? " has-image" : ""; ?>"
                                            onclick="openUserModal(<?php echo $userIndex; ?>);"
                                            title="View user details">
                                            <span
                                                class="avatar-initials"><?php echo muH($user["initials"] ?? "U"); ?></span>
                                            <?php if ($imagePath !== "") { ?><img src="<?php echo muH($imagePath); ?>"
                                                alt="<?php echo muH($displayName); ?>"
                                                onerror="this.remove();this.parentElement.classList.remove('has-image');"><?php } ?>
                                        </button>
                                        <span>
                                            <button type="button" class="user-name"
                                                title="View <?php echo muH($displayName); ?>"
                                                onclick="openUserModal(<?php echo $userIndex; ?>);"><?php echo muH($displayName); ?></button>
                                            <small class="user-meta"><i
                                                    class="bi bi-envelope-fill me-1"></i><?php echo muH($email); ?></small>
                                        </span>
                                    </div>
                                </td>
                                <td><span class="mobile-cell"><i
                                            class="bi bi-phone-fill me-1 text-primary"></i><?php echo muH($mobile !== "" ? $mobile : "—"); ?></span>
                                </td>
                                <td><span class="date-cell"><i
                                            class="bi bi-calendar-event-fill me-1 text-purple"></i><?php echo muH($dateParts[0]); ?><?php if ($dateParts[1] !== "") { ?><small><?php echo muH($dateParts[1]); ?></small><?php } ?></span>
                                </td>
                                <td><span class="status-pill <?php echo $isActive ? "active" : "blocked"; ?>"
                                        data-user-status><i
                                            class="bi <?php echo $isActive ? "bi-check-circle-fill" : "bi-lock-fill"; ?>"></i><?php echo $isActive ? "Active" : "Blocked"; ?></span>
                                </td>
                                <td>
                                    <div class="user-actions">
                                        <button type="button" class="view-button" title="View user details"
                                            onclick="openUserModal(<?php echo $userIndex; ?>);"><i
                                                class="bi bi-eye-fill"></i></button>
                                        <button id="ub<?php echo muH($email); ?>" data-user-action
                                            data-rendered-active="<?php echo $isActive ? "1" : "0"; ?>" type="button"
                                            onclick='blockUser(<?php echo muJs($email); ?>);'
                                            class="btn <?php echo $isActive ? "btn-danger" : "btn-success"; ?>"><i
                                                class="bi <?php echo $isActive ? "bi-person-slash" : "bi-person-check"; ?>"></i>
                                            <?php echo $isActive ? "Block" : "Unblock"; ?></button>
                                    </div>
                                </td>
                            </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
                <div id="searchEmpty" class="search-empty" hidden><i class="bi bi-search"></i>No matching users on this
                    page.</div>
                <?php } else { ?>
                <div class="users-empty"><i class="bi bi-people"></i><strong class="d-block mb-1">No users
                        found</strong>There are no customer accounts to display yet.</div>
                <?php } ?>

                <footer class="list-footer">
                    <p id="listSummary">Showing
                        <?php echo number_format($firstShown); ?>–<?php echo number_format($lastShown); ?> of
                        <?php echo number_format($totalUsers); ?> users</p>
                    <?php if ($totalPages > 1) { ?>
                    <nav aria-label="User pages">
                        <ul class="pagination">
                            <li class="page-item <?php echo $currentPage <= 1 ? "disabled" : ""; ?>"><a
                                    class="page-link"
                                    href="<?php echo $currentPage <= 1 ? "#" : "?page=" . ($currentPage - 1); ?>"
                                    aria-label="Previous"><i class="bi bi-chevron-left"></i></a></li>
                            <?php for ($page = 1; $page <= $totalPages; $page++) {
                                    if ($totalPages > 7 && $page > 2 && $page < $totalPages - 1 && abs($page - $currentPage) > 1) {
                                        if ($page === 3 || $page === $totalPages - 2) { ?>
                            <li class="page-item disabled"><span class="page-link">…</span></li>
                            <?php }
                                        continue;
                                    } ?>
                            <li class="page-item <?php echo $page === $currentPage ? "active" : ""; ?>"><a
                                    class="page-link" href="?page=<?php echo $page; ?>"><?php echo $page; ?></a></li>
                            <?php } ?>
                            <li class="page-item <?php echo $currentPage >= $totalPages ? "disabled" : ""; ?>"><a
                                    class="page-link"
                                    href="<?php echo $currentPage >= $totalPages ? "#" : "?page=" . ($currentPage + 1); ?>"
                                    aria-label="Next"><i class="bi bi-chevron-right"></i></a></li>
                        </ul>
                    </nav>
                    <?php } ?>
                </footer>
            </section>
        </main>
    </div>

    <?php foreach ($users as $userIndex => $user) {
        $email = (string)($user["email"] ?? "");
        $mobile = (string)($user["mobile"] ?? "—");
        $displayName = (string)($user["display_name"] ?? "User");
        $imagePath = (string)($user["image_path"] ?? "");
        $dateParts = $user["date_parts"] ?? array("—", "");
        $isActive = !empty($user["is_active"]);
    ?>
    <div class="modal fade detail-modal" id="viewUserModal<?php echo $userIndex; ?>" tabindex="-1"
        aria-labelledby="viewUserModalTitle<?php echo $userIndex; ?>" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="viewUserModalTitle<?php echo $userIndex; ?>"><i
                            class="bi bi-person-vcard-fill me-2"></i>User Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="detail-profile">
                        <span class="detail-avatar<?php echo $imagePath !== "" ? " has-image" : ""; ?>"><span
                                class="detail-initials"><?php echo muH($user["initials"] ?? "U"); ?></span><?php if ($imagePath !== "") { ?><img
                                src="<?php echo muH($imagePath); ?>" alt="<?php echo muH($displayName); ?>"
                                onerror="this.remove();this.parentElement.classList.remove('has-image');"><?php } ?></span>
                        <span><strong><?php echo muH($displayName); ?></strong><small><?php echo muH($email); ?></small></span>
                    </div>
                    <div class="detail-row"><span class="detail-label">Full name</span><span
                            class="detail-value"><?php echo muH($displayName); ?></span></div>
                    <div class="detail-row"><span class="detail-label">Email</span><span
                            class="detail-value"><?php echo muH($email); ?></span></div>
                    <div class="detail-row"><span class="detail-label">Mobile</span><span
                            class="detail-value"><?php echo muH($mobile !== "" ? $mobile : "—"); ?></span></div>
                    <div class="detail-row"><span class="detail-label">Joined</span><span
                            class="detail-value"><?php echo muH($dateParts[0]); ?><?php echo $dateParts[1] !== "" ? " at " . muH($dateParts[1]) : ""; ?></span>
                    </div>
                    <div class="detail-row"><span class="detail-label">Status</span><span class="detail-value"><span
                                class="status-pill <?php echo $isActive ? "active" : "blocked"; ?>"><i
                                    class="bi <?php echo $isActive ? "bi-check-circle-fill" : "bi-lock-fill"; ?>"></i><?php echo $isActive ? "Active" : "Blocked"; ?></span></span>
                    </div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-secondary"
                        data-bs-dismiss="modal">Close</button></div>
            </div>
        </div>
    </div>
    <?php } ?>

    <script src="bootstrap.bundle.js"></script>
    <script src="script.js"></script>
    <script>
    (function() {
        var sidebar = document.getElementById("sidebar");
        var backdrop = document.getElementById("backdrop");
        var openSidebar = document.getElementById("openSidebar");
        var closeSidebarButton = document.getElementById("closeSidebar");

        function closeSidebar() {
            if (sidebar) {
                sidebar.classList.remove("open");
            }
            if (backdrop) {
                backdrop.classList.remove("show");
            }
        }

        if (openSidebar) {
            openSidebar.addEventListener("click", function() {
                if (sidebar) {
                    sidebar.classList.add("open");
                }
                if (backdrop) {
                    backdrop.classList.add("show");
                }
            });
        }
        if (closeSidebarButton) {
            closeSidebarButton.addEventListener("click", closeSidebar);
        }
        if (backdrop) {
            backdrop.addEventListener("click", closeSidebar);
        }

        window.openUserModal = function(userIndex) {
            var modal = document.getElementById("viewUserModal" + userIndex);
            if (modal && window.bootstrap) {
                bootstrap.Modal.getOrCreateInstance(modal).show();
            }
        };

        var search = document.getElementById("userSearch");
        var rows = Array.prototype.slice.call(document.querySelectorAll("[data-user-row]"));
        var searchEmpty = document.getElementById("searchEmpty");
        var directorySubtext = document.getElementById("directorySubtext");
        var listSummary = document.getElementById("listSummary");
        var originalDirectoryText = directorySubtext ? directorySubtext.textContent : "";
        var originalListText = listSummary ? listSummary.textContent : "";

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
                    var message = visible + (visible === 1 ? " matching user on this page" :
                        " matching users on this page");
                    if (directorySubtext) {
                        directorySubtext.textContent = message;
                    }
                    if (listSummary) {
                        listSummary.textContent = message;
                    }
                } else {
                    if (directorySubtext) {
                        directorySubtext.textContent = originalDirectoryText;
                    }
                    if (listSummary) {
                        listSummary.textContent = originalListText;
                    }
                }
            });
        }

        function readCount(element) {
            return Number((element.textContent || "0").replace(/[^0-9]/g, "")) || 0;
        }

        function updateCount(selector, amount) {
            document.querySelectorAll(selector).forEach(function(element) {
                element.textContent = Math.max(0, readCount(element) + amount).toLocaleString();
            });
        }

        function actionShowsActive(button) {
            var text = (button.textContent || "").toLowerCase();
            if (text.indexOf("unblock") !== -1 || button.classList.contains("btn-success")) {
                return false;
            }
            return true;
        }

        function syncAccessPresentation(button) {
            var activeNow = actionShowsActive(button);
            var previous = button.getAttribute("data-rendered-active") === "1";
            if (activeNow === previous) {
                return;
            }

            button.setAttribute("data-rendered-active", activeNow ? "1" : "0");
            var row = button.closest("[data-user-row]");
            var status = row ? row.querySelector("[data-user-status]") : null;
            if (status) {
                status.className = "status-pill " + (activeNow ? "active" : "blocked");
                status.innerHTML = '<i class="bi ' + (activeNow ? "bi-check-circle-fill" : "bi-lock-fill") +
                    '"></i>' + (activeNow ? "Active" : "Blocked");
            }
            updateCount("[data-active-users-count]", activeNow ? 1 : -1);
            updateCount("[data-blocked-users-count]", activeNow ? -1 : 1);
        }

        document.querySelectorAll("[data-user-action]").forEach(function(button) {
            var observer = new MutationObserver(function() {
                window.setTimeout(function() {
                    syncAccessPresentation(button);
                }, 0);
            });
            observer.observe(button, {
                childList: true,
                subtree: true,
                attributes: true,
                attributeFilter: ["class"]
            });
        });
    }());
    </script>
</body>

</html>