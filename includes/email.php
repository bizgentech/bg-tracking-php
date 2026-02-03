<?php
/**
 * Email Functions
 * BG Technologies Equipment Tracking System
 */

require_once __DIR__ . '/functions.php';

/**
 * Send invoice email with PDF attachment
 *
 * @param int $orderId The order ID
 * @return array ['success' => bool, 'error' => string|null]
 */
function sendInvoiceEmail(int $orderId): array {
    $order = getOrderById($orderId);
    if (!$order) {
        return ['success' => false, 'error' => 'Order not found'];
    }

    $equipment = getOrderEquipment($orderId);
    $itemCount = count($equipment);
    $total = calculateOrderTotal($orderId);

    // Email recipients
    $recipients = [
        'claudia@positiveoutput.com',
        'accounting@positiveoutput.com',
        'aferrer@bgtecnologies.com',
        'jvega@bgtecnologies.com'
    ];

    // Email subject
    $subject = "Invoice {$order['order_number']} - Bizgen Technologies";

    // Email body
    $orderDate = date('F j, Y', strtotime($order['order_date']));
    $paymentTerms = $order['payment_terms'] ?: 'As agreed';

    $body = <<<EMAIL
Dear Positive Output team,

Please find attached invoice {$order['order_number']} dated {$orderDate}.

Order includes {$itemCount} items totaling \${$total}.

Payment terms: {$paymentTerms}

Thank you for your business.

Best regards,
Bizgen Technologies LLC
101 S East Coast St.
Lake Worth Beach, FL 33460, USA
Tel: +1 (786) 978-3032
Email: jvega@bgtecnologies.com
EMAIL;

    // Get invoice PDF path
    $pdfPath = __DIR__ . '/../invoices/invoice_' . $order['order_number'] . '.pdf';

    if (!file_exists($pdfPath)) {
        return ['success' => false, 'error' => 'Invoice PDF not found'];
    }

    // Send email with attachment
    try {
        $result = sendEmailWithAttachment(
            $recipients,
            $subject,
            $body,
            $pdfPath,
            'invoice_' . $order['order_number'] . '.pdf'
        );

        // Add recipient count to result
        $result['recipient_count'] = count($recipients);

        // Log email sending
        error_log("Invoice email for order {$order['order_number']} sent to " . count($recipients) . " recipients");

        return $result;
    } catch (Exception $e) {
        error_log("Email send error: " . $e->getMessage());
        return ['success' => false, 'error' => $e->getMessage(), 'recipient_count' => 0];
    }
}

/**
 * Send email with attachment using PHP mail()
 *
 * @param array $recipients Array of email addresses
 * @param string $subject Email subject
 * @param string $body Email body (plain text)
 * @param string $attachmentPath Path to attachment file
 * @param string $attachmentName Name for the attachment
 * @return array ['success' => bool, 'error' => string|null]
 */
function sendEmailWithAttachment(
    array $recipients,
    string $subject,
    string $body,
    string $attachmentPath,
    string $attachmentName
): array {
    // Validate inputs
    if (empty($recipients)) {
        return ['success' => false, 'error' => 'No recipients specified'];
    }

    if (!file_exists($attachmentPath)) {
        return ['success' => false, 'error' => 'Attachment file not found'];
    }

    // Generate boundary for multipart message
    $boundary = md5(time());

    // From address
    $from = 'jvega@bgtecnologies.com';
    $fromName = 'Bizgen Technologies';

    // Headers
    $headers = [
        'From: ' . $fromName . ' <' . $from . '>',
        'Reply-To: ' . $from,
        'MIME-Version: 1.0',
        'Content-Type: multipart/mixed; boundary="' . $boundary . '"',
        'X-Mailer: PHP/' . phpversion()
    ];

    // Read attachment content
    $attachmentContent = file_get_contents($attachmentPath);
    if ($attachmentContent === false) {
        return ['success' => false, 'error' => 'Could not read attachment file'];
    }
    $attachmentEncoded = chunk_split(base64_encode($attachmentContent));

    // Determine MIME type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $attachmentPath) ?: 'application/octet-stream';
    finfo_close($finfo);

    // If it's our HTML-based PDF, use application/pdf anyway
    if (str_ends_with($attachmentName, '.pdf')) {
        $mimeType = 'application/pdf';
    }

    // Build message body
    $message = "--{$boundary}\r\n";
    $message .= "Content-Type: text/plain; charset=UTF-8\r\n";
    $message .= "Content-Transfer-Encoding: 7bit\r\n\r\n";
    $message .= $body . "\r\n\r\n";

    $message .= "--{$boundary}\r\n";
    $message .= "Content-Type: {$mimeType}; name=\"{$attachmentName}\"\r\n";
    $message .= "Content-Disposition: attachment; filename=\"{$attachmentName}\"\r\n";
    $message .= "Content-Transfer-Encoding: base64\r\n\r\n";
    $message .= $attachmentEncoded . "\r\n";
    $message .= "--{$boundary}--";

    // Join recipients
    $to = implode(', ', $recipients);

    // Send email
    $success = @mail($to, $subject, $message, implode("\r\n", $headers));

    if ($success) {
        return ['success' => true, 'error' => null];
    } else {
        $error = error_get_last();
        return [
            'success' => false,
            'error' => 'Failed to send email. ' . ($error['message'] ?? 'Check server mail configuration.')
        ];
    }
}

/**
 * Send simple text email (no attachment)
 *
 * @param string|array $to Email address(es)
 * @param string $subject Email subject
 * @param string $body Email body
 * @return bool
 */
function sendEmail($to, string $subject, string $body): bool {
    $recipients = is_array($to) ? implode(', ', $to) : $to;

    $headers = [
        'From: Bizgen Technologies <jvega@bgtecnologies.com>',
        'Reply-To: jvega@bgtecnologies.com',
        'Content-Type: text/plain; charset=UTF-8',
        'X-Mailer: PHP/' . phpversion()
    ];

    return @mail($recipients, $subject, $body, implode("\r\n", $headers));
}
