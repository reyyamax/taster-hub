<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "connection.php";
Database::setUpConnection();
$conn = Database::$connection;

function invoiceH($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function invoiceMoney($value)
{
    return number_format((float)$value, 2);
}

function invoiceTableExists($conn, $table)
{
    $safeTable = $conn->real_escape_string($table);
    $tableRs = $conn->query("SHOW TABLES LIKE '" . $safeTable . "'");
    return $tableRs && $tableRs->num_rows === 1;
}

function invoiceError($message)
{
    include "header.php";
    echo '<div class="container py-5"><div class="alert alert-danger text-center shadow-sm">' . invoiceH($message) . '</div><div class="text-center"><a class="btn btn-primary" href="purchasingHistory.php">Back to Purchasing History</a></div></div>';
    include "footer.php";
    exit();
}

if (!isset($_SESSION["u"]["email"])) {
    invoiceError("Please login first.");
}

$buyerEmail = trim((string)$_SESSION["u"]["email"]);
$orderId = trim((string)($_GET["id"] ?? ""));

if (!filter_var($buyerEmail, FILTER_VALIDATE_EMAIL) || !preg_match('/^[A-Za-z0-9_-]{1,100}$/', $orderId)) {
    invoiceError("Invalid invoice request.");
}

$safeEmail = $conn->real_escape_string($buyerEmail);
$safeOrderId = $conn->real_escape_string($orderId);


$invoiceRs = $conn->query(
    "SELECT * FROM `invoice` WHERE `order_id`='" . $safeOrderId . "' " .
        "AND `user_email`='" . $safeEmail . "' LIMIT 1"
);
if (!$invoiceRs || $invoiceRs->num_rows !== 1) {
    invoiceError("Invoice not found or access denied.");
}
$invoice = $invoiceRs->fetch_assoc();
$invoiceId = (int)($invoice["invoice_id"] ?? 0);


$invoiceItems = array();
if ($invoiceId > 0 && invoiceTableExists($conn, "invoice_item")) {
    $itemRs = $conn->query(
        "SELECT * FROM `invoice_item` WHERE `invoice_id`='" . $invoiceId . "' " .
            "ORDER BY `invoice_item_id` ASC"
    );
    if ($itemRs) {
        while ($item = $itemRs->fetch_assoc()) {
            $qty = max(1, (int)($item["qty"] ?? 1));
            $unitPrice = max(0, (float)($item["unit_price"] ?? 0));
            $lineTotal = array_key_exists("line_total", $item)
                ? max(0, (float)$item["line_total"])
                : round($unitPrice * $qty, 2);

            $invoiceItems[] = array(
                "number" => count($invoiceItems) + 1,
                "title" => (string)($item["food_title"] ?? "Food item"),
                "unit_price" => $unitPrice,
                "qty" => $qty,
                "delivery_fee" => max(0, (float)($item["delivery_fee"] ?? 0)),
                "line_total" => $lineTotal
            );
        }
    }
}

$isCartInvoice = !empty($invoiceItems);

if ($isCartInvoice) {
    $subtotal = 0;
    $deliveryFee = 0;
    $totalQty = 0;

    foreach ($invoiceItems as $item) {
        $subtotal += $item["line_total"];
        $deliveryFee += $item["delivery_fee"];
        $totalQty += $item["qty"];
    }

    $subtotal = round($subtotal, 2);
    $deliveryFee = round($deliveryFee, 2);
    $grandTotal = round($subtotal + $deliveryFee, 2);
    $invoiceTitle = !empty($invoice["food_title"])
        ? $invoice["food_title"]
        : "Cart Order (" . count($invoiceItems) . " items)";
} else {
    $foodId = (int)($invoice["food_id"] ?? 0);
    $foodRs = $conn->query("SELECT * FROM `food` WHERE `id`='" . $foodId . "' LIMIT 1");
    $food = ($foodRs && $foodRs->num_rows > 0) ? $foodRs->fetch_assoc() : array();

    $qty = max(1, (int)($invoice["qty"] ?? 1));
    $hasUnitPriceSnapshot = array_key_exists("unit_price", $invoice) && $invoice["unit_price"] !== null;
    $hasDeliverySnapshot = array_key_exists("delivery_fee", $invoice) && $invoice["delivery_fee"] !== null;

    $unitPrice = $hasUnitPriceSnapshot ? (float)$invoice["unit_price"] : (float)($food["price"] ?? 0);
    $lineTotal = round($unitPrice * $qty, 2);
    $savedGrandTotal = (float)($invoice["total"] ?? 0);
    $deliveryFee = $hasDeliverySnapshot ? (float)$invoice["delivery_fee"] : max(0, $savedGrandTotal - $lineTotal);
    $grandTotal = $savedGrandTotal > 0 ? $savedGrandTotal : $lineTotal + $deliveryFee;
    $subtotal = $lineTotal;
    $totalQty = $qty;
    $invoiceTitle = !empty($invoice["food_title"]) ? $invoice["food_title"] : ($food["title"] ?? "Food item");

    $invoiceItems[] = array(
        "number" => 1,
        "title" => $invoiceTitle,
        "unit_price" => $unitPrice,
        "qty" => $qty,
        "delivery_fee" => $deliveryFee,
        "line_total" => $lineTotal
    );
}

$firstName = trim((string)($_SESSION["u"]["first_name"] ?? $_SESSION["u"]["fname"] ?? ""));
$lastName = trim((string)($_SESSION["u"]["last_name"] ?? $_SESSION["u"]["lname"] ?? ""));
$customerName = trim($firstName . " " . $lastName);
if ($customerName === "") {
    $customerName = $buyerEmail;
}

$addressRs = $conn->query("SELECT * FROM `user_has_address` WHERE `user_email`='" . $safeEmail . "' LIMIT 1");
$address = ($addressRs && $addressRs->num_rows > 0) ? $addressRs->fetch_assoc() : array();

$statusMap = array(
    "0" => array("Confirm order", "warning"),
    "1" => array("Waiting to accept", "warning"),
    "2" => array("Accepted", "info"),
    "3" => array("Preparing", "primary"),
    "4" => array("Completed", "success"),
    "5" => array("Cancelled", "danger")
);
$status = $statusMap[(string)($invoice["status"] ?? "1")] ?? array("Processing", "secondary");

$time = strtotime((string)($invoice["date"] ?? ""));
$displayDate = $time ? date("d M Y, h:i A", $time) : ($invoice["date"] ?? "-");

include "header.php";
?>

<style>
.invoice-page {
    max-width: 980px;
    margin: 36px auto 60px;
    padding: 0 16px;
}

.invoice-toolbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 16px;
}

