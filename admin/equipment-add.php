<?php
/**
 * Add Equipment (Admin)
 * BG Technologies Equipment Tracking System
 */

$pageTitle = 'Add Equipment';
require_once __DIR__ . '/../includes/header.php';
requireAdmin();

$errors = [];

// Check if coming from an order
$preselectedOrderId = isset($_GET['order_id']) ? (int) $_GET['order_id'] : null;

$data = [
    'brand' => '',
    'model' => '',
    'specs' => '',
    'serial_number' => '',
    'end_client_id' => '',
    'end_client_user' => '',
    'deliver_to' => '',
    'arrival_date' => date('Y-m-d'),
    'estimated_delivery_date' => '',
    'installer_name' => DEFAULT_INSTALLER,
    'status' => 'IN_TRANSIT',
    'notes' => '',
    'order_id' => $preselectedOrderId,
    'quantity' => 1,
    'unit_price' => ''
];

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
        $data['installer_name'] = trim($_POST['installer_name'] ?? DEFAULT_INSTALLER);
        $data['status'] = $_POST['status'] ?? 'IN_TRANSIT';
        $data['notes'] = trim($_POST['notes'] ?? '');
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

        // If no errors, create equipment
        if (empty($errors)) {
            try {
                $equipmentId = createEquipment($data);
                redirectWithMessage('/admin/equipment-edit.php?id=' . $equipmentId, 'success', 'Equipment added successfully.');
            } catch (Exception $e) {
                $errors[] = 'Failed to add equipment. Please try again.';
                error_log("Equipment creation error: " . $e->getMessage());
            }
        }
    }
}

// Get data for dropdowns
$endClients = getEndClients();
$statuses = EQUIPMENT_STATUSES;
$deliverToOptions = DELIVER_TO_OPTIONS;
$openOrders = getOpenOrders();
?>

<div class="page-header">
    <div class="page-header-actions">
        <div>
            <h1>Add New Equipment</h1>
            <p>Enter the equipment details below</p>
        </div>
        <a href="/admin/equipment-list.php" class="btn btn-outline">Back to List</a>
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
        <h2 class="card-title">Equipment Information</h2>
    </div>
    <div class="card-body">
        <form method="POST" action="" data-validate>
            <?= csrfField() ?>

            <!-- Equipment Details -->
            <div class="form-row">
                <div class="form-group">
                    <label for="brand" class="form-label">Brand <span class="required">*</span></label>
                    <input type="text"
                           id="brand"
                           name="brand"
                           class="form-control"
                           value="<?= sanitize($data['brand']) ?>"
                           placeholder="e.g., Dell, HP, Lenovo"
                           required>
                </div>

                <div class="form-group">
                    <label for="model" class="form-label">Model <span class="required">*</span></label>
                    <input type="text"
                           id="model"
                           name="model"
                           class="form-control"
                           value="<?= sanitize($data['model']) ?>"
                           placeholder="e.g., Latitude 5530"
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
                           value="<?= sanitize($data['specs']) ?>"
                           placeholder="e.g., i7, 16GB RAM, 512GB SSD">
                </div>

                <div class="form-group">
                    <label for="serial_number" class="form-label">Serial Number <span class="required">*</span></label>
                    <input type="text"
                           id="serial_number"
                           name="serial_number"
                           class="form-control"
                           value="<?= sanitize($data['serial_number']) ?>"
                           placeholder="Enter serial number"
                           required>
                </div>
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
                           value="<?= sanitize($data['end_client_user']) ?>"
                           placeholder="Name of person receiving equipment">
                </div>

                <div class="form-group">
                    <label for="deliver_to" class="form-label">Deliver To</label>
                    <select id="deliver_to" name="deliver_to" class="form-control">
                        <option value="">-- Select --</option>
                        <?php foreach ($deliverToOptions as $option): ?>
                        <option value="<?= sanitize($option) ?>" <?= $data['deliver_to'] === $option ? 'selected' : '' ?>>
                            <?= sanitize($option) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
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
                           value="<?= sanitize($data['arrival_date']) ?>">
                </div>

                <div class="form-group">
                    <label for="estimated_delivery_date" class="form-label">Estimated Delivery Date</label>
                    <input type="date"
                           id="estimated_delivery_date"
                           name="estimated_delivery_date"
                           class="form-control"
                           value="<?= sanitize($data['estimated_delivery_date']) ?>">
                </div>

                <div class="form-group">
                    <label for="installer_name" class="form-label">Installer Name</label>
                    <input type="text"
                           id="installer_name"
                           name="installer_name"
                           class="form-control"
                           value="<?= sanitize($data['installer_name']) ?>"
                           placeholder="<?= DEFAULT_INSTALLER ?>">
                </div>
            </div>

            <!-- Order Assignment -->
            <div class="form-row">
                <div class="form-group">
                    <label for="order_id" class="form-label">Assign to Order</label>
                    <select id="order_id" name="order_id" class="form-control">
                        <option value="">-- No Order (Standalone) --</option>
                        <?php foreach ($openOrders as $order): ?>
                        <option value="<?= $order['id'] ?>" <?= $data['order_id'] == $order['id'] ? 'selected' : '' ?>>
                            <?= sanitize($order['order_number']) ?> - <?= formatDate($order['order_date']) ?>
                            <?= $order['description'] ? ' - ' . sanitize(substr($order['description'], 0, 30)) : '' ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-hint">Optional: Assign equipment to an open order for invoicing</div>
                </div>
            </div>

            <div class="form-row" id="pricingFields">
                <div class="form-group">
                    <label for="quantity" class="form-label">Quantity</label>
                    <input type="number"
                           id="quantity"
                           name="quantity"
                           class="form-control"
                           value="<?= (int) $data['quantity'] ?>"
                           min="1"
                           placeholder="1">
                </div>

                <div class="form-group">
                    <label for="unit_price" class="form-label">Unit Price ($)</label>
                    <input type="number"
                           id="unit_price"
                           name="unit_price"
                           class="form-control"
                           value="<?= $data['unit_price'] ? number_format($data['unit_price'], 2, '.', '') : '' ?>"
                           min="0"
                           step="0.01"
                           placeholder="0.00">
                    <div class="form-hint">Required if assigned to an order</div>
                </div>
            </div>

            <!-- Status and Notes -->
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
            </div>

            <div class="form-group">
                <label for="notes" class="form-label">Notes</label>
                <textarea id="notes"
                          name="notes"
                          class="form-control"
                          placeholder="Additional notes or comments..."><?= sanitize($data['notes']) ?></textarea>
            </div>

            <div class="btn-group">
                <button type="submit" class="btn btn-primary">Add Equipment</button>
                <a href="/admin/equipment-list.php" class="btn btn-outline">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
