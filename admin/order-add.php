<?php
/**
 * Add Order (Admin)
 * BG Technologies Equipment Tracking System
 */

$pageTitle = 'New Order';
require_once __DIR__ . '/../includes/header.php';
requireAdmin();

$errors = [];
$data = [
    'order_number' => generateOrderNumber(),
    'order_date' => date('Y-m-d'),
    'description' => '',
    'payment_terms' => '',
    'commercial_terms' => '',
    'warranty_info' => ''
];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF
    if (!isset($_POST['csrf_token']) || !validateCsrfToken($_POST['csrf_token'])) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        // Sanitize and validate input
        $data['order_number'] = trim($_POST['order_number'] ?? '');
        $data['order_date'] = $_POST['order_date'] ?? date('Y-m-d');
        $data['description'] = trim($_POST['description'] ?? '');
        $data['payment_terms'] = trim($_POST['payment_terms'] ?? '');
        $data['commercial_terms'] = trim($_POST['commercial_terms'] ?? '');
        $data['warranty_info'] = trim($_POST['warranty_info'] ?? '');

        // Validation
        if (empty($data['order_number'])) {
            $errors[] = 'Order number is required.';
        }
        if (empty($data['order_date'])) {
            $errors[] = 'Order date is required.';
        }

        // If no errors, create order
        if (empty($errors)) {
            try {
                $orderId = createOrder($data);
                redirectWithMessage('/admin/order-edit.php?id=' . $orderId, 'success', 'Order created successfully. Now add equipment to this order.');
            } catch (Exception $e) {
                if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                    $errors[] = 'Order number already exists.';
                } else {
                    $errors[] = 'Failed to create order. Please try again.';
                }
                error_log("Order creation error: " . $e->getMessage());
            }
        }
    }
}
?>

<div class="page-header">
    <div class="page-header-actions">
        <div>
            <h1>Create New Order</h1>
            <p>Enter order details below</p>
        </div>
        <a href="/admin/orders.php" class="btn btn-outline">Back to Orders</a>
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

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Order Information</h2>
    </div>
    <div class="card-body">
        <form method="POST" action="" data-validate>
            <?= csrfField() ?>

            <div class="form-row">
                <div class="form-group">
                    <label for="order_number" class="form-label">Order Number <span class="required">*</span></label>
                    <input type="text"
                           id="order_number"
                           name="order_number"
                           class="form-control"
                           value="<?= sanitize($data['order_number']) ?>"
                           readonly
                           required>
                    <div class="form-hint">Auto-generated order number</div>
                </div>

                <div class="form-group">
                    <label for="order_date" class="form-label">Order Date <span class="required">*</span></label>
                    <input type="date"
                           id="order_date"
                           name="order_date"
                           class="form-control"
                           value="<?= sanitize($data['order_date']) ?>"
                           required>
                </div>
            </div>

            <div class="form-group">
                <label for="description" class="form-label">Description</label>
                <textarea id="description"
                          name="description"
                          class="form-control"
                          placeholder="e.g., Bi-weekly payment, Monthly order..."><?= sanitize($data['description']) ?></textarea>
            </div>

            <div class="form-group">
                <label for="payment_terms" class="form-label">Payment Terms</label>
                <textarea id="payment_terms"
                          name="payment_terms"
                          class="form-control"
                          rows="2"
                          placeholder="e.g., Net 30, Due on receipt..."><?= sanitize($data['payment_terms']) ?></textarea>
            </div>

            <div class="form-group">
                <label for="commercial_terms" class="form-label">Commercial Terms</label>
                <textarea id="commercial_terms"
                          name="commercial_terms"
                          class="form-control"
                          rows="2"
                          placeholder="e.g., FOB Destination, CIF..."><?= sanitize($data['commercial_terms']) ?></textarea>
            </div>

            <div class="form-group">
                <label for="warranty_info" class="form-label">Warranty Information</label>
                <textarea id="warranty_info"
                          name="warranty_info"
                          class="form-control"
                          rows="2"
                          placeholder="e.g., 1 Year Limited Warranty..."><?= sanitize($data['warranty_info']) ?></textarea>
            </div>

            <div class="btn-group">
                <button type="submit" class="btn btn-primary">Create Order</button>
                <a href="/admin/orders.php" class="btn btn-outline">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
