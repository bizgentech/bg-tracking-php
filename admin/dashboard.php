<?php
/**
 * Admin Dashboard
 * BG Technologies Equipment Tracking System
 */

$pageTitle = 'Dashboard';
require_once __DIR__ . '/../includes/header.php';
requireAdmin();

// Get dashboard statistics
$stats = getDashboardStats();
$orderStats = getOrderStats();
$statuses = EQUIPMENT_STATUSES;
?>

<div class="page-header">
    <h1>Dashboard</h1>
    <p>Welcome back, <?= sanitize($currentUser['name']) ?></p>
</div>

<!-- Stats Grid -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-card-icon blue">&#128230;</div>
        <div class="stat-value"><?= $stats['total_equipment'] ?></div>
        <div class="stat-label">Total Equipment</div>
    </div>

    <div class="stat-card">
        <div class="stat-card-icon green">&#9989;</div>
        <div class="stat-value"><?= $stats['by_status']['DELIVERED'] ?? 0 ?></div>
        <div class="stat-label">Delivered</div>
    </div>

    <div class="stat-card" style="cursor: pointer;" onclick="window.location='/admin/orders.php?status=OPEN'">
        <div class="stat-card-icon yellow">&#128203;</div>
        <div class="stat-value"><?= $orderStats['open_orders'] ?></div>
        <div class="stat-label">Open Orders</div>
    </div>

    <div class="stat-card">
        <div class="stat-card-icon purple">&#128176;</div>
        <div class="stat-value"><?= formatCurrency($orderStats['total_revenue']) ?></div>
        <div class="stat-label">Total Revenue</div>
    </div>
</div>

<!-- Secondary Stats -->
<div class="stats-grid mb-3">
    <div class="stat-card">
        <div class="stat-card-icon yellow">&#128295;</div>
        <div class="stat-value"><?= $stats['by_status']['INSTALLING'] ?? 0 ?></div>
        <div class="stat-label">Installing</div>
    </div>

    <div class="stat-card">
        <div class="stat-card-icon purple">&#127970;</div>
        <div class="stat-value"><?= $stats['total_clients'] ?></div>
        <div class="stat-label">End Clients</div>
    </div>
</div>

<!-- Status Overview -->
<div class="card mb-3">
    <div class="card-header">
        <h2 class="card-title">Status Overview</h2>
    </div>
    <div class="card-body">
        <div class="stats-grid">
            <?php foreach ($statuses as $key => $status): ?>
            <div class="stat-card" style="border-left: 4px solid <?= $status['color'] ?>;">
                <div class="stat-value"><?= $stats['by_status'][$key] ?? 0 ?></div>
                <div class="stat-label"><?= $status['label'] ?></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Recent Equipment -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Recent Equipment</h2>
        <a href="/admin/equipment-list.php" class="btn btn-sm btn-outline">View All</a>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Brand/Model</th>
                    <th>Serial Number</th>
                    <th>End Client</th>
                    <th>Status</th>
                    <th>Added</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($stats['recent_equipment'])): ?>
                <tr>
                    <td colspan="5" class="text-center text-muted">No equipment added yet</td>
                </tr>
                <?php else: ?>
                    <?php foreach ($stats['recent_equipment'] as $equipment): ?>
                    <tr style="cursor: pointer;" onclick="window.location='/admin/equipment-edit.php?id=<?= $equipment['id'] ?>'">
                        <td>
                            <strong><?= sanitize($equipment['brand']) ?></strong><br>
                            <span class="text-muted"><?= sanitize($equipment['model']) ?></span>
                        </td>
                        <td><?= sanitize($equipment['serial_number']) ?></td>
                        <td><?= sanitize($equipment['company_name'] ?? '-') ?></td>
                        <td><?= getStatusBadge($equipment['status']) ?></td>
                        <td><?= formatDate($equipment['created_at']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if (!empty($stats['recent_equipment'])): ?>
    <div class="card-footer text-center">
        <a href="/admin/equipment-add.php" class="btn btn-primary">Add New Equipment</a>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
