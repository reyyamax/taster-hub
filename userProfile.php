<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "connection.php";
Database::setUpConnection();
$conn = Database::$connection;

function profileH($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function profileImageUrl($storedPath)
{
    $storedPath = trim(str_replace("\\", "/", (string)$storedPath));
    $storedPath = preg_replace('#/+#', '/', $storedPath);

    if ($storedPath === "") {
        return "resources/logo.png";
    }

    if (preg_match('#^(https?://|data:)#i', $storedPath)) {
        return $storedPath;
    }

    $filename = basename($storedPath);
    $candidates = array($storedPath);
    if (strpos($storedPath, "resources/") !== 0) {
        $candidates[] = "resources/profile_images/" . rawurlencode($filename);
        $candidates[] = "resources/profile_img/" . rawurlencode($filename);
        $candidates[] = "resources/all_images/" . rawurlencode($filename);
    }

    foreach ($candidates as $candidate) {
        $diskPath = __DIR__ . DIRECTORY_SEPARATOR . str_replace("/", DIRECTORY_SEPARATOR, rawurldecode($candidate));
        if (is_file($diskPath)) {
            return $candidate;
        }
    }

    return $candidates[0] ?? "resources/logo.png";
}

function profileDate($value)
{
    $time = strtotime((string)$value);
    return $time ? date("d M Y, h:i A", $time) : ((string)$value ?: "Not available");
}

if (!isset($_SESSION["u"]["email"])) {
    header("Location: home.php");
    exit();
}

$email = trim((string)$_SESSION["u"]["email"]);
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header("Location: home.php");
    exit();
}
$safeEmail = $conn->real_escape_string($email);

$userRs = Database::search("SELECT * FROM `user` WHERE `email`='" . $safeEmail . "' LIMIT 1");
if (!$userRs || $userRs->num_rows !== 1) {
    unset($_SESSION["u"]);
    header("Location: home.php");
    exit();
}
$user = $userRs->fetch_assoc();

$profilePath = "resources/logo.png";
$imageRs = Database::search("SELECT `path` FROM `profile_img` WHERE `user_email`='" . $safeEmail . "' LIMIT 1");
if ($imageRs && $imageRs->num_rows > 0) {
    $image = $imageRs->fetch_assoc();
    $profilePath = profileImageUrl($image["path"] ?? "");
}

$address = array();
$addressRs = Database::search(
    "SELECT a.*, c.`city_id` AS selected_city_id, d.`district_id` AS selected_district_id, " .
        "p.`province_id` AS selected_province_id " .
        "FROM `user_has_address` a " .
        "LEFT JOIN `city` c ON a.`city_city_id`=c.`city_id` " .
        "LEFT JOIN `district` d ON c.`district_district_id`=d.`district_id` " .
        "LEFT JOIN `province` p ON d.`province_province_id`=p.`province_id` " .
        "WHERE a.`user_email`='" . $safeEmail . "' LIMIT 1"
);
if ($addressRs && $addressRs->num_rows > 0) {
    $address = $addressRs->fetch_assoc();
}

$provinceRs = Database::search("SELECT `province_id`, `province_name` FROM `province` ORDER BY `province_name` ASC");
$districtRs = Database::search("SELECT `district_id`, `district_name` FROM `district` ORDER BY `district_name` ASC");
$cityRs = Database::search("SELECT `city_id`, `city_name` FROM `city` ORDER BY `city_name` ASC");

$firstName = (string)($user["first_name"] ?? "");
$lastName = (string)($user["last_name"] ?? "");
$fullName = trim($firstName . " " . $lastName);
if ($fullName === "") {
    $fullName = "Taster Hub Member";
}
$initials = strtoupper(substr($firstName, 0, 1) . substr($lastName, 0, 1));
if ($initials === "") {
    $initials = "TH";
}

include "header.php";
?>

