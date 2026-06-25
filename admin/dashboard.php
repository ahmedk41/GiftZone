<?php
/**
 * GiftZone - Admin Dashboard
 * Analytics overview with stats, charts, and recent activity
 */
$page_title = 'Admin Dashboard';
require_once __DIR__ . '/../functions.php';
require_admin();

$stats = get_dashboard_stats();

// Get monthly revenue data for chart (last 6 months)
$monthly_revenue = [];
for ($i = 5; $i >= 0; $i--) {
    $month_start = date('Y-m-01', strtotime("-$i months"));
    $month_end = date('Y-m-t', strtotime("-$i months"));
    $month_label = date('M Y', strtotime("-$i months"));

    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(total_amount), 0) as revenue, COUNT(*) as orders
        FROM orders
        WHERE payment_status = 'completed'
        AND created_at BETWEEN ? AND ?
    ");
    $stmt->execute([$month_start, $month_end . ' 23:59:59']);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);

    $monthly_revenue[] = [
        'label' => $month_label,
        'revenue' => (float) $data['revenue'],
        'orders' => (int) $data['orders']
    ];
}

// Get category distribution
$stmt = $pdo->query("
    SELECT c.name, COUNT(g.id) as count
    FROM categories c
    LEFT JOIN gift_cards g ON c.id = g.category_id
    GROUP BY c.id
    ORDER BY count DESC
");
$category_dist = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="admin-page">
    <div class="d-flex align-center justify-between mb-4">
        <div>
            <h1 style="margin-bottom: 4px;">Dashboard</h1>
            <p style="color: var(--text-muted); font-size: 0.9rem;">Welcome back, <?php echo htmlspecialchars($_SESSION['username']); ?>. Here's what's happening.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="manage_cards.php" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> Add Card</a>
        </div>
    </div>

    <!-- Stats Grid -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-card-header">
                <div class="stat-card-icon" style="background: rgba(108, 99, 255, 0.15); color: #6C63FF;">
                    <i class="fas fa-users"></i>
                </div>
            </div>
            <div class="stat-card-value"><?php echo number_format($stats['total_users']); ?></div>
            <div class="stat-card-label">Total Customers</div>
        </div>

        <div class="stat-card">
            <div class="stat-card-header">
                <div class="stat-card-icon" style="background: rgba(255, 107, 157, 0.15); color: #FF6B9D;">
                    <i class="fas fa-shopping-bag"></i>
                </div>
            </div>
            <div class="stat-card-value"><?php echo number_format($stats['total_orders']); ?></div>
            <div class="stat-card-label">Total Orders</div>
        </div>

        <div class="stat-card">
            <div class="stat-card-header">
                <div class="stat-card-icon" style="background: rgba(78, 205, 196, 0.15); color: #4ECDC4;">
                    <i class="fas fa-coins"></i>
                </div>
            </div>
            <div class="stat-card-value"><?php echo format_price($stats['total_revenue']); ?></div>
            <div class="stat-card-label">Total Revenue</div>
        </div>

        <div class="stat-card">
            <div class="stat-card-header">
                <div class="stat-card-icon" style="background: rgba(255, 179, 71, 0.15); color: #FFB347;">
                    <i class="fas fa-gift"></i>
                </div>
            </div>
            <div class="stat-card-value"><?php echo number_format($stats['total_cards']); ?></div>
            <div class="stat-card-label">Active Gift Cards</div>
        </div>
    </div>

    <!-- Charts -->
    <div class="charts-grid">
        <div class="chart-container">
            <h3><i class="fas fa-chart-line"></i> Revenue Overview</h3>
            <canvas id="revenueChart" height="250"></canvas>
        </div>
        <div class="chart-container">
            <h3><i class="fas fa-chart-doughnut"></i> Cards by Category</h3>
            <canvas id="categoryChart" height="250"></canvas>
        </div>
    </div>

    <!-- Quick Links -->
    <div class="d-flex gap-2 mb-4">
        <a href="manage_cards.php" class="btn btn-secondary"><i class="fas fa-gift"></i> Manage Cards</a>
        <a href="manage_users.php" class="btn btn-secondary"><i class="fas fa-users"></i> Manage Users</a>
        <a href="manage_orders.php" class="btn btn-secondary"><i class="fas fa-receipt"></i> Manage Orders</a>
    </div>

    <!-- Recent Orders Table -->
    <div class="admin-table-container">
        <div class="admin-table-header">
            <h3><i class="fas fa-clock"></i> Recent Orders</h3>
            <a href="manage_orders.php" class="btn btn-secondary btn-sm">View All</a>
        </div>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Order #</th>
                    <th>Customer</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($stats['recent_orders'])): ?>
                <tr>
                    <td colspan="5" style="text-align: center; padding: 40px; color: var(--text-muted);">
                        No orders yet
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($stats['recent_orders'] as $order): ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($order['order_number']); ?></strong></td>
                    <td><?php echo htmlspecialchars($order['username']); ?></td>
                    <td><?php echo format_price($order['total_amount']); ?></td>
                    <td><span class="status-badge <?php echo $order['payment_status']; ?>"><?php echo ucfirst($order['payment_status']); ?></span></td>
                    <td><?php echo format_datetime($order['created_at']); ?></td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Chart Data (passed to admin.js) -->
<script>
window.chartData = {
    revenue: <?php echo json_encode($monthly_revenue); ?>,
    categories: <?php echo json_encode($category_dist); ?>
};
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