.invoice-sheet {
    padding: 42px;
    border-radius: 20px;
    background: #fff;
    box-shadow: 0 16px 44px rgba(15, 23, 42, .12);
}

.invoice-brand {
    color: #0d6efd;
    font-size: 30px;
    font-weight: 800;
    letter-spacing: -.7px;
}

.invoice-brand i {
    margin-right: 9px;
}

.invoice-copy {
    color: #667085;
    line-height: 1.65;
}

.invoice-label {
    color: #667085;
    font-size: 12px;
    letter-spacing: 1.3px;
    font-weight: 800;
}

.invoice-number {
    margin: 4px 0;
    color: #1d2939;
    font-size: 29px;
    font-weight: 800;
}

.invoice-divider {
    border: 0;
    border-top: 1px solid #e8edf4;
    margin: 29px 0;
}

.invoice-heading {
    color: #667085;
    font-size: 12px;
    letter-spacing: 1px;
    font-weight: 800;
    text-transform: uppercase;
}

.invoice-person {
    margin: 4px 0;
    color: #1d2939;
    font-size: 18px;
    font-weight: 800;
}

.invoice-status {
    display: inline-block;
    padding: 6px 11px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 800;
}

.status-warning {
    background: #fff3cd;
    color: #8a6100;
}

.status-info {
    background: #dff4ff;
    color: #075d82;
}

