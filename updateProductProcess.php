<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "connection.php";
Database::setUpConnection();
$conn = Database::$connection;
header("Content-Type: text/plain; charset=UTF-8");

function updateReply($message)
{
    echo $message;
    exit();
}

/* Resolve an existing food image for safe cleanup after a replacement upload. */
function foodImageFilePath($projectRoot, $storedValue)
{
    $storedValue = trim(str_replace("\\", "/", (string)$storedValue));
    $storedValue = preg_replace('#/+#', '/', $storedValue);
    $filename = basename($storedValue);

    if ($filename === "" || $filename === "." || $filename === "..") {
        return "";
    }

    $candidates = array();
    if (
        (strpos($storedValue, "uploads/") === 0 ||
            strpos($storedValue, "resources/") === 0 ||
            strpos($storedValue, "resource/") === 0) &&
        strpos($storedValue, "../") === false
    ) {
        $candidates[] = $storedValue;
    }

    $candidates[] = "uploads/" . $filename;
    $candidates[] = "resources/food_images/" . $filename;
    $candidates[] = "resources/all_images/" . $filename;
    $candidates[] = "resources/uploads/" . $filename;
    $candidates[] = "resource/food_images/" . $filename;
    $candidates[] = "resource/all_images/" . $filename;

    foreach (array_unique($candidates) as $candidate) {
        $path = $projectRoot . DIRECTORY_SEPARATOR . str_replace(
            "/",
            DIRECTORY_SEPARATOR,
            rawurldecode($candidate)
        );
        if (is_file($path)) {
            return $path;
        }
    }

    return "";
}

if (!isset($_SESSION["p"])) {
    updateReply("No food item selected.");
}

$foodId = filter_var($_SESSION["p"], FILTER_VALIDATE_INT);
$title = trim((string)($_POST["t"] ?? ""));
$qty = filter_var($_POST["q"] ?? null, FILTER_VALIDATE_INT);
$deliveryColombo = filter_var($_POST["dwc"] ?? null, FILTER_VALIDATE_FLOAT);
$deliveryOther = filter_var($_POST["doc"] ?? null, FILTER_VALIDATE_FLOAT);

if ($foodId === false || $foodId < 1) {
    updateReply("Invalid food item.");
}
if ($title === "" || strlen($title) > 255) {
    updateReply("Please enter a valid food title.");
}
if ($qty === false || $qty < 0) {
    updateReply("Quantity must be zero or greater.");
}
if ($deliveryColombo === false || $deliveryColombo < 0 || $deliveryOther === false || $deliveryOther < 0) {
    updateReply("Delivery fees must be valid positive amounts.");
}

/* One canonical storage folder for every new or replaced food image. */
$uploadDirectory = __DIR__ . DIRECTORY_SEPARATOR . "uploads" . DIRECTORY_SEPARATOR;

if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0775, true)) {
    updateReply("Could not create uploads folder.");
}

if (!is_writable($uploadDirectory)) {
    updateReply("uploads folder is not writable.");
}

$safeTitle = $conn->real_escape_string($title);
$newFiles = array();
$allowedMimeTypes = array("image/jpeg", "image/png", "image/webp", "image/gif");
$allowedExtensions = array("jpg", "jpeg", "png", "webp", "gif");

/* Detect whether user actually selected at least one new image. */
$hasNewImage = isset($_FILES["images"]) &&
    isset($_FILES["images"]["name"]) &&
    is_array($_FILES["images"]["name"]) &&
    count($_FILES["images"]["name"]) > 0 &&
    $_FILES["images"]["name"][0] !== "";

