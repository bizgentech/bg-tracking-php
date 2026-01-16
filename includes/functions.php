<?php
/**
 * Helper Functions
 * Common utility functions used throughout the application
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/auth.php';

/**
 * Sanitize input string
 */
function sanitize(string $input): string {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * Format date for display
 */
function formatDate(?string $date, string $format = 'M j, Y'): string {
    if (empty($date)) {
        return '-';
    }
    return date($format, strtotime($date));
}

/**
 * Format datetime for display
 */
function formatDateTime(?string $datetime, string $format = 'M j, Y g:i A'): string {
    if (empty($datetime)) {
        return '-';
    }
    return date($format, strtotime($datetime));
}

/**
 * Get status badge HTML
 */
function getStatusBadge(string $status): string {
    $statuses = EQUIPMENT_STATUSES;

    if (!isset($statuses[$status])) {
        return '<span class="status-badge">' . sanitize($status) . '</span>';
    }

    $config = $statuses[$status];
    return sprintf(
        '<span class="status-badge" style="background-color: %s; color: %s;">%s</span>',
        $config['bg'],
        $config['color'],
        $config['label']
    );
}

/**
 * Get all end clients
 */
function getEndClients(): array {
    $pdo = db();
    $stmt = $pdo->query("SELECT id, company_name, contact_person FROM end_clients ORDER BY company_name");
    return $stmt->fetchAll();
}

/**
 * Get end client by ID
 */
function getEndClientById(int $id): ?array {
    $pdo = db();
    $stmt = $pdo->prepare("SELECT * FROM end_clients WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

/**
 * Get all equipment with end client info
 */
function getAllEquipment(string $orderBy = 'created_at', string $order = 'DESC'): array {
    $pdo = db();

    $allowedColumns = ['id', 'brand', 'model', 'serial_number', 'status', 'arrival_date', 'created_at', 'company_name'];
    $orderBy = in_array($orderBy, $allowedColumns) ? $orderBy : 'created_at';
    $order = strtoupper($order) === 'ASC' ? 'ASC' : 'DESC';

    $sql = "SELECT e.*, ec.company_name
            FROM equipment e
            LEFT JOIN end_clients ec ON e.end_client_id = ec.id
            ORDER BY e.{$orderBy} {$order}";

    $stmt = $pdo->query($sql);
    return $stmt->fetchAll();
}

/**
 * Get equipment by ID
 */
function getEquipmentById(int $id): ?array {
    $pdo = db();
    $stmt = $pdo->prepare("
        SELECT e.*, ec.company_name, ec.contact_person
        FROM equipment e
        LEFT JOIN end_clients ec ON e.end_client_id = ec.id
        WHERE e.id = ?
    ");
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

/**
 * Get equipment status history
 */
function getEquipmentHistory(int $equipmentId): array {
    $pdo = db();
    $stmt = $pdo->prepare("
        SELECT sh.*, u.name as changed_by_name
        FROM status_history sh
        LEFT JOIN users u ON sh.changed_by = u.id
        WHERE sh.equipment_id = ?
        ORDER BY sh.changed_at DESC
    ");
    $stmt->execute([$equipmentId]);
    return $stmt->fetchAll();
}

/**
 * Create equipment
 */
function createEquipment(array $data): int {
    $pdo = db();

    $stmt = $pdo->prepare("
        INSERT INTO equipment
        (brand, model, serial_number, end_client_id, end_client_user, deliver_to,
         arrival_date, estimated_delivery_date, installer_name, status, notes)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        $data['brand'],
        $data['model'],
        $data['serial_number'],
        $data['end_client_id'] ?: null,
        $data['end_client_user'],
        $data['deliver_to'],
        $data['arrival_date'] ?: null,
        $data['estimated_delivery_date'] ?: null,
        $data['installer_name'] ?: DEFAULT_INSTALLER,
        $data['status'],
        $data['notes']
    ]);

    $equipmentId = (int) $pdo->lastInsertId();

    // Create initial status history entry
    addStatusHistory($equipmentId, $data['status'], getCurrentUser()['id'], 'Initial status');

    return $equipmentId;
}

/**
 * Update equipment
 */
function updateEquipment(int $id, array $data): bool {
    $pdo = db();

    // Get current equipment to check for status change
    $current = getEquipmentById($id);

    $stmt = $pdo->prepare("
        UPDATE equipment SET
        brand = ?, model = ?, serial_number = ?, end_client_id = ?, end_client_user = ?,
        deliver_to = ?, arrival_date = ?, estimated_delivery_date = ?, actual_delivery_date = ?,
        installer_name = ?, status = ?, notes = ?, updated_at = NOW()
        WHERE id = ?
    ");

    $result = $stmt->execute([
        $data['brand'],
        $data['model'],
        $data['serial_number'],
        $data['end_client_id'] ?: null,
        $data['end_client_user'],
        $data['deliver_to'],
        $data['arrival_date'] ?: null,
        $data['estimated_delivery_date'] ?: null,
        $data['actual_delivery_date'] ?: null,
        $data['installer_name'] ?: DEFAULT_INSTALLER,
        $data['status'],
        $data['notes'],
        $id
    ]);

    // If status changed, add to history
    if ($current && $current['status'] !== $data['status']) {
        addStatusHistory($id, $data['status'], getCurrentUser()['id'], $data['status_note'] ?? 'Status updated');
    }

    return $result;
}

/**
 * Delete equipment
 */
function deleteEquipment(int $id): bool {
    $pdo = db();

    // Delete status history first
    $stmt = $pdo->prepare("DELETE FROM status_history WHERE equipment_id = ?");
    $stmt->execute([$id]);

    // Delete equipment
    $stmt = $pdo->prepare("DELETE FROM equipment WHERE id = ?");
    return $stmt->execute([$id]);
}

/**
 * Add status history entry
 */
function addStatusHistory(int $equipmentId, string $status, int $changedBy, string $notes = ''): int {
    $pdo = db();

    $stmt = $pdo->prepare("
        INSERT INTO status_history (equipment_id, status, changed_by, notes)
        VALUES (?, ?, ?, ?)
    ");

    $stmt->execute([$equipmentId, $status, $changedBy, $notes]);

    return (int) $pdo->lastInsertId();
}

/**
 * Get all PO users (CLIENT role)
 */
function getPOUsers(): array {
    $pdo = db();
    $stmt = $pdo->query("SELECT id, email, name, created_at FROM users WHERE role = 'CLIENT' ORDER BY name");
    return $stmt->fetchAll();
}

/**
 * Get user by ID
 */
function getUserById(int $id): ?array {
    $pdo = db();
    $stmt = $pdo->prepare("SELECT id, email, name, role, created_at FROM users WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

/**
 * Create user
 */
function createUser(string $email, string $password, string $name, string $role = 'CLIENT'): int {
    $pdo = db();

    $stmt = $pdo->prepare("
        INSERT INTO users (email, password_hash, name, role)
        VALUES (?, ?, ?, ?)
    ");

    $stmt->execute([
        $email,
        password_hash($password, PASSWORD_DEFAULT),
        $name,
        $role
    ]);

    return (int) $pdo->lastInsertId();
}

/**
 * Update user
 */
function updateUser(int $id, string $email, string $name, ?string $password = null): bool {
    $pdo = db();

    if ($password) {
        $stmt = $pdo->prepare("UPDATE users SET email = ?, name = ?, password_hash = ? WHERE id = ?");
        return $stmt->execute([$email, $name, password_hash($password, PASSWORD_DEFAULT), $id]);
    } else {
        $stmt = $pdo->prepare("UPDATE users SET email = ?, name = ? WHERE id = ?");
        return $stmt->execute([$email, $name, $id]);
    }
}

/**
 * Delete user
 */
function deleteUser(int $id): bool {
    $pdo = db();
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role != 'ADMIN'");
    return $stmt->execute([$id]);
}

/**
 * Create end client
 */
function createEndClient(string $companyName, string $contactPerson = ''): int {
    $pdo = db();

    $stmt = $pdo->prepare("INSERT INTO end_clients (company_name, contact_person) VALUES (?, ?)");
    $stmt->execute([$companyName, $contactPerson]);

    return (int) $pdo->lastInsertId();
}

/**
 * Update end client
 */
function updateEndClient(int $id, string $companyName, string $contactPerson = ''): bool {
    $pdo = db();
    $stmt = $pdo->prepare("UPDATE end_clients SET company_name = ?, contact_person = ? WHERE id = ?");
    return $stmt->execute([$companyName, $contactPerson, $id]);
}

/**
 * Delete end client
 */
function deleteEndClient(int $id): bool {
    $pdo = db();

    // Check if any equipment is using this client
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM equipment WHERE end_client_id = ?");
    $stmt->execute([$id]);
    if ($stmt->fetchColumn() > 0) {
        return false; // Can't delete if in use
    }

    $stmt = $pdo->prepare("DELETE FROM end_clients WHERE id = ?");
    return $stmt->execute([$id]);
}

/**
 * Get dashboard statistics
 */
function getDashboardStats(): array {
    $pdo = db();

    $stats = [];

    // Total equipment
    $stmt = $pdo->query("SELECT COUNT(*) FROM equipment");
    $stats['total_equipment'] = $stmt->fetchColumn();

    // Equipment by status
    $stmt = $pdo->query("SELECT status, COUNT(*) as count FROM equipment GROUP BY status");
    $stats['by_status'] = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

    // Total end clients
    $stmt = $pdo->query("SELECT COUNT(*) FROM end_clients");
    $stats['total_clients'] = $stmt->fetchColumn();

    // Recent equipment (last 5)
    $stmt = $pdo->query("
        SELECT e.*, ec.company_name
        FROM equipment e
        LEFT JOIN end_clients ec ON e.end_client_id = ec.id
        ORDER BY e.created_at DESC
        LIMIT 5
    ");
    $stats['recent_equipment'] = $stmt->fetchAll();

    return $stats;
}

/**
 * Check if email exists
 */
function emailExists(string $email, ?int $excludeId = null): bool {
    $pdo = db();

    if ($excludeId) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ? AND id != ?");
        $stmt->execute([$email, $excludeId]);
    } else {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
        $stmt->execute([$email]);
    }

    return $stmt->fetchColumn() > 0;
}

/**
 * Flash message functions
 */
function setFlashMessage(string $type, string $message): void {
    startSecureSession();
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlashMessage(): ?array {
    startSecureSession();
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Redirect with message
 */
function redirectWithMessage(string $url, string $type, string $message): void {
    setFlashMessage($type, $message);
    header("Location: $url");
    exit;
}
