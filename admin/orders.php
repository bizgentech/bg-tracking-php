<?php
/**
 * Orders List (Admin)
 * BG Technologies Equipment Tracking System
 */

$pageTitle = 'Orders';
require_once __DIR__ . '/../includes/header.php';
requireAdmin();

// Handle delete
if (isset($_GET['delete']) && isset($_GET['csrf'])) {
    if (validateCsrfToken($_GET['csrf'])) {
        $deleteId = (int) $_GET['delete'];
        if (deleteOrder($deleteId)) {
            redirectWithMessage('/admin/orders.php', 'success', 'Order deleted successfully.');
        } else {
            redirectWithMessage('/admin/orders.php', 'error', 'Cannot delete order. Order must be open and have no equipment assigned.');
        }
    }
}

// Get filter
$statusFilter = isset($_GET['status']) && in_array($_GET['status'], ['OPEN', 'CLOSED']) ? $_GET['status'] : null;

// Get all orders
$orders = getAllOrders($statusFilter);
?>

<div class="page-header">
    <div class="page-header-actions">
        <div>
            <h1>Orders</h1>
            <p>Manage orders and invoices</p>
        </div>
        <a href="/admin/order-add.php" class="btn btn-primary">+ New Order</a>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">All Orders (<?= count($orders) ?>)</h2>
        <div class="d-flex gap-1">
            <select id="statusFilter" class="form-control" style="width: 150px;" onchange="filterByStatus()">
                <option value="">All Status</option>
                <option value="OPEN" <?= $statusFilter === 'OPEN' ? 'selected' : '' ?>>Open</option>
                <option value="CLOSED" <?= $statusFilter === 'CLOSED' ? 'selected' : '' ?>>Closed</option>
            </select>
            <input type="text"
                   id="searchInput"
                   class="form-control"
                   placeholder="Search orders..."
                   style="width: 200px;"
                   onkeyup="filterTable('searchInput', 'ordersTable')">
        </div>
    </div>

    <div class="table-responsive">
        <table class="table" id="ordersTable">
            <thead>
                <tr>
                    <th>Order #</th>
                    <th>Date</th>
                    <th>Description</th>
                    <th># Items</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($orders)): ?>
                <tr>
                    <td colspan="7">
                        <div class="empty-state">
                            <div class="empty-state-icon">&#128203;</div>
                            <h3>No Orders Found</h3>
                            <p>Start by creating your first order.</p>
                            <a href="/admin/order-add.php" class="btn btn-primary">Create Order</a>
                        </div>
                    </td>
                </tr>
                <?php else: ?>
                    <?php foreach ($orders as $order): ?>
                    <tr>
                        <td><strong><?= sanitize($order['order_number']) ?></strong></td>
                        <td><?= formatDate($order['order_date']) ?></td>
                        <td><?= sanitize($order['description'] ?: '-') ?></td>
                        <td><?= (int) $order['item_count'] ?></td>
                        <td><strong><?= formatCurrency($order['total']) ?></strong></td>
                        <td><?= getOrderStatusBadge($order['status']) ?></td>
                        <td>
                            <div class="table-actions">
                                <a href="/admin/order-edit.php?id=<?= $order['id'] ?>"
                                   class="btn btn-sm btn-outline"
                                   title="<?= $order['status'] === 'OPEN' ? 'Edit' : 'View' ?>">
                                   <?= $order['status'] === 'OPEN' ? 'Edit' : 'View' ?>
                                </a>
                                <?php if ($order['status'] === 'OPEN' && $order['item_count'] == 0): ?>
                                <a href="/admin/orders.php?delete=<?= $order['id'] ?>&csrf=<?= generateCsrfToken() ?>"
                                   class="btn btn-sm btn-danger"
                                   data-confirm="Are you sure you want to delete this order? This action cannot be undone."
                                   title="Delete">Delete</a>
                                <?php endif; ?>
                                <?php if ($order['status'] === 'CLOSED' && $order['invoice_generated']): ?>
                                <a href="/invoices/invoice_<?= sanitize($order['order_number']) ?>.pdf"
                                   class="btn btn-sm btn-secondary"
                                   target="_blank"
                                   title="View Invoice">Invoice</a>
                                <?php endif; ?>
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
function filterByStatus() {
    const status = document.getElementById('statusFilter').value;
    const url = new URL(window.location.href);
    if (status) {
        url.searchParams.set('status', status);
    } else {
        url.searchParams.delete('status');
    }
    window.location.href = url.toString();
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
