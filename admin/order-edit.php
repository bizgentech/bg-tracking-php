<?php
/**
 * Edit Order (Admin)
 * BG Technologies Equipment Tracking System
 */

$pageTitle = 'Edit Order';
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

$errors = [];
$data = $order;
$isLocked = ($order['status'] === 'CLOSED');

// Handle form submission for order update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$isLocked) {
    // Validate CSRF
    if (!isset($_POST['csrf_token']) || !validateCsrfToken($_POST['csrf_token'])) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        $action = $_POST['action'] ?? 'save';

        if ($action === 'save') {
            // Update order details
            $data['order_date'] = $_POST['order_date'] ?? $order['order_date'];
            $data['description'] = trim($_POST['description'] ?? '');
            $data['payment_terms'] = trim($_POST['payment_terms'] ?? '');
            $data['commercial_terms'] = trim($_POST['commercial_terms'] ?? '');
            $data['warranty_info'] = trim($_POST['warranty_info'] ?? '');

            if (empty($data['order_date'])) {
                $errors[] = 'Order date is required.';
            }

            if (empty($errors)) {
                try {
                    updateOrder($orderId, $data);
                    redirectWithMessage('/admin/order-edit.php?id=' . $orderId, 'success', 'Order updated successfully.');
                } catch (Exception $e) {
                    $errors[] = 'Failed to update order. Please try again.';
                    error_log("Order update error: " . $e->getMessage());
                }
            }
        } elseif ($action === 'close') {
            // Close order and generate invoice
            $closeErrors = canCloseOrder($orderId);
            if (!empty($closeErrors)) {
                $errors = $closeErrors;
            } else {
                try {
                    // Update total before closing
                    updateOrderTotal($orderId);

                    // Generate PDF invoice
                    require_once __DIR__ . '/../includes/invoice-pdf.php';
                    $pdfResult = generateInvoicePDF($orderId);

                    if (!$pdfResult['success']) {
                        $errors[] = 'Failed to generate invoice PDF: ' . $pdfResult['error'];
                    } else {
                        // Close the order
                        if (closeOrder($orderId)) {
                            // Send email
                            require_once __DIR__ . '/../includes/email.php';
                            $emailResult = sendInvoiceEmail($orderId);

                            if ($emailResult['success']) {
                                markInvoiceSent($orderId);
                                redirectWithMessage('/admin/order-edit.php?id=' . $orderId, 'success', 'Order closed. Invoice generated and sent successfully.');
                            } else {
                                redirectWithMessage('/admin/order-edit.php?id=' . $orderId, 'warning', 'Order closed. Invoice generated but email failed: ' . $emailResult['error']);
                            }
                        } else {
                            $errors[] = 'Failed to close order.';
                        }
                    }
                } catch (Exception $e) {
                    $errors[] = 'Failed to process order: ' . $e->getMessage();
                    error_log("Order close error: " . $e->getMessage());
                }
            }
        }
    }
}

// Refresh order data
$order = getOrderById($orderId);
$data = $order;
$isLocked = ($order['status'] === 'CLOSED');

// Get equipment for this order
$equipment = getOrderEquipment($orderId);
$orderTotal = calculateOrderTotal($orderId);
?>

<div class="page-header">
    <div class="page-header-actions">
        <div>
            <h1>Order <?= sanitize($order['order_number']) ?></h1>
            <p><?= formatDate($order['order_date']) ?> <?= getOrderStatusBadge($order['status']) ?></p>
        </div>
        <div class="btn-group">
            <a href="/admin/orders.php" class="btn btn-outline">Back to Orders</a>
            <?php if (!$isLocked): ?>
            <a href="/admin/equipment-add.php?order_id=<?= $orderId ?>" class="btn btn-primary">+ Add Equipment</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if (!empty($errors)): ?>
<div class="alert alert-error">
    <ul style="margin: 0; padding-left: 20px;">
        <?php foreach ($errors as $error): ?>
        <li><?= sanitize($error) ?></li>
        <?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<?php if ($isLocked): ?>
<div class="alert alert-info">
    This order is closed and cannot be edited. <?php if ($order['invoice_sent_at']): ?>Invoice was sent on <?= formatDateTime($order['invoice_sent_at']) ?>.<?php endif; ?>
</div>
<?php endif; ?>

