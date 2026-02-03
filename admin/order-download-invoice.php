<?php
/**
 * Download Invoice Preview (Admin)
 * BG Technologies Equipment Tracking System
 *
 * Generates and downloads invoice PDF without closing order or sending email.
 */

require_once __DIR__ . '/../includes/header.php';
requireAdmin();

// Get order ID
$orderId = (int) ($_GET['id'] ?? 0);

if (!$orderId) {
    redirectWithMessage('/admin/orders.php', 'error', 'Order not found.');
}

// Get order data
$order = getOrderById($orderId);

if (!$order) {
    redirectWithMessage('/admin/orders.php', 'error', 'Order not found.');
}

// Validate order can generate invoice
$errors = canCloseOrder($orderId);

// For preview, we only check if there's equipment (not necessarily all with prices)
$equipment = getOrderEquipment($orderId);
if (empty($equipment)) {
    redirectWithMessage('/admin/order-edit.php?id=' . $orderId, 'error', 'Cannot generate invoice: Order has no equipment.');
}

// Include invoice generation functions
require_once __DIR__ . '/../includes/invoice-pdf.php';

// Generate invoice HTML
$total = calculateOrderTotal($orderId);
$html = generateInvoiceHTML($order, $equipment, $total);

// Set headers for PDF download
$filename = 'invoice_' . $order['order_number'] . '.pdf';

// Check if wkhtmltopdf is available for real PDF
$wkhtmltopdfAvailable = false;
$output = [];
$returnCode = 0;
exec("which wkhtmltopdf 2>/dev/null", $output, $returnCode);
if ($returnCode === 0) {
    $wkhtmltopdfAvailable = true;
}

if ($wkhtmltopdfAvailable) {
    // Generate real PDF using wkhtmltopdf
    $tempHtml = tempnam(sys_get_temp_dir(), 'invoice_') . '.html';
    $tempPdf = tempnam(sys_get_temp_dir(), 'invoice_') . '.pdf';

    file_put_contents($tempHtml, $html);

    $cmd = sprintf(
        'wkhtmltopdf --quiet --page-size A4 --margin-top 10mm --margin-bottom 10mm --margin-left 10mm --margin-right 10mm %s %s 2>&1',
        escapeshellarg($tempHtml),
        escapeshellarg($tempPdf)
    );

    exec($cmd, $output, $returnCode);

    if ($returnCode === 0 && file_exists($tempPdf)) {
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($tempPdf));
        header('Cache-Control: private, max-age=0, must-revalidate');
        header('Pragma: public');

        readfile($tempPdf);

        // Cleanup
        @unlink($tempHtml);
        @unlink($tempPdf);
        exit;
    }

    // Cleanup on failure
    @unlink($tempHtml);
    @unlink($tempPdf);
}

// Fallback: Download as HTML (browser can print to PDF)
header('Content-Type: text/html; charset=UTF-8');
header('Content-Disposition: attachment; filename="invoice_' . $order['order_number'] . '.html"');
header('Cache-Control: private, max-age=0, must-revalidate');
header('Pragma: public');

echo $html;
exit;
