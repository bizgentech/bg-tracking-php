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
function getAllEquipment(string $orderBy = 'created_at', string $order = 'DESC', ?string $orderFilter = null): array {
    $pdo = db();

    $allowedColumns = ['id', 'brand', 'model', 'serial_number', 'status', 'arrival_date', 'created_at', 'company_name'];
    $orderBy = in_array($orderBy, $allowedColumns) ? $orderBy : 'created_at';
    $order = strtoupper($order) === 'ASC' ? 'ASC' : 'DESC';

    $sql = "SELECT e.*, ec.company_name, o.order_number
            FROM equipment e
            LEFT JOIN end_clients ec ON e.end_client_id = ec.id
            LEFT JOIN orders o ON e.order_id = o.id";

    $params = [];
    if ($orderFilter === 'unassigned') {
        $sql .= " WHERE e.order_id IS NULL";
    } elseif ($orderFilter === 'in_order') {
        $sql .= " WHERE e.order_id IS NOT NULL";
    }

    $sql .= " ORDER BY e.{$orderBy} {$order}";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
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
        (brand, model, specs, serial_number, end_client_id, end_client_user, deliver_to,
         arrival_date, estimated_delivery_date, installer_name, status, notes,
         order_id, quantity, unit_price)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        $data['brand'],
        $data['model'],
        $data['specs'] ?? '',
        $data['serial_number'],
        $data['end_client_id'] ?: null,
        $data['end_client_user'],
        $data['deliver_to'],
        $data['arrival_date'] ?: null,
        $data['estimated_delivery_date'] ?: null,
        $data['installer_name'] ?: DEFAULT_INSTALLER,
        $data['status'],
        $data['notes'],
        $data['order_id'] ?? null,
        $data['quantity'] ?? 1,
        $data['unit_price'] ?? 0
    ]);

    $equipmentId = (int) $pdo->lastInsertId();

    // Create initial status history entry
    addStatusHistory($equipmentId, $data['status'], getCurrentUser()['id'], 'Initial status');

    // Update order total if assigned to an order
    if (!empty($data['order_id'])) {
        updateOrderTotal($data['order_id']);
    }

    return $equipmentId;
}

/**
 * Update equipment
 */
