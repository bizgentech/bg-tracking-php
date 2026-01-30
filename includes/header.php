<?php
/**
 * Header Template
 * Common header for all pages
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';

$currentUser = getCurrentUser();
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
$currentDir = basename(dirname($_SERVER['PHP_SELF']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? sanitize($pageTitle) . ' - ' : '' ?><?= APP_NAME ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <?php if (isLoggedIn()): ?>
    <nav class="navbar">
        <div class="nav-container">
            <a href="<?= isAdmin() ? '/admin/dashboard.php' : '/client/dashboard.php' ?>" class="nav-brand">
                <span class="brand-icon">BG</span>
                <span class="brand-text">Equipment Tracker</span>
            </a>

            <button class="nav-toggle" aria-label="Toggle navigation" onclick="toggleMobileMenu()">
                <span></span>
                <span></span>
                <span></span>
            </button>

            <div class="nav-menu" id="navMenu">
                <ul class="nav-links">
                    <?php if (isAdmin()): ?>
                    <li>
                        <a href="/admin/dashboard.php" class="<?= $currentPage === 'dashboard' && $currentDir === 'admin' ? 'active' : '' ?>">
                            Dashboard
                        </a>
                    </li>
                    <li>
                        <a href="/admin/equipment-list.php" class="<?= in_array($currentPage, ['equipment-list', 'equipment-add', 'equipment-edit']) ? 'active' : '' ?>">
                            Equipment
                        </a>
                    </li>
                    <li>
                        <a href="/admin/orders.php" class="<?= in_array($currentPage, ['orders', 'order-add', 'order-edit']) ? 'active' : '' ?>">
                            Orders
                        </a>
                    </li>
                    <li>
                        <a href="/admin/end-clients.php" class="<?= $currentPage === 'end-clients' ? 'active' : '' ?>">
                            End Clients
                        </a>
                    </li>
                    <li>
                        <a href="/admin/po-users.php" class="<?= $currentPage === 'po-users' ? 'active' : '' ?>">
                            PO Users
                        </a>
                    </li>
                    <?php else: ?>
                    <li>
                        <a href="/client/dashboard.php" class="<?= $currentPage === 'dashboard' ? 'active' : '' ?>">
                            Dashboard
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>

                <div class="nav-user">
                    <span class="user-name"><?= sanitize($currentUser['name']) ?></span>
                    <span class="user-role"><?= $currentUser['role'] === 'ADMIN' ? 'Administrator' : 'Client' ?></span>
                    <a href="/logout.php" class="btn btn-sm btn-outline">Logout</a>
                </div>
            </div>
        </div>
    </nav>
    <?php endif; ?>

    <main class="main-content">
        <div class="container">
            <?php
            $flash = getFlashMessage();
            if ($flash):
            ?>
            <div class="alert alert-<?= $flash['type'] ?>" id="flashMessage">
                <?= sanitize($flash['message']) ?>
                <button type="button" class="alert-close" onclick="this.parentElement.remove()">&times;</button>
            </div>
            <?php endif; ?>
