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

// Get all equipment
$equipment = getAllEquipment();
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
            <input type="text"
                   id="searchInput"
                   class="form-control"
                   placeholder="Search equipment..."
                   style="width: 250px;"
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
                    <th>Deliver To</th>
                    <th>Status</th>
                    <th>Arrival Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($equipment)): ?>
                <tr>
                    <td colspan="8">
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
                        <td><?= sanitize($item['deliver_to'] ?? '-') ?></td>
                        <td><?= getStatusBadge($item['status']) ?></td>
                        <td><?= formatDate($item['arrival_date']) ?></td>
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
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
