<?php
/**
 * Invoice PDF Generator
 * BG Technologies Equipment Tracking System
 *
 * This uses a simple HTML-based approach that can be printed to PDF.
 * For production, consider using TCPDF, FPDF, or Dompdf.
 */

require_once __DIR__ . '/functions.php';

/**
 * Generate Invoice PDF for an order
 *
 * @param int $orderId The order ID
 * @return array ['success' => bool, 'path' => string|null, 'error' => string|null]
 */
function generateInvoicePDF(int $orderId): array {
    $order = getOrderById($orderId);
    if (!$order) {
        return ['success' => false, 'path' => null, 'error' => 'Order not found'];
    }

    $equipment = getOrderEquipment($orderId);
    if (empty($equipment)) {
        return ['success' => false, 'path' => null, 'error' => 'No equipment in order'];
    }

    // Calculate total
    $total = calculateOrderTotal($orderId);

    // Generate HTML content
    $html = generateInvoiceHTML($order, $equipment, $total);

    // Save as HTML file (can be converted to PDF via browser print or wkhtmltopdf)
    $invoicesDir = __DIR__ . '/../invoices';
    if (!is_dir($invoicesDir)) {
        mkdir($invoicesDir, 0755, true);
    }

    $filename = 'invoice_' . $order['order_number'] . '.pdf';
    $htmlFilename = 'invoice_' . $order['order_number'] . '.html';
    $htmlPath = $invoicesDir . '/' . $htmlFilename;
    $pdfPath = $invoicesDir . '/' . $filename;

    // Save HTML version
    if (file_put_contents($htmlPath, $html) === false) {
        return ['success' => false, 'path' => null, 'error' => 'Failed to write invoice file'];
    }

    // Try to use wkhtmltopdf if available, otherwise save HTML
    $wkhtmltopdf = '/usr/local/bin/wkhtmltopdf';
    if (!file_exists($wkhtmltopdf)) {
        $wkhtmltopdf = 'wkhtmltopdf'; // Try system path
    }

    // Check if wkhtmltopdf is available
    $output = [];
    $returnCode = 0;
    exec("which wkhtmltopdf 2>/dev/null", $output, $returnCode);

    if ($returnCode === 0 || file_exists('/usr/local/bin/wkhtmltopdf')) {
        // Use wkhtmltopdf to generate PDF
        $cmd = sprintf(
            '%s --quiet --page-size A4 --margin-top 10mm --margin-bottom 10mm --margin-left 10mm --margin-right 10mm %s %s 2>&1',
            escapeshellcmd($wkhtmltopdf),
            escapeshellarg($htmlPath),
            escapeshellarg($pdfPath)
        );

        exec($cmd, $output, $returnCode);

        if ($returnCode === 0 && file_exists($pdfPath)) {
            return ['success' => true, 'path' => $pdfPath, 'error' => null];
        }
    }

    // If wkhtmltopdf not available, use the HTML file and rename it
    // The HTML can be printed to PDF from browser
    if (copy($htmlPath, $pdfPath)) {
        // Note: This is actually an HTML file with .pdf extension
        // For proper PDF, install wkhtmltopdf or use a PHP PDF library
        return ['success' => true, 'path' => $pdfPath, 'error' => null, 'note' => 'HTML-based PDF (print to save as actual PDF)'];
    }

    return ['success' => false, 'path' => null, 'error' => 'Failed to generate PDF'];
}

/**
 * Generate Invoice HTML content
 */