if ($hasNewImage) {

    $fileCount = count($_FILES["images"]["name"]);

    if ($fileCount > 5) {
        updateReply("You can upload a maximum of 5 images.");
    }

    for ($i = 0; $i < $fileCount; $i++) {

        $originalName = $_FILES["images"]["name"][$i];
        $tempFile = $_FILES["images"]["tmp_name"][$i];
        $errorCode = $_FILES["images"]["error"][$i];
        $fileSize = $_FILES["images"]["size"][$i];

        if ($errorCode !== UPLOAD_ERR_OK) {
            updateReply("Image upload failed. Error code: " . $errorCode);
        }

        if ($fileSize > 5 * 1024 * 1024) {
            updateReply("Each image must be less than 5 MB.");
        }

        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if (!in_array($extension, $allowedExtensions, true)) {
            updateReply("Only JPG, JPEG, PNG, WEBP, and GIF images are allowed.");
        }

        $mimeType = function_exists("mime_content_type") ? mime_content_type($tempFile) : "";
        if ($mimeType !== "" && !in_array($mimeType, $allowedMimeTypes, true)) {
            updateReply("Selected file is not a valid image.");
        }

        $newName = date("YmdHis") . "_" . bin2hex(random_bytes(6)) . "." . $extension;
        $targetPath = $uploadDirectory . $newName;

        if (!move_uploaded_file($tempFile, $targetPath)) {
            /* Remove files already moved during this request. */
            foreach ($newFiles as $file) {
                if (file_exists($uploadDirectory . $file)) {
                    unlink($uploadDirectory . $file);
                }
            }
            updateReply("Could not save uploaded image. Check the uploads folder.");
        }

        $newFiles[] = $newName;
    }
}

$inTransaction = false;

try {
    $conn->begin_transaction();
    $inTransaction = true;

    $updated = $conn->query(
        "UPDATE `food` SET " .
            "`title`='" . $safeTitle . "', " .
            "`qty`='" . (int)$qty . "', " .
            "`delivery_fee_colombo`='" . number_format((float)$deliveryColombo, 2, ".", "") . "', " .
            "`delivery_fee_other`='" . number_format((float)$deliveryOther, 2, ".", "") . "' " .
            "WHERE `id`='" . (int)$foodId . "'"
    );

    if (!$updated) {
        throw new RuntimeException("Could not update food details.");
    }

    /* Only replace old image records if a new image was selected. */
    if ($hasNewImage) {

        $oldImageRs = $conn->query(
            "SELECT `img_path` FROM `food_image` WHERE `food_id`='" . (int)$foodId . "'"
        );

        if (!$oldImageRs) {
            throw new RuntimeException("Could not read existing food images.");
        }

        $oldImages = array();
        while ($row = $oldImageRs->fetch_assoc()) {
            $oldImages[] = $row["img_path"];
        }

        if (!$conn->query("DELETE FROM `food_image` WHERE `food_id`='" . (int)$foodId . "'")) {
            throw new RuntimeException("Could not remove old image records.");
        }

        foreach ($newFiles as $newFile) {
            /* Store the same canonical relative URL that the Add Product endpoint uses. */
            $storedImagePath = "uploads/" . $newFile;
            $safeFile = $conn->real_escape_string($storedImagePath);
            $inserted = $conn->query(
                "INSERT INTO `food_image` (`food_id`, `img_path`) VALUES " .
                    "('" . (int)$foodId . "', '" . $safeFile . "')"
            );

            if (!$inserted) {
                throw new RuntimeException("Could not save image record.");
            }
        }

        $conn->commit();
        $inTransaction = false;

        /* Delete old physical files only after database save succeeds.
           Do not delete the default add_p.png file. */
        foreach ($oldImages as $oldImage) {
            if (basename($oldImage) === "add_p.png") {
                continue;
            }

            $oldPath = foodImageFilePath(__DIR__, $oldImage);
            if ($oldPath !== "" && is_file($oldPath)) {
                @unlink($oldPath);
            }
        }
    } else {
        /* No new image: keep the old image and only update title/qty/delivery. */
        $conn->commit();
        $inTransaction = false;
    }

    updateReply("Product updated successfully!");
} catch (Throwable $error) {

    if ($inTransaction) {
        $conn->rollback();
    }

    /* Clean newly moved files if database update failed. */
    foreach ($newFiles as $file) {
        $path = $uploadDirectory . $file;
        if (file_exists($path)) {
            @unlink($path);
        }
    }

    error_log("updateProductProcess.php: " . $error->getMessage());
    updateReply("Could not update product. Please try again.");
}