.status-primary {
    background: #e8f0ff;
    color: #164bb5;
}

.status-success {
    background: #dcfce7;
    color: #166534;
}

.status-danger {
    background: #fee2e2;
    color: #b42318;
}

.status-secondary {
    background: #eaecf0;
    color: #475467;
}

.invoice-table {
    overflow: hidden;
    border: 1px solid #e7ebf1;
    border-radius: 13px;
}

.invoice-table table {
    margin: 0;
}

.invoice-table th {
    padding: 14px 16px;
    border: 0;
    background: #0d6efd;
    color: #fff;
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: .4px;
}

.invoice-table td {
    padding: 17px 16px;
    border-color: #e7ebf1;
    vertical-align: middle;
}

.invoice-summary {
    width: min(380px, 100%);
    margin: 24px 0 0 auto;
}

.summary-row {
    display: flex;
    justify-content: space-between;
    gap: 20px;
    padding: 11px 0;
    border-bottom: 1px dashed #dfe5ee;
    color: #475467;
}

.summary-row.total {
    padding-top: 17px;
    border: 0;
    color: #0d6efd;
    font-size: 20px;
    font-weight: 800;
}

.invoice-thanks {
    margin-top: 38px;
    padding-top: 25px;
    border-top: 1px solid #e8edf4;
    text-align: center;
}

.invoice-thanks h5 {
    color: #0d6efd;
    font-weight: 800;
}

@media(max-width:576px) {
    .invoice-sheet {
        padding: 25px 16px
    }

    .hide-mobile {
        display: none
    }

    .invoice-toolbar {
        align-items: flex-start;
        flex-direction: column
    }
}

@media print {
    body {
        background: #fff !important
    }

    .royal-header,
    .site-footer,
    .invoice-toolbar {
        display: none !important
    }

    .invoice-page {
        margin: 0;
        max-width: none;
        padding: 0
    }

    .invoice-sheet {
        padding: 0;
        border-radius: 0;
        box-shadow: none
    }
}
</style>

