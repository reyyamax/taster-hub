<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "connection.php";
Database::setUpConnection();
$conn = Database::$connection;

header("Content-Type: text/plain; charset=UTF-8");

function feedbackReply($message)
{
    echo $message;
    exit();
}

if (!isset($_SESSION["u"]["email"])) {
    feedbackReply("Please login first.");
}

$buyerEmail = trim((string)$_SESSION["u"]["email"]);
$foodId = filter_var($_POST["pid"] ?? null, FILTER_VALIDATE_INT);
$type = filter_var($_POST["t"] ?? null, FILTER_VALIDATE_INT);
$feed = trim((string)($_POST["f"] ?? ""));

if (!filter_var($buyerEmail, FILTER_VALIDATE_EMAIL)) {
    feedbackReply("Invalid login session.");
}

if ($foodId === false || $foodId < 1) {
    feedbackReply("Invalid food item.");
}

if ($type === false || !in_array((int)$type, array(1, 2, 3), true)) {
    feedbackReply("Please select Good, Average, or Bad.");
}

if ($feed === "" || strlen($feed) > 500) {
    feedbackReply("Feedback must contain 1 to 500 characters.");
}

$safeEmail = $conn->real_escape_string($buyerEmail);
$safeFeed = $conn->real_escape_string($feed);

/*
  Customer can provide feedback only for a food item
  they have purchased.
*/
$purchaseRs = $conn->query(
    "SELECT `invoice_id`
     FROM `invoice`
     WHERE `food_id`='" . (int)$foodId . "'
     AND `user_email`='" . $safeEmail . "'
     LIMIT 1"
);

if (!$purchaseRs || $purchaseRs->num_rows === 0) {
    feedbackReply("Purchase record not found. Please create a new test order first.");
}

$date = (new DateTime("now", new DateTimeZone("Asia/Colombo")))
    ->format("Y-m-d H:i:s");

/*
  Your table has food_id, not product_id.
  One user can update their feedback for the same food.
*/
$oldFeedbackRs = $conn->query(
    "SELECT `feed_id`
     FROM `feedback`
     WHERE `food_id`='" . (int)$foodId . "'
     AND `user_email`='" . $safeEmail . "'
     LIMIT 1"
);

if ($oldFeedbackRs && $oldFeedbackRs->num_rows > 0) {

    $saved = $conn->query(
        "UPDATE `feedback`
         SET
            `type`='" . (int)$type . "',
            `date`='" . $date . "',
            `feed`='" . $safeFeed . "'
         WHERE `food_id`='" . (int)$foodId . "'
         AND `user_email`='" . $safeEmail . "'"
    );
} else {

    $saved = $conn->query(
        "INSERT INTO `feedback`
        (`type`, `date`, `feed`, `user_email`, `food_id`)
        VALUES
        (
            '" . (int)$type . "',
            '" . $date . "',
            '" . $safeFeed . "',
            '" . $safeEmail . "',
            '" . (int)$foodId . "'
        )"
    );
}

if (!$saved) {
    error_log("saveFeedbackProcess.php: " . $conn->error);
    feedbackReply("Could not save feedback.");
}

feedbackReply("success");