function generateInvoiceHTML(array $order, array $equipment, float $total): string {
    $orderNumber = htmlspecialchars($order['order_number']);
    $orderDate = date('F j, Y', strtotime($order['order_date']));
    $description = htmlspecialchars($order['description'] ?? '');
    $paymentTerms = htmlspecialchars($order['payment_terms'] ?? 'Bank transfer / Check / Credit card – to be confirmed');
    $commercialTerms = htmlspecialchars($order['commercial_terms'] ?? '');
    $warrantyInfo = htmlspecialchars($order['warranty_info'] ?? '');

    // Build equipment rows
    $equipmentRows = '';
    foreach ($equipment as $item) {
        $endClient = htmlspecialchars($item['company_name'] ?? '-');
        $brand = htmlspecialchars($item['brand']);
        $model = htmlspecialchars($item['model']);
        $specs = htmlspecialchars($item['specs'] ?? '');
        $description_item = $model . ($specs ? ' ' . $specs : '');
        $qty = (int) $item['quantity'];
        $unitPrice = (float) $item['unit_price'];
        $subtotal = $qty * $unitPrice;

        $equipmentRows .= sprintf(
            '<tr>
                <td>%s</td>
                <td>%s</td>
                <td>%s</td>
                <td class="text-center">%d</td>
                <td class="text-right">$%s</td>
                <td class="text-right">$%s</td>
            </tr>',
            $endClient,
            $brand,
            $description_item,
            $qty,
            number_format($unitPrice, 2),
            number_format($subtotal, 2)
        );
    }

    $html = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice {$orderNumber}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 12px;
            line-height: 1.5;
            color: #333;
            padding: 20px;
            max-width: 800px;
            margin: 0 auto;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 30px;
            border-bottom: 2px solid #0F172A;
            padding-bottom: 20px;
        }
        .logo {
            font-size: 28px;
            font-weight: bold;
            color: #0F172A;
        }
        .logo-subtitle {
            font-size: 12px;
            color: #666;
            margin-top: 4px;
        }
        .company-info {
            text-align: right;
            font-size: 11px;
            color: #444;
        }
        .company-name {
            font-weight: bold;
            font-size: 14px;
            color: #0F172A;
            margin-bottom: 4px;
        }
        .invoice-title {
            font-size: 24px;
            font-weight: bold;
            color: #0F172A;
            margin-bottom: 20px;
        }
        .invoice-meta {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
        }
        .meta-section {
            width: 48%;
        }
        .meta-section h3 {
            font-size: 11px;
            text-transform: uppercase;
            color: #666;
            margin-bottom: 8px;
            border-bottom: 1px solid #ddd;
            padding-bottom: 4px;
        }
        .meta-section p {
            margin: 4px 0;
        }
        .meta-section strong {
            color: #0F172A;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        thead th {
            background: #0F172A;
            color: #fff;
            padding: 10px 8px;
            text-align: left;
            font-size: 11px;
            text-transform: uppercase;
        }
        tbody td {
            padding: 10px 8px;
            border-bottom: 1px solid #eee;
            vertical-align: top;
        }
        tbody tr:nth-child(even) {
            background: #f9f9f9;
        }
        .text-center {
            text-align: center;
        }
        .text-right {
            text-align: right;
        }
        .total-row {
            background: #f0f0f0 !important;
            font-weight: bold;
        }
        .total-row td {
            padding: 12px 8px;
            border-top: 2px solid #0F172A;
        }
        .footer-section {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #ddd;
        }
        .footer-section h4 {
            font-size: 12px;
            color: #0F172A;
            margin-bottom: 6px;
        }
        .footer-section p {
            font-size: 11px;
            color: #444;
            margin-bottom: 15px;
        }
        .thank-you {
            text-align: center;
            margin-top: 40px;
            padding: 20px;
            background: #f9f9f9;
            border-radius: 4px;
        }
        .thank-you p {
            color: #666;
            font-style: italic;
        }
        @media print {
            body {
                padding: 0;
            }
            .header {
                page-break-inside: avoid;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <div>
            <div class="logo">BG Technologies</div>
            <div class="logo-subtitle">Equipment Tracking & Services</div>
        </div>
        <div class="company-info">
            <div class="company-name">Bizgen Technologies LLC</div>
            <p>101 S East Coast St.</p>
            <p>Lake Worth Beach, FL 33460, USA</p>
            <p>Tel: +1 (786) 978-3032</p>
            <p>Email: jvega@bgtecnologies.com</p>
        </div>
    </div>

    <div class="invoice-title">INVOICE</div>

    <div class="invoice-meta">
        <div class="meta-section">
            <h3>Invoice Details</h3>
            <p><strong>Invoice No:</strong> {$orderNumber}</p>
            <p><strong>Date:</strong> {$orderDate}</p>
            <p><strong>Description:</strong> {$description}</p>
        </div>
        <div class="meta-section">
            <h3>Bill To</h3>
            <p><strong>Positive Output</strong></p>
            <p>8400 NW 36th St</p>
            <p>Doral, Florida, 33166</p>
            <p>Tel: +1 (305)-448-4761</p>
            <p>Contact: Omar Rodriguez – oxrodrig@positiveoutput.com</p>
            <p>Claudia Exposito – claudia@positiveoutput.com</p>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>End Client</th>
                <th>Brand</th>
                <th>Description</th>
                <th class="text-center">Qty</th>
                <th class="text-right">Unit Price</th>
                <th class="text-right">Sub-Total</th>
            </tr>
        </thead>
        <tbody>
            {$equipmentRows}
            <tr class="total-row">
                <td colspan="5" class="text-right">TOTAL</td>
                <td class="text-right">$HTML;

    $html .= number_format($total, 2);

    $html .= <<<HTML
</td>
            </tr>
        </tbody>
    </table>

    <div class="footer-section">
        <h4>Payment Method</h4>
        <p>{$paymentTerms}</p>

HTML;

    if (!empty($commercialTerms)) {
        $html .= <<<HTML
        <h4>Commercial Terms</h4>
        <p>{$commercialTerms}</p>

HTML;
    }

    if (!empty($warrantyInfo)) {
        $html .= <<<HTML
        <h4>Warranty</h4>
        <p>{$warrantyInfo}</p>

HTML;
    }

    $html .= <<<HTML
    </div>

    <div class="thank-you">
        <p>Thank you for your business!</p>
    </div>
</body>
</html>
HTML;

    return $html;
}

/**
 * Get invoice file path if exists
 */
function getInvoicePath(string $orderNumber): ?string {
    $path = __DIR__ . '/../invoices/invoice_' . $orderNumber . '.pdf';
    return file_exists($path) ? $path : null;
}
