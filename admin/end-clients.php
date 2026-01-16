<?php
/**
 * End Clients Management (Admin)
 * BG Technologies Equipment Tracking System
 */

$pageTitle = 'End Clients';
require_once __DIR__ . '/../includes/header.php';
requireAdmin();

$errors = [];
$success = '';
$editClient = null;

// Handle delete
if (isset($_GET['delete']) && isset($_GET['csrf'])) {
    if (validateCsrfToken($_GET['csrf'])) {
        $deleteId = (int) $_GET['delete'];
        if (deleteEndClient($deleteId)) {
            redirectWithMessage('/admin/end-clients.php', 'success', 'End client deleted successfully.');
        } else {
            redirectWithMessage('/admin/end-clients.php', 'error', 'Cannot delete client. It may have equipment assigned to it.');
        }
    }
}

// Handle edit mode
if (isset($_GET['edit'])) {
    $editId = (int) $_GET['edit'];
    $editClient = getEndClientById($editId);
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !validateCsrfToken($_POST['csrf_token'])) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        $companyName = trim($_POST['company_name'] ?? '');
        $contactPerson = trim($_POST['contact_person'] ?? '');
        $clientId = (int) ($_POST['client_id'] ?? 0);

        if (empty($companyName)) {
            $errors[] = 'Company name is required.';
        }

        if (empty($errors)) {
            try {
                if ($clientId > 0) {
                    // Update existing
                    updateEndClient($clientId, $companyName, $contactPerson);
                    redirectWithMessage('/admin/end-clients.php', 'success', 'End client updated successfully.');
                } else {
                    // Create new
                    createEndClient($companyName, $contactPerson);
                    redirectWithMessage('/admin/end-clients.php', 'success', 'End client added successfully.');
                }
            } catch (Exception $e) {
                $errors[] = 'Failed to save end client. Please try again.';
                error_log("End client error: " . $e->getMessage());
            }
        }
    }
}

// Get all end clients
$endClients = getEndClients();
?>

<div class="page-header">
    <h1>End Clients</h1>
    <p>Manage end client companies</p>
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
    <!-- Add/Edit Form -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title"><?= $editClient ? 'Edit End Client' : 'Add New End Client' ?></h2>
        </div>
        <div class="card-body">
            <form method="POST" action="" data-validate>
                <?= csrfField() ?>
                <?php if ($editClient): ?>
                <input type="hidden" name="client_id" value="<?= $editClient['id'] ?>">
                <?php endif; ?>

                <div class="form-group">
                    <label for="company_name" class="form-label">Company Name <span class="required">*</span></label>
                    <input type="text"
                           id="company_name"
                           name="company_name"
                           class="form-control"
                           value="<?= sanitize($editClient['company_name'] ?? '') ?>"
                           placeholder="Enter company name"
                           required>
                </div>

                <div class="form-group">
                    <label for="contact_person" class="form-label">Contact Person</label>
                    <input type="text"
                           id="contact_person"
                           name="contact_person"
                           class="form-control"
                           value="<?= sanitize($editClient['contact_person'] ?? '') ?>"
                           placeholder="Primary contact name">
                </div>

                <div class="btn-group">
                    <button type="submit" class="btn btn-primary">
                        <?= $editClient ? 'Update Client' : 'Add Client' ?>
                    </button>
                    <?php if ($editClient): ?>
                    <a href="/admin/end-clients.php" class="btn btn-outline">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Clients List -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">All End Clients (<?= count($endClients) ?>)</h2>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Company Name</th>
                        <th>Contact Person</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($endClients)): ?>
                    <tr>
                        <td colspan="3" class="text-center text-muted">No end clients found</td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($endClients as $client): ?>
                        <tr>
                            <td><strong><?= sanitize($client['company_name']) ?></strong></td>
                            <td><?= sanitize($client['contact_person'] ?? '-') ?></td>
                            <td>
                                <div class="table-actions">
                                    <a href="/admin/end-clients.php?edit=<?= $client['id'] ?>"
                                       class="btn btn-sm btn-outline">Edit</a>
                                    <a href="/admin/end-clients.php?delete=<?= $client['id'] ?>&csrf=<?= generateCsrfToken() ?>"
                                       class="btn btn-sm btn-danger"
                                       data-confirm="Are you sure you want to delete this end client? Equipment assigned to this client will need to be reassigned.">Delete</a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
