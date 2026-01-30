<?php
/**
 * Equipment List (Admin)
 * BG Technologies Equipment Tracking System
 */

$pageTitle = 'Equipment List';
require_once __DIR__ . '/../includes/header.php';
requireAdmin();

// Handle delete
if (isset($_GET['delete']) && isset($_GET['csrf'])) {
    if (validateCsrfToken($_GET['csrf'])) {
        $deleteId = (int) $_GET['delete'];
        if (deleteEquipment($deleteId)) {
            redirectWithMessage('/admin/equipment-list.php', 'success', 'Equipment deleted successfully.');
        } else {
            redirectWithMessage('/admin/equipment-list.php', 'error', 'Failed to delete equipment.');
        }
    }
}

// Get filter
$orderFilter = isset($_GET['order_filter']) && in_array($_GET['order_filter'], ['unassigned', 'in_order']) ? $_GET['order_filter'] : null;

// Get all equipment
$equipment = getAllEquipment('created_at', 'DESC', $orderFilter);
$statuses = EQUIPMENT_STATUSES;
?>

<div class="page-header">
    <div class="page-header-actions">
        <div>
            <h1>Equipment List</h1>
            <p>Manage all tracked equipment</p>
        </div>
        <a href="/admin/equipment-add.php" class="btn btn-primary">+ Add Equipment</a>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">All Equipment (<?= count($equipment) ?>)</h2>
        <div class="d-flex gap-1">
            <select id="orderFilter" class="form-control" style="width: 150px;" onchange="filterByOrder()">
                <option value="">All</option>
                <option value="unassigned" <?= $orderFilter === 'unassigned' ? 'selected' : '' ?>>Unassigned</option>
                <option value="in_order" <?= $orderFilter === 'in_order' ? 'selected' : '' ?>>In Order</option>
            </select>
            <input type="text"
                   id="searchInput"
                   class="form-control"
                   placeholder="Search equipment..."
                   style="width: 200px;"
                   onkeyup="filterTable('searchInput', 'equipmentTable')">
        </div>
    </div>

    <div class="table-responsive">
        <table class="table" id="equipmentTable">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Brand/Model</th>
                    <th>Serial Number</th>
                    <th>End Client</th>
                    <th>Order #</th>
                    <th>Qty</th>
                    <th>Price</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($equipment)): ?>
                <tr>
                    <td colspan="9">
                        <div class="empty-state">
                            <div class="empty-state-icon">&#128230;</div>
                            <h3>No Equipment Found</h3>
                            <p>Start by adding your first piece of equipment.</p>
                            <a href="/admin/equipment-add.php" class="btn btn-primary">Add Equipment</a>
                        </div>
                    </td>
                </tr>
                <?php else: ?>
                    <?php foreach ($equipment as $item): ?>
                    <tr>
                        <td><strong>#<?= $item['id'] ?></strong></td>
                        <td>
                            <strong><?= sanitize($item['brand']) ?></strong><br>
                            <span class="text-muted"><?= sanitize($item['model']) ?></span>
                        </td>
                        <td><?= sanitize($item['serial_number']) ?></td>
                        <td>
                            <?= sanitize($item['company_name'] ?? '-') ?>
                            <?php if ($item['end_client_user']): ?>
                            <br><span class="text-muted"><?= sanitize($item['end_client_user']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($item['order_number']): ?>
                            <a href="/admin/order-edit.php?id=<?= $item['order_id'] ?>"><?= sanitize($item['order_number']) ?></a>
                            <?php else: ?>
                            <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td><?= (int) $item['quantity'] ?></td>
                        <td><?= $item['unit_price'] > 0 ? formatCurrency($item['unit_price']) : '-' ?></td>
                        <td><?= getStatusBadge($item['status']) ?></td>
                        <td>
                            <div class="table-actions">
                                <a href="/admin/equipment-edit.php?id=<?= $item['id'] ?>"
                                   class="btn btn-sm btn-outline"
                                   title="Edit">Edit</a>
                                <a href="/admin/equipment-list.php?delete=<?= $item['id'] ?>&csrf=<?= generateCsrfToken() ?>"
                                   class="btn btn-sm btn-danger"
                                   data-confirm="Are you sure you want to delete this equipment? This action cannot be undone."
                                   title="Delete">Delete</a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
// Initialize table filtering
document.addEventListener('DOMContentLoaded', function() {
    filterTable('searchInput', 'equipmentTable');
});

function filterByOrder() {
    const filter = document.getElementById('orderFilter').value;
    const url = new URL(window.location.href);
    if (filter) {
        url.searchParams.set('order_filter', filter);
    } else {
        url.searchParams.delete('order_filter');
    }
    window.location.href = url.toString();
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