<main class="invoice-page" id="invoiceContent">
    <div class="invoice-toolbar">
        <a href="purchasingHistory.php" class="btn btn-outline-primary"><i class="bi bi-arrow-left"></i> Purchasing
            History</a>
        <div class="d-flex gap-2 flex-wrap">
            <button class="btn btn-dark" type="button" onclick="printOrderInvoice()"><i class="bi bi-printer-fill"></i>
                Print</button>
            <button class="btn btn-danger" type="button" onclick="downloadInvoicePdf(this)"><i
                    class="bi bi-file-earmark-pdf-fill"></i> Save as PDF</button>
        </div>
    </div>

    <section class="invoice-sheet">
        <div class="row g-4">
            <div class="col-sm-7">
                <div class="invoice-brand"><i class="bi bi-bag-heart-fill"></i>Taster Hub</div>
                <div class="invoice-copy mt-3">Maradana, Colombo 10<br>+94 112 555448<br>TasterHub@gmail.com</div>
            </div>
            <div class="col-sm-5 text-sm-end">
                <div class="invoice-label">TAX INVOICE</div>
                <div class="invoice-number">#<?php echo invoiceH($invoice["invoice_id"]); ?></div>
                <div class="invoice-copy">Order: <?php echo invoiceH($orderId); ?></div>
                <div class="invoice-copy">Date: <?php echo invoiceH($displayDate); ?></div>
                <div class="mt-2"><span
                        class="invoice-status status-<?php echo invoiceH($status[1]); ?>"><?php echo invoiceH($status[0]); ?></span>
                </div>
            </div>
        </div>

        <hr class="invoice-divider">
        <div class="row g-4">
            <div class="col-md-6">
                <div class="invoice-heading">Billed To</div>
                <p class="invoice-person"><?php echo invoiceH($customerName); ?></p>
                <div class="invoice-copy">
                    <?php echo invoiceH($address["line1"] ?? "Address not available"); ?><br><?php if (!empty($address["line2"])) {
                                                                                                    echo invoiceH($address["line2"]) . "<br>";
                                                                                                } ?><?php echo invoiceH($buyerEmail); ?>
                </div>
            </div>
            <div class="col-md-6 text-md-end">
                <div class="invoice-heading">Payment Details</div>
                <div class="invoice-copy">Items: <?php echo invoiceH(count($invoiceItems)); ?></div>
                <div class="invoice-copy">Quantity: <?php echo invoiceH($totalQty); ?></div>
                <div class="invoice-copy">Status: <?php echo invoiceH($status[0]); ?></div>
            </div>
        </div>

        <div class="table-responsive invoice-table mt-4">
            <table class="table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Food Item</th>
                        <th class="text-end hide-mobile">Unit Price</th>
                        <th class="text-end">Qty</th>
                        <th class="text-end">Line Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($invoiceItems as $item) { ?>
                    <tr>
                        <td><?php echo invoiceH($item["number"]); ?></td>
                        <td><strong><?php echo invoiceH($item["title"]); ?></strong></td>
                        <td class="text-end hide-mobile">Rs. <?php echo invoiceMoney($item["unit_price"]); ?></td>
                        <td class="text-end"><?php echo invoiceH($item["qty"]); ?></td>
                        <td class="text-end"><strong>Rs. <?php echo invoiceMoney($item["line_total"]); ?></strong></td>
                    </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>

        <div class="invoice-summary">
            <div class="summary-row"><span>Subtotal</span><strong>Rs. <?php echo invoiceMoney($subtotal); ?></strong>
            </div>
            <div class="summary-row"><span>Delivery Fee</span><strong>Rs.
                    <?php echo invoiceMoney($deliveryFee); ?></strong></div>
            <div class="summary-row total"><span>Grand Total</span><span>Rs.
                    <?php echo invoiceMoney($grandTotal); ?></span></div>
        </div>

        <div class="invoice-thanks">
            <h5>Thank you for your order!</h5>
            <p class="invoice-copy mb-0">This invoice is computer-generated and valid without a signature.</p>
        </div>
    </section>
</main>

<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script>
function printOrderInvoice() {
    window.print();
}
async function downloadInvoicePdf(button) {
    if (!window.html2canvas || !window.jspdf) {
        alert("PDF library could not be loaded. Use Print and Save as PDF.");
        return;
    }
    const original = button.innerHTML;
    button.disabled = true;
    button.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Preparing...';
    try {
        const content = document.getElementById("invoiceContent");
        const canvas = await html2canvas(content, {
            scale: 2,
            backgroundColor: "#ffffff",
            useCORS: true
        });
        const image = canvas.toDataURL("image/png");
        const {
            jsPDF
        } = window.jspdf;
        const pdf = new jsPDF("p", "pt", "a4");
        const margin = 28,
            pageWidth = pdf.internal.pageSize.getWidth(),
            pageHeight = pdf.internal.pageSize.getHeight();
        const usableHeight = pageHeight - margin * 2,
            imageWidth = pageWidth - margin * 2,
            imageHeight = canvas.height * imageWidth / canvas.width;
        let remaining = imageHeight,
            y = margin;
        pdf.addImage(image, "PNG", margin, y, imageWidth, imageHeight);
        remaining -= usableHeight;
        while (remaining > 0) {
            pdf.addPage();
            y = margin - (imageHeight - remaining);
            pdf.addImage(image, "PNG", margin, y, imageWidth, imageHeight);
            remaining -= usableHeight;
        }
        pdf.save("Invoice_<?php echo (int)$invoice["invoice_id"]; ?>.pdf");
    } catch (error) {
        console.error(error);
        alert("Could not create PDF. Use Print and Save as PDF.");
    } finally {
        button.disabled = false;
        button.innerHTML = original;
    }
}
</script>

<?php include "footer.php"; ?>