<?php
/*
 * Shared server-side PayHere order helpers.
 *
 * Payment data is created on the server, stored before opening PayHere, and
 * converted to an invoice only after notify.php verifies PayHere's md5sig.
 */

if (!function_exists("payhereOrderConfig")) {
    function payhereOrderConfig()
    {
        $configPath = __DIR__ . DIRECTORY_SEPARATOR . "payhereConfig.php";
        if (!is_file($configPath)) {
            throw new RuntimeException("payhereConfig.php is missing.");
        }

        $config = require $configPath;
        if (!is_array($config)) {
            throw new RuntimeException("PayHere configuration is invalid.");
        }

        $merchantId = trim((string)($config["merchant_id"] ?? ""));
        $merchantSecret = trim((string)($config["merchant_secret"] ?? ""));
        $publicBaseUrl = rtrim(trim((string)($config["public_base_url"] ?? "")), "/");
        $isSandbox = !isset($config["sandbox"]) || $config["sandbox"] !== false;

        if (
            $merchantId === "" ||
            $merchantSecret === "" ||
            strpos($merchantId, "PASTE_") === 0 ||
            strpos($merchantSecret, "PASTE_") === 0
        ) {
            throw new RuntimeException("Set the PayHere merchant ID and merchant secret in payhereConfig.php.");
        }

        $urlParts = parse_url($publicBaseUrl);
        if (
            !$urlParts ||
            strtolower((string)($urlParts["scheme"] ?? "")) !== "https" ||
            empty($urlParts["host"])
        ) {
            throw new RuntimeException("public_base_url must be this project's public HTTPS URL, not localhost.");
        }

        return array(
            "sandbox" => $isSandbox,
            "merchant_id" => $merchantId,
            "merchant_secret" => $merchantSecret,
            "public_base_url" => $publicBaseUrl
        );
    }

    function payhereOrderMoney($value)
    {
        return number_format((float)$value, 2, ".", "");
    }

    function payhereOrderDate()
    {
        return (new DateTime("now", new DateTimeZone("Asia/Colombo")))->format("Y-m-d H:i:s");
    }

    function payhereOrderId()
    {
        return "ORD_" . date("YmdHis") . "_" . bin2hex(random_bytes(4));
    }

    function payhereOrderHash($merchantId, $orderId, $amount, $currency, $merchantSecret)
    {
        return strtoupper(md5(
            $merchantId .
                $orderId .
                payhereOrderMoney($amount) .
                $currency .
                strtoupper(md5($merchantSecret))
        ));
    }

    function payhereOrderTablesExist($conn)
    {
        foreach (array("payhere_order", "payhere_order_item") as $table) {
            $safeTable = $conn->real_escape_string($table);
            $tableRs = $conn->query("SHOW TABLES LIKE '" . $safeTable . "'");
            if (!$tableRs || $tableRs->num_rows !== 1) {
                return false;
            }
        }
        return true;
    }

    function payhereOrderRequireTables($conn)
    {
        if (!payhereOrderTablesExist($conn)) {
            throw new RuntimeException("Run payhere_invoice_setup.sql once in HeidiSQL before starting a PayHere payment.");
        }
    }

    function payhereOrderHasInvoiceSnapshots($conn)
    {
        static $result = null;
        if ($result !== null) {
            return $result;
        }

        $columns = array();
        $columnRs = $conn->query("SHOW COLUMNS FROM `invoice`");
        if ($columnRs) {
            while ($column = $columnRs->fetch_assoc()) {
                $columns[$column["Field"]] = true;
            }
        }

        $result = isset($columns["unit_price"], $columns["delivery_fee"], $columns["food_title"]);
        return $result;
    }

    function payhereOrderCreatePending($conn, $order, $items)
    {
        payhereOrderRequireTables($conn);

        $orderId = trim((string)($order["order_id"] ?? ""));
        $orderType = trim((string)($order["order_type"] ?? ""));
        $email = trim((string)($order["user_email"] ?? ""));
        $currency = trim((string)($order["currency"] ?? "LKR"));
        $total = payhereOrderMoney($order["total"] ?? 0);

        if (!preg_match('/^[A-Za-z0-9_-]{1,100}$/', $orderId)) {
            throw new RuntimeException("Invalid pending order ID.");
        }
        if (!in_array($orderType, array("buy_now", "cart"), true)) {
            throw new RuntimeException("Invalid pending order type.");
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException("Invalid buyer email.");
        }
        if ($currency !== "LKR" || (float)$total <= 0 || empty($items)) {
            throw new RuntimeException("Invalid pending order amount.");
        }

        $lineTotal = 0;
        foreach ($items as $item) {
            $qty = (int)($item["qty"] ?? 0);
            $foodId = (int)($item["food_id"] ?? 0);
            $itemTotal = (float)($item["line_total"] ?? 0);
            if ($qty < 1 || $foodId < 1 || $itemTotal < 0) {
                throw new RuntimeException("Invalid pending order item.");
            }
            $lineTotal += $itemTotal;
        }
        if (abs(round($lineTotal, 2) - (float)$total) > 0.009) {
            throw new RuntimeException("Pending order totals do not match.");
        }

        $safeOrderId = $conn->real_escape_string($orderId);
        $safeOrderType = $conn->real_escape_string($orderType);
        $safeEmail = $conn->real_escape_string($email);
        $safeCurrency = $conn->real_escape_string($currency);
        $inTransaction = false;

        try {
            $conn->begin_transaction();
            $inTransaction = true;

            $existingRs = $conn->query(
                "SELECT `order_id` FROM `payhere_order` WHERE `order_id`='" . $safeOrderId . "' LIMIT 1 FOR UPDATE"
            );
            if (!$existingRs) {
                throw new RuntimeException("Pending order lookup failed.");
            }
            if ($existingRs->num_rows > 0) {
                throw new RuntimeException("This payment order already exists.");
            }

            $headerSql = "INSERT INTO `payhere_order` " .
                "(`order_id`,`order_type`,`user_email`,`total`,`currency`,`payment_status`,`created_at`,`updated_at`) VALUES (" .
                "'" . $safeOrderId . "','" . $safeOrderType . "','" . $safeEmail . "','" . $total . "','" . $safeCurrency . "','pending',NOW(),NOW())";
            if (!$conn->query($headerSql)) {
                throw new RuntimeException("Could not create the pending payment order.");
            }

            $lineNo = 0;
            foreach ($items as $item) {
                $lineNo++;
                $cartId = (int)($item["cart_id"] ?? 0);
                $foodId = (int)$item["food_id"];
                $title = $conn->real_escape_string((string)($item["food_title"] ?? "Food item"));
                $unitPrice = payhereOrderMoney($item["unit_price"] ?? 0);
                $deliveryFee = payhereOrderMoney($item["delivery_fee"] ?? 0);
                $qty = (int)$item["qty"];
                $itemTotal = payhereOrderMoney($item["line_total"] ?? 0);
                $cartSql = $cartId > 0 ? "'" . $cartId . "'" : "NULL";

                $itemSql = "INSERT INTO `payhere_order_item` " .
                    "(`order_id`,`line_no`,`cart_id`,`food_id`,`food_title`,`unit_price`,`delivery_fee`,`qty`,`line_total`) VALUES (" .
                    "'" . $safeOrderId . "','" . $lineNo . "'," . $cartSql . ",'" . $foodId . "','" . $title . "','" . $unitPrice . "','" . $deliveryFee . "','" . $qty . "','" . $itemTotal . "')";
                if (!$conn->query($itemSql)) {
                    throw new RuntimeException("Could not store the pending payment item.");
                }
            }

            $conn->commit();
            $inTransaction = false;
        } catch (Throwable $error) {
            if ($inTransaction) {
                $conn->rollback();
            }
            throw $error;
        }
    }

    function payhereOrderPaymentStatus($statusCode)
    {
        $map = array(
            2 => "paid",
            0 => "pending",
            -1 => "cancelled",
            -2 => "failed",
            -3 => "chargedback"
        );
        return $map[(int)$statusCode] ?? "unknown";
    }

    function payhereOrderUpdateCallback($conn, $orderId, $paymentStatus, $paymentId, $amount, $currency, $statusCode, $method, $statusMessage)
    {
        $safeOrderId = $conn->real_escape_string($orderId);
        $safeStatus = $conn->real_escape_string($paymentStatus);
        $safePaymentId = $conn->real_escape_string($paymentId);
        $safeAmount = $conn->real_escape_string($amount);
        $safeCurrency = $conn->real_escape_string($currency);
        $safeMethod = $conn->real_escape_string($method);
        $safeMessage = $conn->real_escape_string(substr($statusMessage, 0, 250));

        $sql = "UPDATE `payhere_order` SET " .
            "`payment_status`='" . $safeStatus . "'," .
            "`payhere_payment_id`='" . $safePaymentId . "'," .
            "`payhere_amount`='" . $safeAmount . "'," .
            "`payhere_currency`='" . $safeCurrency . "'," .
            "`payhere_status_code`='" . (int)$statusCode . "'," .
            "`payment_method`='" . $safeMethod . "'," .
            "`status_message`='" . $safeMessage . "'," .
            "`updated_at`=NOW() WHERE `order_id`='" . $safeOrderId . "'";

        if (!$conn->query($sql)) {
            throw new RuntimeException("Could not update the payment status.");
        }
    }

    function payhereOrderCreateInvoice($conn, $invoiceOrderId, $email, $item)
    {
        $safeInvoiceOrderId = $conn->real_escape_string($invoiceOrderId);
        $alreadyRs = $conn->query(
            "SELECT `invoice_id` FROM `invoice` WHERE `order_id`='" . $safeInvoiceOrderId . "' LIMIT 1"
        );
        if ($alreadyRs && $alreadyRs->num_rows > 0) {
            $oldInvoice = $alreadyRs->fetch_assoc();
            return (int)($oldInvoice["invoice_id"] ?? 0);
        }

        $date = payhereOrderDate();
        $safeDate = $conn->real_escape_string($date);
        $safeEmail = $conn->real_escape_string($email);
        $foodId = (int)$item["food_id"];
        $qty = (int)$item["qty"];
        $total = payhereOrderMoney($item["line_total"] ?? 0);
        $unitPrice = payhereOrderMoney($item["unit_price"] ?? 0);
        $deliveryFee = payhereOrderMoney($item["delivery_fee"] ?? 0);
        $safeTitle = $conn->real_escape_string((string)($item["food_title"] ?? "Food item"));

        if (payhereOrderHasInvoiceSnapshots($conn)) {
            $sql = "INSERT INTO `invoice` " .
                "(`order_id`,`date`,`total`,`unit_price`,`delivery_fee`,`qty`,`status`,`user_email`,`food_id`,`food_title`) VALUES (" .
                "'" . $safeInvoiceOrderId . "','" . $safeDate . "','" . $total . "','" . $unitPrice . "','" . $deliveryFee . "','" . $qty . "','1','" . $safeEmail . "','" . $foodId . "','" . $safeTitle . "')";
        } else {
            $sql = "INSERT INTO `invoice` " .
                "(`order_id`,`date`,`total`,`qty`,`status`,`user_email`,`food_id`) VALUES (" .
                "'" . $safeInvoiceOrderId . "','" . $safeDate . "','" . $total . "','" . $qty . "','1','" . $safeEmail . "','" . $foodId . "')";
        }

        if (!$conn->query($sql)) {
            throw new RuntimeException("Could not create the verified invoice.");
        }

        return (int)$conn->insert_id;
    }

    function payhereOrderProcessNotification($conn, $config, $post)
    {
        payhereOrderRequireTables($conn);

        $merchantId = trim((string)($post["merchant_id"] ?? ""));
        $orderId = trim((string)($post["order_id"] ?? ""));
        $paymentId = trim((string)($post["payment_id"] ?? ""));
        $amountRaw = trim((string)($post["payhere_amount"] ?? ""));
        $currency = trim((string)($post["payhere_currency"] ?? ""));
        $statusCodeRaw = trim((string)($post["status_code"] ?? ""));
        $receivedSignature = strtoupper(trim((string)($post["md5sig"] ?? "")));
        $method = trim((string)($post["method"] ?? ""));
        $statusMessage = trim((string)($post["status_message"] ?? ""));

        if ($merchantId !== $config["merchant_id"] || !preg_match('/^[A-Za-z0-9_-]{1,100}$/', $orderId)) {
            throw new RuntimeException("Invalid PayHere notification identifiers.");
        }
        if (!preg_match('/^\d+(?:\.\d{1,2})?$/', $amountRaw) || $currency !== "LKR" || !preg_match('/^-?\d+$/', $statusCodeRaw)) {
            throw new RuntimeException("Invalid PayHere notification values.");
        }

        $expectedSignature = strtoupper(md5(
            $merchantId .
                $orderId .
                $amountRaw .
                $currency .
                $statusCodeRaw .
                strtoupper(md5($config["merchant_secret"]))
        ));

        if ($receivedSignature === "" || !hash_equals($expectedSignature, $receivedSignature)) {
            throw new RuntimeException("PayHere notification signature verification failed.");
        }

        $statusCode = (int)$statusCodeRaw;
        $amount = payhereOrderMoney($amountRaw);
        $inTransaction = false;

        try {
            $conn->begin_transaction();
            $inTransaction = true;

            $safeOrderId = $conn->real_escape_string($orderId);
            $orderRs = $conn->query(
                "SELECT * FROM `payhere_order` WHERE `order_id`='" . $safeOrderId . "' LIMIT 1 FOR UPDATE"
            );
            if (!$orderRs || $orderRs->num_rows !== 1) {
                throw new RuntimeException("Pending PayHere order was not found.");
            }
            $order = $orderRs->fetch_assoc();

            if (
                payhereOrderMoney($order["total"] ?? 0) !== $amount ||
                (string)($order["currency"] ?? "") !== $currency
            ) {
                throw new RuntimeException("PayHere payment amount does not match the pending order.");
            }

            $targetStatus = payhereOrderPaymentStatus($statusCode);
            if ($statusCode !== 2) {
                payhereOrderUpdateCallback(
                    $conn,
                    $orderId,
                    $targetStatus,
                    $paymentId,
                    $amount,
                    $currency,
                    $statusCode,
                    $method,
                    $statusMessage
                );
                $conn->commit();
                $inTransaction = false;
                return array("payment_status" => $targetStatus, "invoices" => array());
            }

            $itemRs = $conn->query(
                "SELECT * FROM `payhere_order_item` WHERE `order_id`='" . $safeOrderId . "' ORDER BY `line_no` ASC FOR UPDATE"
            );
            if (!$itemRs || $itemRs->num_rows < 1) {
                throw new RuntimeException("Pending PayHere order items were not found.");
            }

            $items = array();
            while ($item = $itemRs->fetch_assoc()) {
                $items[] = $item;
            }

            $alreadyCreated = true;
            foreach ($items as $item) {
                if (empty($item["invoice_id"])) {
                    $alreadyCreated = false;
                    break;
                }
            }
            if ($alreadyCreated) {
                payhereOrderUpdateCallback(
                    $conn,
                    $orderId,
                    "paid",
                    $paymentId,
                    $amount,
                    $currency,
                    $statusCode,
                    $method,
                    $statusMessage
                );
                $conn->commit();
                $inTransaction = false;
                return array("payment_status" => "paid", "invoices" => $items);
            }

            /* Lock and validate all stock before writing any invoice. */
            foreach ($items as $item) {
                $foodId = (int)$item["food_id"];
                $qty = (int)$item["qty"];
                $foodRs = $conn->query("SELECT `qty` FROM `food` WHERE `id`='" . $foodId . "' LIMIT 1 FOR UPDATE");
                if (!$foodRs || $foodRs->num_rows !== 1) {
                    throw new RuntimeException("A paid food item no longer exists.");
                }
                $lockedFood = $foodRs->fetch_assoc();
                $availableQty = (int)($lockedFood["qty"] ?? 0);
                if ($availableQty < $qty) {
                    throw new RuntimeException("A paid food item no longer has enough stock.");
                }
            }

            $createdInvoices = array();
            $singleItem = count($items) === 1;
            foreach ($items as $item) {
                $lineNo = (int)$item["line_no"];
                $invoiceOrderId = $singleItem ? $orderId : $orderId . "_L" . $lineNo;
                $invoiceId = payhereOrderCreateInvoice($conn, $invoiceOrderId, (string)$order["user_email"], $item);

                $foodId = (int)$item["food_id"];
                $qty = (int)$item["qty"];
                $stockUpdate = $conn->query(
                    "UPDATE `food` SET `qty`=`qty`-" . $qty . " " .
                        "WHERE `id`='" . $foodId . "' AND `qty` >= " . $qty
                );
                if (!$stockUpdate || $conn->affected_rows !== 1) {
                    throw new RuntimeException("Could not update paid food stock.");
                }

                $safeInvoiceOrderId = $conn->real_escape_string($invoiceOrderId);
                $itemUpdate = $conn->query(
                    "UPDATE `payhere_order_item` SET `invoice_id`='" . $invoiceId . "', " .
                        "`invoice_order_id`='" . $safeInvoiceOrderId . "' " .
                        "WHERE `order_id`='" . $safeOrderId . "' AND `line_no`='" . $lineNo . "'"
                );
                if (!$itemUpdate) {
                    throw new RuntimeException("Could not link the verified invoice.");
                }

                if ((string)($order["order_type"] ?? "") === "cart" && (int)($item["cart_id"] ?? 0) > 0) {
                    $cartId = (int)$item["cart_id"];
                    $safeEmail = $conn->real_escape_string((string)$order["user_email"]);
                    $conn->query(
                        "DELETE FROM `cart` WHERE `cart_id`='" . $cartId . "' " .
                            "AND `user_email`='" . $safeEmail . "'"
                    );
                }

                $item["invoice_id"] = $invoiceId;
                $item["invoice_order_id"] = $invoiceOrderId;
                $createdInvoices[] = $item;
            }

            payhereOrderUpdateCallback(
                $conn,
                $orderId,
                "paid",
                $paymentId,
                $amount,
                $currency,
                $statusCode,
                $method,
                $statusMessage
            );

            $conn->commit();
            $inTransaction = false;
            return array("payment_status" => "paid", "invoices" => $createdInvoices);
        } catch (Throwable $error) {
            if ($inTransaction) {
                $conn->rollback();
            }
            throw $error;
        }
    }
}