function updateEquipment(int $id, array $data): bool {
    $pdo = db();

    // Get current equipment to check for status change and order changes
    $current = getEquipmentById($id);

    $stmt = $pdo->prepare("
        UPDATE equipment SET
        brand = ?, model = ?, specs = ?, serial_number = ?, end_client_id = ?, end_client_user = ?,
        deliver_to = ?, arrival_date = ?, estimated_delivery_date = ?, actual_delivery_date = ?,
        installer_name = ?, status = ?, notes = ?, order_id = ?, quantity = ?, unit_price = ?,
        updated_at = NOW()
        WHERE id = ?
    ");

    $result = $stmt->execute([
        $data['brand'],
        $data['model'],
        $data['specs'] ?? '',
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
        $data['order_id'] ?? null,
        $data['quantity'] ?? 1,
        $data['unit_price'] ?? 0,
        $id
    ]);

    // If status changed, add to history
    if ($current && $current['status'] !== $data['status']) {
        addStatusHistory($id, $data['status'], getCurrentUser()['id'], $data['status_note'] ?? 'Status updated');
    }

    // Update order totals if order changed
    if ($result) {
        $oldOrderId = $current['order_id'] ?? null;
        $newOrderId = $data['order_id'] ?? null;

        if ($oldOrderId && $oldOrderId != $newOrderId) {
            updateOrderTotal($oldOrderId);
        }
        if ($newOrderId) {
            updateOrderTotal($newOrderId);
        }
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

// ============================================================
// ORDER MANAGEMENT FUNCTIONS
// ============================================================

/**
 * Generate unique order number in format BG-XXX-YYYY
 */
function generateOrderNumber(): string {
    $pdo = db();
    $year = date('Y');

    // Get the last order number for this year
    $stmt = $pdo->prepare("
        SELECT order_number FROM orders
        WHERE order_number LIKE ?
        ORDER BY id DESC LIMIT 1
    ");
    $stmt->execute(['BG-%-' . $year]);
    $lastOrder = $stmt->fetchColumn();

    if ($lastOrder) {
        // Extract the sequence number
        preg_match('/BG-(\d+)-\d+/', $lastOrder, $matches);
        $sequence = isset($matches[1]) ? (int)$matches[1] + 1 : 1;
    } else {
        $sequence = 1;
    }

    return sprintf('BG-%03d-%s', $sequence, $year);
}

/**
 * Get all orders
 */
function getAllOrders(string $status = null): array {
    $pdo = db();

    $sql = "SELECT o.*,
            (SELECT COUNT(*) FROM equipment WHERE order_id = o.id) as item_count
            FROM orders o";

    if ($status) {
        $sql .= " WHERE o.status = ?";
        $stmt = $pdo->prepare($sql . " ORDER BY o.created_at DESC");
        $stmt->execute([$status]);
    } else {
        $stmt = $pdo->query($sql . " ORDER BY o.created_at DESC");
    }

    return $stmt->fetchAll();
}

/**
 * Get order by ID
 */
function getOrderById(int $id): ?array {
    $pdo = db();
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

/**
 * Get equipment for a specific order
 */
function getOrderEquipment(int $orderId): array {
    $pdo = db();
    $stmt = $pdo->prepare("
        SELECT e.*, ec.company_name
        FROM equipment e
        LEFT JOIN end_clients ec ON e.end_client_id = ec.id
        WHERE e.order_id = ?
        ORDER BY e.id ASC
    ");
    $stmt->execute([$orderId]);
    return $stmt->fetchAll();
}

/**
 * Calculate order total from equipment
 */
function calculateOrderTotal(int $orderId): float {
    $pdo = db();
    $stmt = $pdo->prepare("
        SELECT SUM(quantity * unit_price) as total
        FROM equipment
        WHERE order_id = ?
    ");
    $stmt->execute([$orderId]);
    $result = $stmt->fetchColumn();
    return $result ? (float)$result : 0.00;
}

/**
 * Update order total
 */
function updateOrderTotal(int $orderId): bool {
    $pdo = db();
    $total = calculateOrderTotal($orderId);
    $stmt = $pdo->prepare("UPDATE orders SET total = ? WHERE id = ?");
    return $stmt->execute([$total, $orderId]);
}

/**
 * Create new order
 */
function createOrder(array $data): int {
    $pdo = db();

    $stmt = $pdo->prepare("
        INSERT INTO orders (order_number, order_date, description, payment_terms, commercial_terms, warranty_info)
        VALUES (?, ?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        $data['order_number'],
        $data['order_date'],
        $data['description'] ?? '',
        $data['payment_terms'] ?? '',
        $data['commercial_terms'] ?? '',
        $data['warranty_info'] ?? ''
    ]);

    return (int) $pdo->lastInsertId();
}

/**
 * Update order
 */
function updateOrder(int $id, array $data): bool {
    $pdo = db();

    $stmt = $pdo->prepare("
        UPDATE orders SET
        order_date = ?, description = ?, payment_terms = ?,
        commercial_terms = ?, warranty_info = ?, updated_at = NOW()
        WHERE id = ? AND status = 'OPEN'
    ");

    return $stmt->execute([
        $data['order_date'],
        $data['description'] ?? '',
        $data['payment_terms'] ?? '',
        $data['commercial_terms'] ?? '',
        $data['warranty_info'] ?? '',
        $id
    ]);
}

/**
 * Delete order (only if OPEN and no equipment)
 */
function deleteOrder(int $id): bool {
    $pdo = db();

    // Check if order is open and has no equipment
    $order = getOrderById($id);
    if (!$order || $order['status'] !== 'OPEN') {
        return false;
    }

    $equipment = getOrderEquipment($id);
    if (!empty($equipment)) {
        return false;
    }

    $stmt = $pdo->prepare("DELETE FROM orders WHERE id = ?");
    return $stmt->execute([$id]);
}

/**
 * Check if order can be closed
 */
function canCloseOrder(int $orderId): array {
    $errors = [];
    $order = getOrderById($orderId);

    if (!$order) {
        $errors[] = 'Order not found.';
        return $errors;
    }

    if ($order['status'] === 'CLOSED') {
        $errors[] = 'Order is already closed.';
        return $errors;
    }

    $equipment = getOrderEquipment($orderId);

    if (empty($equipment)) {
        $errors[] = 'Order must have at least one equipment item.';
    }

    foreach ($equipment as $item) {
        if ($item['unit_price'] <= 0) {
            $errors[] = "Equipment '{$item['brand']} {$item['model']}' must have a price greater than 0.";
        }
    }

    return $errors;
}

/**
 * Close order and mark invoice as generated
 */
function closeOrder(int $orderId): bool {
    $pdo = db();

    // Update total first
    updateOrderTotal($orderId);

    $stmt = $pdo->prepare("
        UPDATE orders SET
        status = 'CLOSED',
        invoice_generated = 1,
        updated_at = NOW()
        WHERE id = ? AND status = 'OPEN'
    ");

    return $stmt->execute([$orderId]);
}

/**
 * Mark invoice as sent
 */
function markInvoiceSent(int $orderId): bool {
    $pdo = db();
    $stmt = $pdo->prepare("
        UPDATE orders SET invoice_sent_at = NOW()
        WHERE id = ?
    ");
    return $stmt->execute([$orderId]);
}

/**
 * Assign equipment to order
 */
function assignEquipmentToOrder(int $equipmentId, ?int $orderId, int $quantity = 1, float $unitPrice = 0.00): bool {
    $pdo = db();
    $stmt = $pdo->prepare("
        UPDATE equipment SET
        order_id = ?, quantity = ?, unit_price = ?, updated_at = NOW()
        WHERE id = ?
    ");
    $result = $stmt->execute([$orderId, $quantity, $unitPrice, $equipmentId]);

    // Update order total if assigned to an order
    if ($result && $orderId) {
        updateOrderTotal($orderId);
    }

    return $result;
}

/**
 * Get all open orders for dropdown
 */
function getOpenOrders(): array {
    $pdo = db();
    $stmt = $pdo->query("SELECT id, order_number, order_date, description FROM orders WHERE status = 'OPEN' ORDER BY order_date DESC");
    return $stmt->fetchAll();
}

/**
 * Get order status badge HTML
 */
function getOrderStatusBadge(string $status): string {
    $config = [
        'OPEN' => ['label' => 'Open', 'color' => '#FFFFFF', 'bg' => '#3B82F6'],
        'CLOSED' => ['label' => 'Closed', 'color' => '#FFFFFF', 'bg' => '#10B981']
    ];

    if (!isset($config[$status])) {
        return '<span class="status-badge">' . sanitize($status) . '</span>';
    }

    $c = $config[$status];
    return sprintf(
        '<span class="status-badge" style="background-color: %s; color: %s;">%s</span>',
        $c['bg'],
        $c['color'],
        $c['label']
    );
}

/**
 * Get order statistics for dashboard
 */
function getOrderStats(): array {
    $pdo = db();
    $stats = [];

    // Count open orders
    $stmt = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'OPEN'");
    $stats['open_orders'] = $stmt->fetchColumn();

    // Total revenue from closed orders
    $stmt = $pdo->query("SELECT COALESCE(SUM(total), 0) FROM orders WHERE status = 'CLOSED'");
    $stats['total_revenue'] = (float) $stmt->fetchColumn();

    return $stats;
}

/**
 * Format currency for display
 */
function formatCurrency(float $amount): string {
    return '$' . number_format($amount, 2);
}
