<?php
/**
 * GiftZone - Admin: Manage Orders
 * View all orders, filter by status, update order status
 */
$page_title = 'Manage Orders';
require_once __DIR__ . '/../functions.php';
require_admin();

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    if (!validate_csrf_token($_POST[CSRF_TOKEN_NAME] ?? '')) {
        set_flash('error', 'Invalid request.');
    } else {
        $order_id = intval($_POST['order_id']);
        $new_status = sanitize_input($_POST['new_status']);
        $allowed = ['pending', 'completed', 'failed', 'refunded'];

        if (in_array($new_status, $allowed)) {
            $stmt = $pdo->prepare("UPDATE orders SET payment_status = ? WHERE id = ?");
            $stmt->execute([$new_status, $order_id]);
            set_flash('success', 'Order status updated.');
        }
    }
    redirect('manage_orders.php?status=' . ($_GET['status'] ?? ''));
}

// Filters
$status_filter = sanitize_input($_GET['status'] ?? '');
$page_num = max(1, intval($_GET['page'] ?? 1));

$where = "1=1";
$params = [];
if (!empty($status_filter)) {
    $where = "o.payment_status = ?";
    $params[] = $status_filter;
}

// Count
$count_stmt = $pdo->prepare("SELECT COUNT(*) FROM orders o WHERE $where");
$count_stmt->execute($params);
$total = $count_stmt->fetchColumn();
$pagination = paginate($total, ADMIN_ITEMS_PER_PAGE, $page_num);

// Fetch orders
$sql = "
    SELECT o.*, u.username, u.email,
        (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) as item_count
    FROM orders o
    JOIN users u ON o.user_id = u.id
    WHERE $where
    ORDER BY o.created_at DESC
    LIMIT {$pagination['per_page']} OFFSET {$pagination['offset']}
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Status counts for filter tabs
$status_counts = [];
$count_rows = $pdo->query("
    SELECT payment_status, COUNT(*) as count FROM orders GROUP BY payment_status
")->fetchAll(PDO::FETCH_ASSOC);
foreach ($count_rows as $row) {
    $status_counts[$row['payment_status']] = $row['count'];
}
$total_all = array_sum(array_column($count_rows, 'count'));

$base_url = 'manage_orders.php?status=' . urlencode($status_filter);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="admin-page">
    <div class="d-flex align-center justify-between mb-4">
        <h1><i class="fas fa-receipt"></i> Manage Orders</h1>
        <a href="dashboard.php" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left"></i> Dashboard</a>
    </div>

    <!-- Status Filter Tabs -->
    <div class="admin-tabs">
        <a href="manage_orders.php" class="admin-tab <?php echo empty($status_filter) ? 'active' : ''; ?>">
            All (<?php echo $total_all; ?>)
        </a>
        <a href="manage_orders.php?status=pending" class="admin-tab <?php echo $status_filter === 'pending' ? 'active' : ''; ?>">
            <i class="fas fa-clock"></i> Pending (<?php echo $status_counts['pending'] ?? 0; ?>)
        </a>
        <a href="manage_orders.php?status=completed" class="admin-tab <?php echo $status_filter === 'completed' ? 'active' : ''; ?>">
            <i class="fas fa-check-circle"></i> Completed (<?php echo $status_counts['completed'] ?? 0; ?>)
        </a>
        <a href="manage_orders.php?status=failed" class="admin-tab <?php echo $status_filter === 'failed' ? 'active' : ''; ?>">
            <i class="fas fa-times-circle"></i> Failed (<?php echo $status_counts['failed'] ?? 0; ?>)
        </a>
        <a href="manage_orders.php?status=refunded" class="admin-tab <?php echo $status_filter === 'refunded' ? 'active' : ''; ?>">
            <i class="fas fa-undo"></i> Refunded (<?php echo $status_counts['refunded'] ?? 0; ?>)
        </a>
    </div>

    <!-- Orders Table -->
    <div class="admin-table-container">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Order #</th>
                    <th>Customer</th>
                    <th>Items</th>
                    <th>Amount</th>
                    <th>Payment</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($orders)): ?>
                <tr>
                    <td colspan="8" style="text-align: center; padding: 40px; color: var(--text-muted);">
                        No orders found.
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($orders as $order): ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($order['order_number']); ?></strong></td>
                    <td>
                        <div>
                            <strong><?php echo htmlspecialchars($order['username']); ?></strong>
                            <div style="font-size: 0.75rem; color: var(--text-muted);"><?php echo htmlspecialchars($order['email']); ?></div>
                        </div>
                    </td>
                    <td><?php echo $order['item_count']; ?></td>
                    <td><strong><?php echo format_price($order['total_amount']); ?></strong></td>
                    <td>
                        <span style="font-size: 0.82rem;"><?php echo ucfirst($order['payment_method']); ?></span>
                        <div style="font-size: 0.7rem; color: var(--text-muted); font-family: monospace;">
                            <?php echo htmlspecialchars(substr($order['transaction_id'] ?? '', 0, 16)); ?>...
                        </div>
                    </td>
                    <td>
                        <span class="status-badge <?php echo $order['payment_status']; ?>">
                            <?php echo ucfirst($order['payment_status']); ?>
                        </span>
                    </td>
                    <td style="font-size: 0.82rem;"><?php echo format_datetime($order['created_at']); ?></td>
                    <td>
                        <form method="POST" action="manage_orders.php?status=<?php echo urlencode($status_filter); ?>" style="display: flex; gap: 6px; align-items: center;">
                            <?php csrf_field(); ?>
                            <input type="hidden" name="update_status" value="1">
                            <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                            <select name="new_status" class="form-input" style="padding: 6px 8px; font-size: 0.75rem; min-width: 100px;">
                                <option value="pending" <?php echo $order['payment_status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="completed" <?php echo $order['payment_status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                <option value="failed" <?php echo $order['payment_status'] === 'failed' ? 'selected' : ''; ?>>Failed</option>
                                <option value="refunded" <?php echo $order['payment_status'] === 'refunded' ? 'selected' : ''; ?>>Refunded</option>
                            </select>
                            <button type="submit" class="btn btn-primary btn-sm" style="padding: 6px 10px;">
                                <i class="fas fa-save"></i>
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php render_pagination($pagination, $base_url); ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
