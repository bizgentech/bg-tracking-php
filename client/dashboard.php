<?php
/**
 * Client Dashboard
 * BG Technologies Equipment Tracking System
 */

$pageTitle = 'Dashboard';
require_once __DIR__ . '/../includes/header.php';
requireAuth();

// Redirect admins to admin dashboard
if (isAdmin()) {
    header('Location: /admin/dashboard.php');
    exit;
}

// Get all equipment for client view
$equipment = getAllEquipment();
$stats = getDashboardStats();
$statuses = EQUIPMENT_STATUSES;
?>

<div class="page-header">
    <h1>Equipment Dashboard</h1>
    <p>Welcome, <?= sanitize($currentUser['name']) ?> - View all tracked equipment</p>
</div>

<!-- Status Summary -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-card-icon blue">&#128230;</div>
        <div class="stat-value"><?= $stats['total_equipment'] ?></div>
        <div class="stat-label">Total Equipment</div>
    </div>

    <div class="stat-card">
        <div class="stat-card-icon yellow">&#128666;</div>
        <div class="stat-value"><?= ($stats['by_status']['IN_TRANSIT'] ?? 0) + ($stats['by_status']['OUT_FOR_DELIVERY'] ?? 0) ?></div>
        <div class="stat-label">In Transit</div>
    </div>

    <div class="stat-card">
        <div class="stat-card-icon purple">&#128295;</div>
        <div class="stat-value"><?= ($stats['by_status']['INSTALLING'] ?? 0) + ($stats['by_status']['READY_FOR_DELIVERY'] ?? 0) ?></div>
        <div class="stat-label">In Progress</div>
    </div>

    <div class="stat-card">
        <div class="stat-card-icon green">&#9989;</div>
        <div class="stat-value"><?= $stats['by_status']['DELIVERED'] ?? 0 ?></div>
        <div class="stat-label">Delivered</div>
    </div>
</div>

<!-- Equipment List -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">All Equipment</h2>
        <input type="text"
               id="searchInput"
               class="form-control"
               placeholder="Search equipment..."
               style="width: 250px;"
               onkeyup="filterTable('searchInput', 'equipmentTable')">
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
                    <th>Est. Delivery</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($equipment)): ?>
                <tr>
                    <td colspan="8">
                        <div class="empty-state">
                            <div class="empty-state-icon">&#128230;</div>
                            <h3>No Equipment Yet</h3>
                            <p>Equipment will appear here once added by the administrator.</p>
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
                        <td><?= formatDate($item['estimated_delivery_date']) ?></td>
                        <td>
                            <a href="/client/equipment-view.php?id=<?= $item['id'] ?>"
                               class="btn btn-sm btn-outline">View</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    filterTable('searchInput', 'equipmentTable');
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
