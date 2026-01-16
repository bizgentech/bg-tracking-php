<?php
/**
 * PO Users Management (Admin)
 * BG Technologies Equipment Tracking System
 */

$pageTitle = 'PO Users';
require_once __DIR__ . '/../includes/header.php';
requireAdmin();

$errors = [];
$editUser = null;

// Handle delete
if (isset($_GET['delete']) && isset($_GET['csrf'])) {
    if (validateCsrfToken($_GET['csrf'])) {
        $deleteId = (int) $_GET['delete'];
        if (deleteUser($deleteId)) {
            redirectWithMessage('/admin/po-users.php', 'success', 'User deleted successfully.');
        } else {
            redirectWithMessage('/admin/po-users.php', 'error', 'Failed to delete user.');
        }
    }
}

// Handle edit mode
if (isset($_GET['edit'])) {
    $editId = (int) $_GET['edit'];
    $editUser = getUserById($editId);
    if ($editUser && $editUser['role'] === 'ADMIN') {
        $editUser = null; // Don't allow editing admin users here
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !validateCsrfToken($_POST['csrf_token'])) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $name = trim($_POST['name'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        $userId = (int) ($_POST['user_id'] ?? 0);

        // Validation
        if (empty($email)) {
            $errors[] = 'Email is required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        } elseif (emailExists($email, $userId ?: null)) {
            $errors[] = 'This email is already in use.';
        }

        if (empty($name)) {
            $errors[] = 'Name is required.';
        }

        // Password validation for new users or password changes
        if ($userId === 0 && empty($password)) {
            $errors[] = 'Password is required for new users.';
        } elseif (!empty($password)) {
            if (strlen($password) < 6) {
                $errors[] = 'Password must be at least 6 characters.';
            } elseif ($password !== $confirmPassword) {
                $errors[] = 'Passwords do not match.';
            }
        }

        if (empty($errors)) {
            try {
                if ($userId > 0) {
                    // Update existing
                    updateUser($userId, $email, $name, $password ?: null);
                    redirectWithMessage('/admin/po-users.php', 'success', 'User updated successfully.');
                } else {
                    // Create new
                    createUser($email, $password, $name, 'CLIENT');
                    redirectWithMessage('/admin/po-users.php', 'success', 'User added successfully.');
                }
            } catch (Exception $e) {
                $errors[] = 'Failed to save user. Please try again.';
                error_log("User error: " . $e->getMessage());
            }
        }
    }
}

// Get all PO users
$poUsers = getPOUsers();
?>

<div class="page-header">
    <h1>Positive Output Users</h1>
    <p>Manage users who can view equipment tracking</p>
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
            <h2 class="card-title"><?= $editUser ? 'Edit User' : 'Add New User' ?></h2>
        </div>
        <div class="card-body">
            <form method="POST" action="" data-validate>
                <?= csrfField() ?>
                <?php if ($editUser): ?>
                <input type="hidden" name="user_id" value="<?= $editUser['id'] ?>">
                <?php endif; ?>

                <div class="form-group">
                    <label for="name" class="form-label">Full Name <span class="required">*</span></label>
                    <input type="text"
                           id="name"
                           name="name"
                           class="form-control"
                           value="<?= sanitize($editUser['name'] ?? '') ?>"
                           placeholder="Enter full name"
                           required>
                </div>

                <div class="form-group">
                    <label for="email" class="form-label">Email Address <span class="required">*</span></label>
                    <input type="email"
                           id="email"
                           name="email"
                           class="form-control"
                           value="<?= sanitize($editUser['email'] ?? '') ?>"
                           placeholder="Enter email address"
                           required>
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">
                        Password <?= $editUser ? '' : '<span class="required">*</span>' ?>
                    </label>
                    <input type="password"
                           id="password"
                           name="password"
                           class="form-control"
                           placeholder="<?= $editUser ? 'Leave blank to keep current password' : 'Enter password' ?>"
                           <?= $editUser ? '' : 'required' ?>>
                    <div class="form-hint">Minimum 6 characters</div>
                </div>

                <div class="form-group">
                    <label for="confirm_password" class="form-label">Confirm Password</label>
                    <input type="password"
                           id="confirm_password"
                           name="confirm_password"
                           class="form-control"
                           placeholder="Confirm password">
                </div>

                <div class="btn-group">
                    <button type="submit" class="btn btn-primary">
                        <?= $editUser ? 'Update User' : 'Add User' ?>
                    </button>
                    <?php if ($editUser): ?>
                    <a href="/admin/po-users.php" class="btn btn-outline">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Users List -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">All PO Users (<?= count($poUsers) ?>)</h2>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($poUsers)): ?>
                    <tr>
                        <td colspan="4" class="text-center text-muted">No users found</td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($poUsers as $user): ?>
                        <tr>
                            <td><strong><?= sanitize($user['name']) ?></strong></td>
                            <td><?= sanitize($user['email']) ?></td>
                            <td><?= formatDate($user['created_at']) ?></td>
                            <td>
                                <div class="table-actions">
                                    <a href="/admin/po-users.php?edit=<?= $user['id'] ?>"
                                       class="btn btn-sm btn-outline">Edit</a>
                                    <a href="/admin/po-users.php?delete=<?= $user['id'] ?>&csrf=<?= generateCsrfToken() ?>"
                                       class="btn btn-sm btn-danger"
                                       data-confirm="Are you sure you want to delete this user?">Delete</a>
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
