<?php
/**
 * Edit Equipment (Admin)
 * BG Technologies Equipment Tracking System
 */

$pageTitle = 'Edit Equipment';
require_once __DIR__ . '/../includes/header.php';
requireAdmin();

// Get equipment ID
$equipmentId = (int) ($_GET['id'] ?? 0);

if (!$equipmentId) {
    redirectWithMessage('/admin/equipment-list.php', 'error', 'Equipment not found.');
}

// Get equipment data
$equipment = getEquipmentById($equipmentId);

if (!$equipment) {
    redirectWithMessage('/admin/equipment-list.php', 'error', 'Equipment not found.');
}

$errors = [];
$data = $equipment;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF
    if (!isset($_POST['csrf_token']) || !validateCsrfToken($_POST['csrf_token'])) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        // Sanitize and validate input
        $data['brand'] = trim($_POST['brand'] ?? '');
        $data['model'] = trim($_POST['model'] ?? '');
        $data['specs'] = trim($_POST['specs'] ?? '');
        $data['serial_number'] = trim($_POST['serial_number'] ?? '');
        $data['end_client_id'] = (int) ($_POST['end_client_id'] ?? 0);
        $data['end_client_user'] = trim($_POST['end_client_user'] ?? '');
        $data['deliver_to'] = trim($_POST['deliver_to'] ?? '');
        $data['arrival_date'] = $_POST['arrival_date'] ?? '';
        $data['estimated_delivery_date'] = $_POST['estimated_delivery_date'] ?? '';
        $data['actual_delivery_date'] = $_POST['actual_delivery_date'] ?? '';
        $data['installer_name'] = trim($_POST['installer_name'] ?? DEFAULT_INSTALLER);
        $data['status'] = $_POST['status'] ?? 'IN_TRANSIT';
        $data['notes'] = trim($_POST['notes'] ?? '');
        $data['status_note'] = trim($_POST['status_note'] ?? '');
        $data['order_id'] = !empty($_POST['order_id']) ? (int) $_POST['order_id'] : null;
        $data['quantity'] = max(1, (int) ($_POST['quantity'] ?? 1));
        $data['unit_price'] = !empty($_POST['unit_price']) ? (float) $_POST['unit_price'] : 0;

        // Validation
        if (empty($data['brand'])) {
            $errors[] = 'Brand is required.';
        }
        if (empty($data['model'])) {
            $errors[] = 'Model is required.';
        }
        if (empty($data['serial_number'])) {
            $errors[] = 'Serial number is required.';
        }
        if (!array_key_exists($data['status'], EQUIPMENT_STATUSES)) {
            $errors[] = 'Invalid status selected.';
        }

        // If no errors, update equipment
        if (empty($errors)) {
            try {
                updateEquipment($equipmentId, $data);
                redirectWithMessage('/admin/equipment-edit.php?id=' . $equipmentId, 'success', 'Equipment updated successfully.');
            } catch (Exception $e) {
                $errors[] = 'Failed to update equipment. Please try again.';
                error_log("Equipment update error: " . $e->getMessage());
            }
        }
    }
}

// Get data for dropdowns and history
$endClients = getEndClients();
$statuses = EQUIPMENT_STATUSES;
$deliverToOptions = DELIVER_TO_OPTIONS;
$history = getEquipmentHistory($equipmentId);
$openOrders = getOpenOrders();

// Check if equipment is in a closed order (locked)
$isInClosedOrder = false;
$currentOrder = null;
if (!empty($data['order_id'])) {
    $currentOrder = getOrderById($data['order_id']);
    $isInClosedOrder = $currentOrder && $currentOrder['status'] === 'CLOSED';
}
?>

<div class="page-header">
    <div class="page-header-actions">
        <div>
            <h1>Edit Equipment #<?= $equipmentId ?></h1>
            <p><?= sanitize($data['brand']) ?> <?= sanitize($data['model']) ?> - <?= sanitize($data['serial_number']) ?></p>
        </div>
        <div class="btn-group">
            <a href="/admin/equipment-list.php" class="btn btn-outline">Back to List</a>
            <a href="/admin/equipment-add.php" class="btn btn-primary">+ Add New</a>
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