<style>
:root {
    --profile-ink: #172033;
    --profile-muted: #667085;
    --profile-line: #e3e9f1;
    --profile-blue: #126de0;
    --profile-purple: #6b3cc3;
    --profile-gold: #f6b928;
    --profile-bg: #f5f7fb;
}

body {
    background: var(--profile-bg);
}

.profile-page {
    max-width: 1240px;
    margin: 0 auto;
    padding: 34px 18px 66px;
}

.profile-hero {
    position: relative;
    overflow: hidden;
    min-height: 184px;
    padding: clamp(25px, 4vw, 39px);
    border-radius: 22px;
    color: #fff;
    background: linear-gradient(120deg, #17355e 0%, #196dce 54%, #6d40c5 100%);
    box-shadow: 0 16px 38px rgba(27, 83, 172, .22);
}

.profile-hero::before,
.profile-hero::after {
    position: absolute;
    border-radius: 50%;
    content: "";
    pointer-events: none;
}

.profile-hero::before {
    width: 340px;
    height: 340px;
    top: -230px;
    right: -80px;
    border: 37px solid rgba(255, 255, 255, .1);
}

.profile-hero::after {
    width: 170px;
    height: 170px;
    right: 208px;
    bottom: -120px;
    background: rgba(255, 255, 255, .07);
}

.profile-hero-content {
    position: relative;
    z-index: 1;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 24px;
}

.profile-kicker {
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

.profile-hero h1 {
    margin: 0;
    font-size: clamp(28px, 4vw, 42px);
    font-weight: 800;
    letter-spacing: -1.2px;
}

.profile-hero p {
    max-width: 625px;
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
    font-size: 42px;
}

.profile-shell {
    display: grid;
    grid-template-columns: 310px minmax(0, 1fr);
    overflow: hidden;
    margin-top: 25px;
    border: 1px solid var(--profile-line);
    border-radius: 21px;
    background: #fff;
    box-shadow: 0 13px 30px rgba(16, 24, 40, .075);
}

.profile-aside {
    position: relative;
    overflow: hidden;
    padding: 34px 26px;
    color: #fff;
    background: linear-gradient(155deg, #203d57, #253f57 54%, #1c2f43);
    text-align: center;
}

.profile-aside::after {
    position: absolute;
    width: 250px;
    height: 250px;
    right: -155px;
    bottom: -155px;
    border: 35px solid rgba(255, 255, 255, .06);
    border-radius: 50%;
    content: "";
}

.avatar-wrap {
    position: relative;
    z-index: 1;
    width: 136px;
    height: 136px;
    margin: 0 auto;
}

.profile-avatar {
    width: 136px;
    height: 136px;
    overflow: hidden;
    border: 4px solid var(--profile-gold);
    border-radius: 50%;
    background: #edf4ff;
    box-shadow: 0 9px 20px rgba(0, 0, 0, .23);
}

.profile-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.avatar-initials {
    display: none;
    width: 100%;
    height: 100%;
    place-items: center;
    color: #1f5ea5;
    background: #e9f2ff;
    font-size: 35px;
    font-weight: 800;
}

.profile-avatar.empty img {
    display: none;
}

.profile-avatar.empty .avatar-initials {
    display: grid;
}

.avatar-edit {
    position: absolute;
    right: -3px;
    bottom: 2px;
    display: grid;
    width: 37px;
    height: 37px;
    place-items: center;
    border: 3px solid #223a51;
    border-radius: 50%;
    color: #1c2f43;
    background: var(--profile-gold);
    cursor: pointer;
    transition: .2s;
}

.avatar-edit:hover {
    background: #ffd65c;
    transform: scale(1.08);
}

.profile-aside h2 {
    position: relative;
    z-index: 1;
    margin: 19px 0 5px;
    font-size: 21px;
    font-weight: 800;
}

.profile-email {
    position: relative;
    z-index: 1;
    overflow: hidden;
    margin: 0;
    color: #c9d5e1;
    font-size: 12px;
    white-space: nowrap;
    text-overflow: ellipsis;
}

.account-badge {
    position: relative;
    z-index: 1;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    margin-top: 17px;
    padding: 7px 10px;
    border: 1px solid rgba(255, 255, 255, .13);
    border-radius: 999px;
    color: #d7ffeb;
    background: rgba(15, 157, 101, .17);
    font-size: 11px;
    font-weight: 800;
}

.aside-divider {
    position: relative;
    z-index: 1;
    margin: 25px 0;
    border-color: rgba(255, 255, 255, .13);
}

.aside-stat {
    position: relative;
    z-index: 1;
    display: flex;
    align-items: center;
    gap: 11px;
    padding: 12px;
    border: 1px solid rgba(255, 255, 255, .10);
    border-radius: 11px;
    background: rgba(255, 255, 255, .06);
    text-align: left;
}

.aside-stat+.aside-stat {
    margin-top: 10px;
}

.aside-stat i {
    color: var(--profile-gold);
    font-size: 19px;
}

.aside-stat span {
    display: block;
    color: #b8c5d3;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: .04em;
    text-transform: uppercase;
}

.aside-stat strong {
    display: block;
    overflow: hidden;
    max-width: 180px;
    margin-top: 3px;
    color: #fff;
    font-size: 12px;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.profile-content {
    padding: clamp(20px, 3vw, 34px);
}

.content-head {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 15px;
    margin-bottom: 27px;
    padding-bottom: 20px;
    border-bottom: 1px solid var(--profile-line);
}

.content-head h2 {
    margin: 0;
    color: var(--profile-ink);
    font-size: 23px;
    font-weight: 800;
}

.content-head p {
    margin: 5px 0 0;
    color: var(--profile-muted);
    font-size: 13px;
}

.security-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 7px 10px;
    border-radius: 999px;
    color: #087443;
    background: #dcfae6;
    font-size: 11px;
    font-weight: 800;
    white-space: nowrap;
}

.profile-section {
    margin-top: 29px;
}

.profile-section:first-of-type {
    margin-top: 0;
}

.section-heading {
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 0 0 17px;
    color: var(--profile-ink);
    font-size: 17px;
    font-weight: 800;
}

.section-icon {
    display: grid;
    width: 31px;
    height: 31px;
    place-items: center;
    border-radius: 9px;
    color: var(--profile-blue);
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
    border: 1px solid #d9e1eb;
    border-radius: 10px;
    color: #172033;
    box-shadow: none;
}

.form-control:focus,
.form-select:focus {
    border-color: #3b82f6;
    box-shadow: 0 0 0 .22rem rgba(59, 130, 246, .13);
}

.form-control:disabled {
    opacity: 1;
    color: #667085;
    background: #f4f6f8;
}

.input-group-text {
    min-width: 47px;
    justify-content: center;
    border-color: #d9e1eb;
    border-radius: 10px 0 0 10px;
    color: #1769e0;
    background: #f8fafc;
}

.input-group .form-control {
    border-radius: 0 10px 10px 0;
}

.password-input {
    letter-spacing: 3px;
}

.save-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 18px;
    margin-top: 31px;
    padding-top: 23px;
    border-top: 1px solid var(--profile-line);
}

.save-help {
    color: #667085;
    font-size: 12px;
    line-height: 1.5;
}

.save-help i {
    color: #15985d;
}

.save-btn {
    min-width: 178px;
    min-height: 47px;
    border: 0;
    border-radius: 10px;
    color: #fff;
    background: linear-gradient(135deg, #168958, #079669);
    box-shadow: 0 8px 15px rgba(7, 150, 105, .22);
    font-weight: 800;
    transition: .2s;
}

.save-btn:hover {
    color: #fff;
    background: linear-gradient(135deg, #087a45, #057d57);
    transform: translateY(-2px);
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

.page-toast i {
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

@media(max-width:900px) {
    .profile-shell {
        grid-template-columns: 1fr;
    }

    .profile-aside {
        padding: 30px 22px;
    }

    .aside-stat-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 10px;
        max-width: 600px;
        margin: 0 auto;
    }

    .aside-stat+.aside-stat {
        margin-top: 0;
    }
}

.profile-hero {
    margin-top: 4px;
}

@media(max-width:700px) {
    .profile-page {
        padding: 20px 12px 42px;
    }

    .profile-hero-content {
        align-items: flex-start;
    }

    .hero-icon {
        display: none;
    }

    .profile-content {
        padding: 20px 17px;
    }

    .content-head {
        align-items: flex-start;
        flex-direction: column;
        gap: 10px;
    }

    .save-row {
        align-items: stretch;
        flex-direction: column;
    }

    .save-btn {
        width: 100%;
    }

    .aside-stat-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<main class="profile-page">
    <section class="profile-hero">
        <div class="profile-hero-content">
            <div><span class="profile-kicker"><i class="bi bi-person-gear"></i> Account settings</span>
                <h1>Manage your profile</h1>
                <p>Keep your personal details and delivery address accurate for smoother food ordering and delivery.</p>
            </div>
            <div class="hero-icon" aria-hidden="true"><i class="bi bi-person-vcard-fill"></i></div>
        </div>
    </section>

    <section class="profile-shell">
        <aside class="profile-aside">
            <div class="avatar-wrap">
                <div id="profileAvatarWrap" class="profile-avatar"><img id="profileAvatar"
                        src="<?php echo profileH($profilePath); ?>"
                        alt="<?php echo profileH($fullName); ?> profile photo"
                        onerror="this.parentElement.classList.add('empty');"><span
                        class="avatar-initials"><?php echo profileH($initials); ?></span></div>
                <label for="profileimage" class="avatar-edit" title="Change profile photo"
                    aria-label="Change profile photo"><i class="bi bi-camera-fill"></i></label>
            </div>
            <input type="file" id="profileimage" accept="image/jpeg,image/png,image/webp,image/gif" class="d-none">
            <h2><?php echo profileH($fullName); ?></h2>
            <p class="profile-email" title="<?php echo profileH($email); ?>"><?php echo profileH($email); ?></p>
            <span class="account-badge"><i class="bi bi-patch-check-fill"></i> Verified account</span>
            <hr class="aside-divider">
            <div class="aside-stat-grid">
                <div class="aside-stat"><i class="bi bi-calendar2-check"></i>
                    <div><span>Member
                            since</span><strong><?php echo profileH(profileDate($user["joined_date"] ?? "")); ?></strong>
                    </div>
                </div>
                <div class="aside-stat"><i class="bi bi-envelope-at-fill"></i>
                    <div><span>Account email</span><strong
                            title="<?php echo profileH($email); ?>"><?php echo profileH($email); ?></strong></div>
                </div>
            </div>
        </aside>

        <form id="profileForm" class="profile-content" onsubmit="event.preventDefault(); saveProfileChanges();"
            novalidate>
            <div class="content-head">
                <div>
                    <h2>Profile settings</h2>
                    <p>Update your contact information and delivery address below.</p>
                </div><span class="security-pill"><i class="bi bi-shield-check"></i> Your details are protected</span>
            </div>

            <section class="profile-section">
                <h3 class="section-heading"><span class="section-icon"><i class="bi bi-person-fill"></i></span> Personal
                    details</h3>
                <div class="row g-3">
                    <div class="col-md-6"><label for="first_name" class="form-label">First name</label>
                        <div class="input-group"><span class="input-group-text"><i
                                    class="bi bi-person"></i></span><input id="first_name" type="text"
                                class="form-control" maxlength="80" value="<?php echo profileH($firstName); ?>"
                                required></div>
                    </div>
                    <div class="col-md-6"><label for="last_name" class="form-label">Last name</label>
                        <div class="input-group"><span class="input-group-text"><i
                                    class="bi bi-person"></i></span><input id="last_name" type="text"
                                class="form-control" maxlength="80" value="<?php echo profileH($lastName); ?>" required>
                        </div>
                    </div>
                    <div class="col-md-6"><label for="mobile" class="form-label">Mobile number</label>
                        <div class="input-group"><span class="input-group-text"><i
                                    class="bi bi-telephone"></i></span><input id="mobile" type="tel"
                                class="form-control" maxlength="20"
                                value="<?php echo profileH($user["mobile"] ?? ""); ?>" placeholder="07XXXXXXXX"></div>
                    </div>
                    <div class="col-md-6"><label class="form-label">Password</label>
                        <div class="input-group"><span class="input-group-text"><i
                                    class="bi bi-lock-fill"></i></span><input type="password"
                                class="form-control password-input" value="Protected" readonly
                                aria-label="Password is protected and is not shown here"><span
                                class="input-group-text"><i class="bi bi-shield-lock-fill"></i></span></div>
                        <div class="form-text">For security, your password is never displayed on this page.</div>
                    </div>
                    <div class="col-md-6"><label class="form-label">Email address</label>
                        <div class="input-group"><span class="input-group-text"><i
                                    class="bi bi-envelope"></i></span><input type="email" class="form-control"
                                value="<?php echo profileH($email); ?>" readonly></div>
                    </div>
                    <div class="col-md-6"><label class="form-label">Registered date</label>
                        <div class="input-group"><span class="input-group-text"><i
                                    class="bi bi-calendar3"></i></span><input type="text" class="form-control"
                                value="<?php echo profileH(profileDate($user["joined_date"] ?? "")); ?>" readonly></div>
                    </div>
                </div>
            </section>

            <section class="profile-section">
                <h3 class="section-heading"><span class="section-icon"><i class="bi bi-geo-alt-fill"></i></span>
                    Delivery address</h3>
                <div class="row g-3">
                    <div class="col-12"><label for="line1" class="form-label">Address line 01</label><input id="line1"
                            type="text" class="form-control" maxlength="160"
                            value="<?php echo profileH($address["line1"] ?? ""); ?>"
                            placeholder="House number and street"></div>
                    <div class="col-12"><label for="line2" class="form-label">Address line 02 <span
                                class="text-secondary fw-normal">(optional)</span></label><input id="line2" type="text"
                            class="form-control" maxlength="160"
                            value="<?php echo profileH($address["line2"] ?? ""); ?>"
                            placeholder="Apartment, area, or landmark"></div>
                    <div class="col-md-4"><label for="province" class="form-label">Province</label><select
                            class="form-select" id="province">
                            <option value="0">Select province</option>
                            <?php if ($provinceRs) {
                                while ($province = $provinceRs->fetch_assoc()) { ?><option
                                value="<?php echo (int)$province["province_id"]; ?>"
                                <?php echo (int)($address["selected_province_id"] ?? 0) === (int)$province["province_id"] ? "selected" : ""; ?>>
                                <?php echo profileH($province["province_name"]); ?></option><?php }
                                                                                            } ?>
                        </select></div>
                    <div class="col-md-4"><label for="district" class="form-label">District</label><select
                            class="form-select" id="district">
                            <option value="0">Select district</option>
                            <?php if ($districtRs) {
                                while ($district = $districtRs->fetch_assoc()) { ?><option
                                value="<?php echo (int)$district["district_id"]; ?>"
                                <?php echo (int)($address["selected_district_id"] ?? 0) === (int)$district["district_id"] ? "selected" : ""; ?>>
                                <?php echo profileH($district["district_name"]); ?></option><?php }
                                                                                            } ?>
                        </select></div>
                    <div class="col-md-4"><label for="city" class="form-label">City</label><select class="form-select"
                            id="city">
                            <option value="0">Select city</option>
                            <?php if ($cityRs) {
                                while ($city = $cityRs->fetch_assoc()) { ?><option
                                value="<?php echo (int)$city["city_id"]; ?>"
                                <?php echo (int)($address["selected_city_id"] ?? 0) === (int)$city["city_id"] ? "selected" : ""; ?>>
                                <?php echo profileH($city["city_name"]); ?></option><?php }
                                                                                    } ?>
                        </select></div>
                    <div class="col-md-5"><label for="pcode" class="form-label">Postal code</label>
                        <div class="input-group"><span class="input-group-text"><i
                                    class="bi bi-mailbox2"></i></span><input id="pcode" type="text" inputmode="numeric"
                                maxlength="12" class="form-control"
                                value="<?php echo profileH($address["postal_code"] ?? ""); ?>"
                                placeholder="Example: 80000"></div>
                    </div>
                </div>
            </section>

            <div class="save-row">
                <div class="save-help"><i class="bi bi-info-circle-fill"></i> Select a new profile image using the
                    camera button. Your existing update process will securely save your profile details.</div><button
                    class="btn save-btn" type="submit"><i class="bi bi-check2-circle"></i> Save changes</button>
            </div>
        </form>
    </section>
</main>

<div id="pageToast" class="page-toast" role="status" aria-live="polite"><i id="toastIcon"
        class="bi bi-exclamation-triangle-fill"></i>
    <div><strong id="toastTitle">Notice</strong><span id="toastMessage"></span></div>
</div>

<script>
(function() {
    "use strict";
    var toastTimer;

    function showToast(title, message) {
        var toast = document.getElementById("pageToast");
        document.getElementById("toastTitle").textContent = title;
        document.getElementById("toastMessage").textContent = message;
        toast.classList.add("show");
        window.clearTimeout(toastTimer);
        toastTimer = window.setTimeout(function() {
            toast.classList.remove("show");
        }, 4500);
    }

    window.addEventListener("DOMContentLoaded", function() {
        var imageInput = document.getElementById("profileimage");
        var avatar = document.getElementById("profileAvatar");
        var avatarWrap = document.getElementById("profileAvatarWrap");

        imageInput.addEventListener("change", function() {
            var file = imageInput.files && imageInput.files[0];
            if (!file) {
                return;
            }
            if (["image/jpeg", "image/png", "image/webp", "image/gif"].indexOf(file.type) === -1) {
                imageInput.value = "";
                showToast("Unsupported image",
                    "Please choose a JPG, PNG, WEBP, or GIF profile image.");
                return;
            }
            if (file.size > 5 * 1024 * 1024) {
                imageInput.value = "";
                showToast("Image is too large", "Your profile image must be 5 MB or smaller.");
                return;
            }

            var reader = new FileReader();
            reader.onload = function(event) {
                avatar.src = event.target.result;
                avatarWrap.classList.remove("empty");
            };
            reader.readAsDataURL(file);

            /* Existing project function uploads the selected file to the server. */
            if (typeof window.changeProfileImg === "function") {
                window.changeProfileImg();
            } else {
                showToast("Photo previewed",
                    "The image is ready, but changeProfileImg() was not found in script.js.");
            }
        });

        /* These IDs are exactly the IDs used by the existing updateProfile() function. */
        window.saveProfileChanges = function() {
            var firstName = document.getElementById("first_name").value.trim();
            var lastName = document.getElementById("last_name").value.trim();
            if (firstName.length < 2 || lastName.length < 2) {
                showToast("Check your name", "Please enter both your first and last name.");
                return;
            }

            if (typeof window.updateProfile === "function") {
                window.updateProfile();
            } else {
                showToast("Profile update is unavailable",
                    "Keep your existing updateProfile() function in script.js to save these fields."
                );
            }
        };
    });
}());
</script>

<?php include "footer.php"; ?>