<div class="order-layout">
    <!-- Order Details -->
    <div class="card mb-3">
        <div class="card-header">
            <h2 class="card-title">Order Details</h2>
            <?php if ($isLocked && $order['invoice_generated']): ?>
            <a href="/invoices/invoice_<?= sanitize($order['order_number']) ?>.pdf"
               class="btn btn-sm btn-secondary"
               target="_blank">View Invoice PDF</a>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <form method="POST" action="" data-validate>
                <?= csrfField() ?>
                <input type="hidden" name="action" value="save">

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Order Number</label>
                        <input type="text" class="form-control" value="<?= sanitize($order['order_number']) ?>" disabled>
                    </div>

                    <div class="form-group">
                        <label for="order_date" class="form-label">Order Date <span class="required">*</span></label>
                        <input type="date"
                               id="order_date"
                               name="order_date"
                               class="form-control"
                               value="<?= sanitize($data['order_date']) ?>"
                               <?= $isLocked ? 'disabled' : 'required' ?>>
                    </div>
                </div>

                <div class="form-group">
                    <label for="description" class="form-label">Description</label>
                    <textarea id="description"
                              name="description"
                              class="form-control"
                              <?= $isLocked ? 'disabled' : '' ?>><?= sanitize($data['description'] ?? '') ?></textarea>
                </div>

                <div class="form-group">
                    <label for="payment_terms" class="form-label">Payment Terms</label>
                    <textarea id="payment_terms"
                              name="payment_terms"
                              class="form-control"
                              rows="2"
                              <?= $isLocked ? 'disabled' : '' ?>><?= sanitize($data['payment_terms'] ?? '') ?></textarea>
                </div>

                <div class="form-group">
                    <label for="commercial_terms" class="form-label">Commercial Terms</label>
                    <textarea id="commercial_terms"
                              name="commercial_terms"
                              class="form-control"
                              rows="2"
                              <?= $isLocked ? 'disabled' : '' ?>><?= sanitize($data['commercial_terms'] ?? '') ?></textarea>
                </div>

                <div class="form-group">
                    <label for="warranty_info" class="form-label">Warranty Information</label>
                    <textarea id="warranty_info"
                              name="warranty_info"
                              class="form-control"
                              rows="2"
                              <?= $isLocked ? 'disabled' : '' ?>><?= sanitize($data['warranty_info'] ?? '') ?></textarea>
                </div>

                <?php if (!$isLocked): ?>
                <div class="btn-group">
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <!-- Equipment in Order -->
    <div class="card mb-3">
        <div class="card-header">
            <h2 class="card-title">Equipment in Order (<?= count($equipment) ?>)</h2>
            <?php if (!$isLocked && !empty($equipment)): ?>
            <span class="order-total">Total: <strong><?= formatCurrency($orderTotal) ?></strong></span>
            <?php endif; ?>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>End Client</th>
                        <th>Brand</th>
                        <th>Model / Specs</th>
                        <th>Qty</th>
                        <th>Unit Price</th>
                        <th>Subtotal</th>
                        <?php if (!$isLocked): ?>
                        <th>Actions</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($equipment)): ?>
                    <tr>
                        <td colspan="<?= $isLocked ? 6 : 7 ?>">
                            <div class="empty-state" style="padding: 24px;">
                                <p class="text-muted">No equipment in this order yet.</p>
                                <?php if (!$isLocked): ?>
                                <a href="/admin/equipment-add.php?order_id=<?= $orderId ?>" class="btn btn-primary btn-sm">Add Equipment</a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($equipment as $item): ?>
                        <tr>
                            <td><?= sanitize($item['company_name'] ?? '-') ?></td>
                            <td><strong><?= sanitize($item['brand']) ?></strong></td>
                            <td>
                                <?= sanitize($item['model']) ?>
                                <?php if (!empty($item['specs'])): ?>
                                <br><span class="text-muted"><?= sanitize($item['specs']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td><?= (int) $item['quantity'] ?></td>
                            <td><?= formatCurrency($item['unit_price']) ?></td>
                            <td><strong><?= formatCurrency($item['quantity'] * $item['unit_price']) ?></strong></td>
                            <?php if (!$isLocked): ?>
                            <td>
                                <a href="/admin/equipment-edit.php?id=<?= $item['id'] ?>"
                                   class="btn btn-sm btn-outline">Edit</a>
                            </td>
                            <?php endif; ?>
                        </tr>
                        <?php endforeach; ?>
                        <tr class="total-row">
                            <td colspan="5" class="text-right"><strong>TOTAL</strong></td>
                            <td><strong class="text-primary"><?= formatCurrency($orderTotal) ?></strong></td>
                            <?php if (!$isLocked): ?>
                            <td></td>
                            <?php endif; ?>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Close Order Section -->
    <?php if (!$isLocked): ?>
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Close Order & Send Invoice</h2>
        </div>
        <div class="card-body">
            <?php
            $closeErrors = canCloseOrder($orderId);
            if (!empty($closeErrors)):
            ?>
            <div class="alert alert-warning mb-2">
                <strong>Cannot close order yet:</strong>
                <ul style="margin: 8px 0 0 0; padding-left: 20px;">
                    <?php foreach ($closeErrors as $err): ?>
                    <li><?= sanitize($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php else: ?>
            <p>Closing this order will:</p>
            <ul style="margin: 8px 0; padding-left: 20px;">
                <li>Generate a PDF invoice</li>
                <li>Send the invoice to Positive Output accounting</li>
                <li>Lock the order from further editing</li>
            </ul>
            <form method="POST" action="">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="close">
                <button type="submit"
                        class="btn btn-success"
                        data-confirm="Are you sure you want to close this order and send the invoice? This action cannot be undone.">
                    Close Order & Send Invoice
                </button>
            </form>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<style>
.order-total {
    font-size: 16px;
    color: var(--color-navy);
}
.total-row td {
    background: var(--color-bg);
    border-top: 2px solid var(--color-border);
}
.text-primary {
    color: var(--color-primary);
}
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