<div class="detail-grid">
    <!-- Edit Form -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Equipment Information</h2>
            <?= getStatusBadge($data['status']) ?>
        </div>
        <div class="card-body">
            <form method="POST" action="" data-validate>
                <?= csrfField() ?>

                <?php if ($isInClosedOrder): ?>
                <div class="alert alert-info mb-2">
                    This equipment is part of closed order <strong><?= sanitize($currentOrder['order_number']) ?></strong>. Order fields cannot be modified.
                </div>
                <?php endif; ?>

                <!-- Equipment Details -->
                <div class="form-row">
                    <div class="form-group">
                        <label for="brand" class="form-label">Brand <span class="required">*</span></label>
                        <input type="text"
                               id="brand"
                               name="brand"
                               class="form-control"
                               value="<?= sanitize($data['brand']) ?>"
                               required>
                    </div>

                    <div class="form-group">
                        <label for="model" class="form-label">Model <span class="required">*</span></label>
                        <input type="text"
                               id="model"
                               name="model"
                               class="form-control"
                               value="<?= sanitize($data['model']) ?>"
                               required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="specs" class="form-label">Specifications</label>
                        <input type="text"
                               id="specs"
                               name="specs"
                               class="form-control"
                               value="<?= sanitize($data['specs'] ?? '') ?>"
                               placeholder="e.g., i7, 16GB RAM, 512GB SSD">
                    </div>

                    <div class="form-group">
                        <label for="serial_number" class="form-label">Serial Number <span class="required">*</span></label>
                    <input type="text"
                           id="serial_number"
                           name="serial_number"
                           class="form-control"
                           value="<?= sanitize($data['serial_number']) ?>"
                           required>
                </div>

                <!-- Client Information -->
                <div class="form-row">
                    <div class="form-group">
                        <label for="end_client_id" class="form-label">End Client</label>
                        <select id="end_client_id" name="end_client_id" class="form-control">
                            <option value="">-- Select End Client --</option>
                            <?php foreach ($endClients as $client): ?>
                            <option value="<?= $client['id'] ?>" <?= $data['end_client_id'] == $client['id'] ? 'selected' : '' ?>>
                                <?= sanitize($client['company_name']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="end_client_user" class="form-label">End Client User</label>
                        <input type="text"
                               id="end_client_user"
                               name="end_client_user"
                               class="form-control"
                               value="<?= sanitize($data['end_client_user'] ?? '') ?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="deliver_to" class="form-label">Deliver To</label>
                        <select id="deliver_to" name="deliver_to" class="form-control">
                            <option value="">-- Select --</option>
                            <?php foreach ($deliverToOptions as $option): ?>
                            <option value="<?= sanitize($option) ?>" <?= ($data['deliver_to'] ?? '') === $option ? 'selected' : '' ?>>
                                <?= sanitize($option) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="installer_name" class="form-label">Installer Name</label>
                        <input type="text"
                               id="installer_name"
                               name="installer_name"
                               class="form-control"
                               value="<?= sanitize($data['installer_name'] ?? DEFAULT_INSTALLER) ?>">
                    </div>
                </div>

                <!-- Dates -->
                <div class="form-row">
                    <div class="form-group">
                        <label for="arrival_date" class="form-label">Arrival Date to BG</label>
                        <input type="date"
                               id="arrival_date"
                               name="arrival_date"
                               class="form-control"
                               value="<?= sanitize($data['arrival_date'] ?? '') ?>">
                    </div>

                    <div class="form-group">
                        <label for="estimated_delivery_date" class="form-label">Estimated Delivery</label>
                        <input type="date"
                               id="estimated_delivery_date"
                               name="estimated_delivery_date"
                               class="form-control"
                               value="<?= sanitize($data['estimated_delivery_date'] ?? '') ?>">
                    </div>

                    <div class="form-group">
                        <label for="actual_delivery_date" class="form-label">Actual Delivery</label>
                        <input type="date"
                               id="actual_delivery_date"
                               name="actual_delivery_date"
                               class="form-control"
                               value="<?= sanitize($data['actual_delivery_date'] ?? '') ?>">
                    </div>
                </div>

                <!-- Status -->
                <div class="form-row">
                    <div class="form-group">
                        <label for="status" class="form-label">Status <span class="required">*</span></label>
                        <select id="status" name="status" class="form-control" required>
                            <?php foreach ($statuses as $key => $status): ?>
                            <option value="<?= $key ?>"
                                    data-color="<?= $status['color'] ?>"
                                    <?= $data['status'] === $key ? 'selected' : '' ?>>
                                <?= $status['label'] ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="status_note" class="form-label">Status Change Note</label>
                        <input type="text"
                               id="status_note"
                               name="status_note"
                               class="form-control"
                               placeholder="Optional note for status change">
                        <div class="form-hint">This note will appear in the status history</div>
                    </div>
                </div>

                <!-- Order Assignment -->
                <div class="form-row">
                    <div class="form-group">
                        <label for="order_id" class="form-label">Assign to Order</label>
                        <?php if ($isInClosedOrder): ?>
                        <input type="hidden" name="order_id" value="<?= $data['order_id'] ?>">
                        <input type="text" class="form-control" value="<?= sanitize($currentOrder['order_number']) ?> (Closed)" disabled>
                        <?php else: ?>
                        <select id="order_id" name="order_id" class="form-control">
                            <option value="">-- No Order (Standalone) --</option>
                            <?php foreach ($openOrders as $order): ?>
                            <option value="<?= $order['id'] ?>" <?= ($data['order_id'] ?? '') == $order['id'] ? 'selected' : '' ?>>
                                <?= sanitize($order['order_number']) ?> - <?= formatDate($order['order_date']) ?>
                                <?= $order['description'] ? ' - ' . sanitize(substr($order['description'], 0, 30)) : '' ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="quantity" class="form-label">Quantity</label>
                        <input type="number"
                               id="quantity"
                               name="quantity"
                               class="form-control"
                               value="<?= (int) ($data['quantity'] ?? 1) ?>"
                               min="1"
                               <?= $isInClosedOrder ? 'disabled' : '' ?>>
                        <?php if ($isInClosedOrder): ?>
                        <input type="hidden" name="quantity" value="<?= (int) ($data['quantity'] ?? 1) ?>">
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="unit_price" class="form-label">Unit Price ($)</label>
                        <input type="number"
                               id="unit_price"
                               name="unit_price"
                               class="form-control"
                               value="<?= isset($data['unit_price']) ? number_format($data['unit_price'], 2, '.', '') : '' ?>"
                               min="0"
                               step="0.01"
                               <?= $isInClosedOrder ? 'disabled' : '' ?>>
                        <?php if ($isInClosedOrder): ?>
                        <input type="hidden" name="unit_price" value="<?= number_format($data['unit_price'] ?? 0, 2, '.', '') ?>">
                        <?php endif; ?>
                    </div>
                </div>

                <div class="form-group">
                    <label for="notes" class="form-label">Notes</label>
                    <textarea id="notes"
                              name="notes"
                              class="form-control"><?= sanitize($data['notes'] ?? '') ?></textarea>
                </div>

                <div class="btn-group">
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                    <a href="/admin/equipment-list.php" class="btn btn-outline">Cancel</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Status History -->
    <div class="detail-section">
        <div class="detail-section-header">
            Status History
        </div>
        <div class="detail-section-body">
            <?php if (empty($history)): ?>
            <p class="text-muted text-center">No status history available</p>
            <?php else: ?>
            <div class="timeline">
                <?php foreach ($history as $entry): ?>
                <div class="timeline-item">
                    <div class="timeline-marker"></div>
                    <div class="timeline-content">
                        <div class="timeline-title">
                            <?= getStatusBadge($entry['status']) ?>
                        </div>
                        <div class="timeline-date">
                            <?= formatDateTime($entry['changed_at']) ?>
                        </div>
                        <?php if ($entry['notes']): ?>
                        <p class="timeline-text"><?= sanitize($entry['notes']) ?></p>
                        <?php endif; ?>
                        <div class="timeline-user">
                            Changed by: <?= sanitize($entry['changed_by_name'] ?? 'System') ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
