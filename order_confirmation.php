<?php
/**
 * GiftZone - Order Confirmation
 * Success page after payment with order details and e-card preview
 */
$page_title = 'Order Confirmed';
require_once 'functions.php';
require_login();

$order_number = sanitize_input($_GET['order'] ?? '');

if (empty($order_number)) {
    redirect('index.php');
}

// Fetch order
$stmt = $pdo->prepare("
    SELECT o.*
    FROM orders o
    WHERE o.order_number = ? AND o.user_id = ?
");
$stmt->execute([$order_number, $_SESSION['user_id']]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    set_flash('error', 'Order not found.');
    redirect('index.php');
}

// Fetch order items
$stmt = $pdo->prepare("
    SELECT oi.*, g.title, g.image_url, cat.name as category_name
    FROM order_items oi
    JOIN gift_cards g ON oi.gift_card_id = g.id
    JOIN categories cat ON g.category_id = cat.id
    WHERE oi.order_id = ?
");
$stmt->execute([$order['id']]);
$order_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once 'includes/header.php';
?>

<div class="confirmation-page">
    <div class="confirmation-icon">
        <i class="fas fa-check"></i>
    </div>

    <h1>Order Confirmed! 🎉</h1>
    <p style="color: var(--text-secondary); font-size: 1.05rem;">
        Thank you for your purchase. Your gift cards will be delivered via email shortly.
    </p>

    <div class="order-number"><?php echo htmlspecialchars($order['order_number']); ?></div>

    <!-- Order Details -->
    <div class="order-details-card">
        <h3 style="margin-bottom: 16px;">Order Details</h3>

        <div class="summary-row">
            <span class="label">Order Number</span>
            <span class="value fw-600"><?php echo htmlspecialchars($order['order_number']); ?></span>
        </div>
        <div class="summary-row">
            <span class="label">Date</span>
            <span class="value"><?php echo format_datetime($order['created_at']); ?></span>
        </div>
        <div class="summary-row">
            <span class="label">Payment Method</span>
            <span class="value"><?php echo ucfirst($order['payment_method']); ?></span>
        </div>
        <div class="summary-row">
            <span class="label">Transaction ID</span>
            <span class="value" style="font-family: monospace; font-size: 0.82rem;"><?php echo htmlspecialchars($order['transaction_id']); ?></span>
        </div>
        <div class="summary-row">
            <span class="label">Status</span>
            <span class="status-badge <?php echo $order['payment_status']; ?>"><?php echo ucfirst($order['payment_status']); ?></span>
        </div>

        <hr style="border: none; border-top: 1px solid var(--border-color); margin: 16px 0;">

        <h4 style="margin-bottom: 12px;">Items Purchased</h4>

        <?php foreach ($order_items as $item): ?>
        <div style="display: flex; align-items: center; gap: 16px; padding: 12px 0; border-bottom: 1px solid var(--border-color);">
            <div style="width: 50px; height: 50px; background: var(--bg-secondary); border-radius: var(--radius-sm); display: flex; align-items: center; justify-content: center;">
                <i class="fas fa-gift" style="color: var(--text-muted);"></i>
            </div>
            <div style="flex: 1; text-align: left;">
                <div class="fw-600"><?php echo htmlspecialchars($item['title']); ?></div>
                <div style="font-size: 0.82rem; color: var(--text-muted);">
                    Qty: <?php echo $item['quantity']; ?>
                    <?php if ($item['recipient_name']): ?>
                        &bull; To: <?php echo htmlspecialchars($item['recipient_name']); ?>
                    <?php endif; ?>
                    <?php if ($item['recipient_email']): ?>
                        (<?php echo htmlspecialchars($item['recipient_email']); ?>)
                    <?php endif; ?>
                </div>
                <?php if ($item['card_code']): ?>
                <div style="margin-top: 4px;">
                    <span style="font-family: monospace; font-size: 0.85rem; padding: 4px 8px; background: rgba(108,99,255,0.1); border-radius: 4px; color: var(--primary-light);">
                        <?php echo htmlspecialchars($item['card_code']); ?>
                    </span>
                </div>
                <?php endif; ?>
            </div>
            <div class="fw-700"><?php echo format_price($item['unit_price'] * $item['quantity']); ?></div>
        </div>
        <?php endforeach; ?>

        <div class="summary-row total" style="margin-top: 16px; padding-top: 16px;">
            <span class="label">Total Paid</span>
            <span class="value" style="color: var(--primary-light); font-size: 1.2rem;"><?php echo format_price($order['total_amount']); ?></span>
        </div>
    </div>

    <div style="display: flex; gap: 16px; justify-content: center; margin-top: 24px;">
        <a href="profile.php?tab=orders" class="btn btn-secondary">
            <i class="fas fa-receipt"></i> View All Orders
        </a>
        <a href="catalog.php" class="btn btn-primary">
            <i class="fas fa-th-large"></i> Continue Shopping
        </a>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
