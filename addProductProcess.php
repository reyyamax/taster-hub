<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "connection.php";
Database::setUpConnection();
$conn = Database::$connection;

header("Content-Type: application/json; charset=UTF-8");

function addProductReply($status, $message, $extra = array())
{
    echo json_encode(array_merge(array("status" => $status, "message" => $message), $extra));
    exit();
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    addProductReply("error", "Invalid request method.");
}

if (!isset($_SESSION["u"]["email"]) || trim((string)$_SESSION["u"]["email"]) === "") {
    addProductReply("error", "not_logged_in");
}

$categoryId = filter_var($_POST["category"] ?? null, FILTER_VALIDATE_INT);
$title = trim((string)($_POST["title"] ?? ""));
$qty = filter_var($_POST["qty"] ?? null, FILTER_VALIDATE_INT);
$price = filter_var($_POST["cost"] ?? null, FILTER_VALIDATE_FLOAT);
$deliveryColombo = trim((string)($_POST["dwc"] ?? ""));
$deliveryOther = trim((string)($_POST["doc"] ?? ""));
$email = trim((string)$_SESSION["u"]["email"]);

/* Empty delivery inputs mean free delivery, matching the Add Product form. */
$deliveryColombo = $deliveryColombo === "" ? 0.0 : filter_var($deliveryColombo, FILTER_VALIDATE_FLOAT);
$deliveryOther = $deliveryOther === "" ? 0.0 : filter_var($deliveryOther, FILTER_VALIDATE_FLOAT);

if (
    $categoryId === false || $categoryId < 1 || $title === "" || strlen($title) > 100 ||
    $qty === false || $qty < 1 || $price === false || $price <= 0 ||
    $deliveryColombo === false || $deliveryColombo < 0 ||
    $deliveryOther === false || $deliveryOther < 0
) {
    addProductReply("error", "invalid_input");
}

$uploads = $_FILES["images"] ?? null;
$hasImages = is_array($uploads) && isset($uploads["name"]) && is_array($uploads["name"]) &&
    count($uploads["name"]) > 0 && (string)$uploads["name"][0] !== "";

$allowedExtensions = array("jpg", "jpeg", "png", "webp", "gif");
$allowedMimeTypes = array("image/jpeg", "image/png", "image/webp", "image/gif");
$filesToSave = array();

if ($hasImages) {
    $fileCount = count($uploads["name"]);
    if ($fileCount > 5) {
        addProductReply("error", "You can upload a maximum of 5 images.");
    }

    for ($index = 0; $index < $fileCount; $index++) {
        $originalName = (string)($uploads["name"][$index] ?? "");
        $temporaryPath = (string)($uploads["tmp_name"][$index] ?? "");
        $errorCode = (int)($uploads["error"][$index] ?? UPLOAD_ERR_NO_FILE);
        $fileSize = (int)($uploads["size"][$index] ?? 0);

        if ($errorCode !== UPLOAD_ERR_OK || !is_uploaded_file($temporaryPath)) {
            addProductReply("error", "Image upload failed. Please select the image again.");
        }
        if ($fileSize < 1 || $fileSize > 5 * 1024 * 1024) {
            addProductReply("error", "Each image must be between 1 byte and 5 MB.");
        }

        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if (!in_array($extension, $allowedExtensions, true)) {
            addProductReply("error", "Only JPG, JPEG, PNG, WEBP, and GIF images are allowed.");
        }

        $mimeType = function_exists("mime_content_type") ? mime_content_type($temporaryPath) : "";
        if ($mimeType !== "" && !in_array($mimeType, $allowedMimeTypes, true)) {
            addProductReply("error", "One selected file is not a valid image.");
        }

        $filesToSave[] = array(
            "temporary_path" => $temporaryPath,
            "extension" => $extension
        );
    }
}

/* The one canonical physical directory for food images. */
$uploadsDirectory = __DIR__ . DIRECTORY_SEPARATOR . "uploads" . DIRECTORY_SEPARATOR;
if (!is_dir($uploadsDirectory) && !mkdir($uploadsDirectory, 0775, true)) {
    addProductReply("error", "Could not create the uploads folder.");
}
if (!is_writable($uploadsDirectory)) {
    addProductReply("error", "The uploads folder is not writable.");
}

$movedFiles = array();
$inTransaction = false;

try {
    $conn->begin_transaction();
    $inTransaction = true;

    $foodStatement = $conn->prepare(
        "INSERT INTO `food` " .
            "(`title`, `qty`, `price`, `delivery_fee_colombo`, `delivery_fee_other`, `category_cat_id`, `status_status_id`, `user_email`) " .
            "VALUES (?, ?, ?, ?, ?, ?, 1, ?)"
    );
    if (!$foodStatement) {
        throw new RuntimeException("Could not prepare the food insert.");
    }

    $foodStatement->bind_param(
        "sidddis",
        $title,
        $qty,
        $price,
        $deliveryColombo,
        $deliveryOther,
        $categoryId,
        $email
    );

    if (!$foodStatement->execute()) {
        $foodStatement->close();
        throw new RuntimeException("Could not save the food item.");
    }

    $foodId = (int)$conn->insert_id;
    $foodStatement->close();
    if ($foodId < 1) {
        throw new RuntimeException("Could not identify the saved food item.");
    }

    if ($hasImages) {
        $imageStatement = $conn->prepare(
            "INSERT INTO `food_image` (`food_id`, `img_path`) VALUES (?, ?)"
        );
        if (!$imageStatement) {
            throw new RuntimeException("Could not prepare the image record.");
        }

        foreach ($filesToSave as $file) {
            $filename = "img_" . date("YmdHis") . "_" . bin2hex(random_bytes(8)) . "." . $file["extension"];
            $physicalPath = $uploadsDirectory . $filename;
            $storedPath = "uploads/" . $filename;

            if (!move_uploaded_file($file["temporary_path"], $physicalPath)) {
                $imageStatement->close();
                throw new RuntimeException("Could not save an uploaded image.");
            }
            $movedFiles[] = $physicalPath;

            $imageStatement->bind_param("is", $foodId, $storedPath);
            if (!$imageStatement->execute()) {
                $imageStatement->close();
                throw new RuntimeException("Could not save the image record.");
            }
        }

        $imageStatement->close();
    }

    $conn->commit();
    $inTransaction = false;
    addProductReply("success", "Food item saved successfully.", array("id" => $foodId));
} catch (Throwable $error) {
    if ($inTransaction) {
        $conn->rollback();
    }

    foreach ($movedFiles as $path) {
        if (is_file($path)) {
            @unlink($path);
        }
    }

    error_log("addProductProcess.php: " . $error->getMessage());
    addProductReply("error", "Could not save food. Please try again.");
}