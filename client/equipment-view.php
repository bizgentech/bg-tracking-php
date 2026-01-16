<?php
/**
 * Equipment View (Client)
 * BG Technologies Equipment Tracking System
 */

$pageTitle = 'Equipment Details';
require_once __DIR__ . '/../includes/header.php';
requireAuth();

// Redirect admins to admin edit page
if (isAdmin() && isset($_GET['id'])) {
    header('Location: /admin/equipment-edit.php?id=' . (int) $_GET['id']);
    exit;
}

// Get equipment ID
$equipmentId = (int) ($_GET['id'] ?? 0);

if (!$equipmentId) {
    redirectWithMessage('/client/dashboard.php', 'error', 'Equipment not found.');
}

// Get equipment data
$equipment = getEquipmentById($equipmentId);

if (!$equipment) {
    redirectWithMessage('/client/dashboard.php', 'error', 'Equipment not found.');
}

// Get status history
$history = getEquipmentHistory($equipmentId);
$statuses = EQUIPMENT_STATUSES;
?>

<div class="page-header">
    <div class="page-header-actions">
        <div>
            <h1>Equipment Details</h1>
            <p><?= sanitize($equipment['brand']) ?> <?= sanitize($equipment['model']) ?></p>
        </div>
        <div class="btn-group">
            <a href="/client/dashboard.php" class="btn btn-outline">Back to Dashboard</a>
            <button onclick="printEquipment()" class="btn btn-secondary">Print</button>
        </div>
    </div>
</div>

<div class="detail-grid">
    <!-- Equipment Information -->
    <div class="detail-section">
        <div class="detail-section-header">
            Equipment Information
            <?= getStatusBadge($equipment['status']) ?>
        </div>
        <div class="detail-section-body">
            <div class="detail-row">
                <span class="detail-label">ID</span>
                <span class="detail-value">#<?= $equipment['id'] ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Brand</span>
                <span class="detail-value"><?= sanitize($equipment['brand']) ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Model</span>
                <span class="detail-value"><?= sanitize($equipment['model']) ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Serial Number</span>
                <span class="detail-value"><?= sanitize($equipment['serial_number']) ?></span>
            </div>
        </div>
    </div>

    <!-- Client Information -->
    <div class="detail-section">
        <div class="detail-section-header">
            Client Information
        </div>
        <div class="detail-section-body">
            <div class="detail-row">
                <span class="detail-label">End Client</span>
                <span class="detail-value"><?= sanitize($equipment['company_name'] ?? '-') ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Contact Person</span>
                <span class="detail-value"><?= sanitize($equipment['contact_person'] ?? '-') ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">End Client User</span>
                <span class="detail-value"><?= sanitize($equipment['end_client_user'] ?? '-') ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Deliver To</span>
                <span class="detail-value"><?= sanitize($equipment['deliver_to'] ?? '-') ?></span>
            </div>
        </div>
    </div>

    <!-- Delivery Information -->
    <div class="detail-section">
        <div class="detail-section-header">
            Delivery Information
        </div>
        <div class="detail-section-body">
            <div class="detail-row">
                <span class="detail-label">Arrival Date to BG</span>
                <span class="detail-value"><?= formatDate($equipment['arrival_date']) ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Estimated Delivery</span>
                <span class="detail-value"><?= formatDate($equipment['estimated_delivery_date']) ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Actual Delivery</span>
                <span class="detail-value"><?= formatDate($equipment['actual_delivery_date']) ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Installer</span>
                <span class="detail-value"><?= sanitize($equipment['installer_name'] ?? '-') ?></span>
            </div>
        </div>
    </div>

    <!-- Notes -->
    <?php if ($equipment['notes']): ?>
    <div class="detail-section">
        <div class="detail-section-header">
            Notes
        </div>
        <div class="detail-section-body">
            <p style="margin: 0; white-space: pre-wrap;"><?= sanitize($equipment['notes']) ?></p>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Status Timeline -->
<div class="card mt-3">
    <div class="card-header">
        <h2 class="card-title">Status History</h2>
    </div>
    <div class="card-body">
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
                        Updated by: <?= sanitize($entry['changed_by_name'] ?? 'System') ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Visual Status Progress -->
<div class="card mt-3">
    <div class="card-header">
        <h2 class="card-title">Delivery Progress</h2>
    </div>
    <div class="card-body">
        <div style="display: flex; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
            <?php
            $statusOrder = ['IN_TRANSIT', 'RECEIVED', 'INSTALLING', 'READY_FOR_DELIVERY', 'OUT_FOR_DELIVERY', 'DELIVERED'];
            $currentStatusIndex = array_search($equipment['status'], $statusOrder);

            foreach ($statusOrder as $index => $statusKey):
                $status = $statuses[$statusKey];
                $isComplete = $index <= $currentStatusIndex;
                $isCurrent = $statusKey === $equipment['status'];
            ?>
            <div style="flex: 1; min-width: 100px; text-align: center;">
                <div style="
                    width: 40px;
                    height: 40px;
                    border-radius: 50%;
                    margin: 0 auto 8px;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    font-weight: bold;
                    background: <?= $isComplete ? $status['color'] : '#E2E8F0' ?>;
                    color: <?= $isComplete ? '#fff' : '#94A3B8' ?>;
                    border: 3px solid <?= $isCurrent ? $status['color'] : 'transparent' ?>;
                    box-shadow: <?= $isCurrent ? '0 0 0 4px ' . $status['bg'] : 'none' ?>;
                ">
                    <?= $isComplete ? '&#10003;' : ($index + 1) ?>
                </div>
                <div style="
                    font-size: 11px;
                    color: <?= $isComplete ? $status['color'] : '#94A3B8' ?>;
                    font-weight: <?= $isCurrent ? '600' : '400' ?>;
                ">
                    <?= $status['label'] ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
