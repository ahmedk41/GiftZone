<?php
/**
 * GiftZone - Shopping Cart
 * View and manage cart items with AJAX-powered quantity controls
 */
$page_title = 'Shopping Cart';
require_once 'functions.php';
require_login();

// Fetch cart items
$stmt = $pdo->prepare("
    SELECT c.*, g.title, g.slug, g.price, g.image_url, g.stock, cat.name as category_name
    FROM cart c
    JOIN gift_cards g ON c.gift_card_id = g.id
    JOIN categories cat ON g.category_id = cat.id
    WHERE c.user_id = ?
    ORDER BY c.created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

$cart_total = get_cart_total();
$cart_count = get_cart_count();

require_once 'includes/header.php';
?>

<div class="cart-page">
    <h1><i class="fas fa-shopping-cart"></i> Shopping Cart</h1>

    <?php if (empty($cart_items)): ?>
        <div class="cart-empty">
            <i class="fas fa-shopping-cart"></i>
            <h3>Your cart is empty</h3>
            <p>Discover amazing gift cards and add them to your cart.</p>
            <a href="catalog.php" class="btn btn-primary btn-lg mt-3">
                <i class="fas fa-th-large"></i> Browse Gift Cards
            </a>
        </div>
    <?php else: ?>
        <div class="cart-layout">
            <!-- Cart Items -->
            <div class="cart-items" id="cartItems">
                <?php foreach ($cart_items as $item): ?>
                <div class="cart-item" data-cart-id="<?php echo $item['id']; ?>" data-price="<?php echo $item['price']; ?>">
                    <div class="cart-item-image">
                        <i class="fas fa-gift"></i>
                    </div>
                    <div class="cart-item-details">
                        <a href="card_detail.php?slug=<?php echo urlencode($item['slug']); ?>" class="cart-item-title">
                            <?php echo htmlspecialchars($item['title']); ?>
                        </a>
                        <div class="cart-item-recipient">
                            <?php echo htmlspecialchars($item['category_name']); ?>
                            <?php if ($item['recipient_name']): ?>
                                &bull; For: <?php echo htmlspecialchars($item['recipient_name']); ?>
                            <?php endif; ?>
                        </div>
                        <div class="cart-item-actions">
                            <div class="quantity-control">
                                <button type="button" class="qty-decrease" data-id="<?php echo $item['id']; ?>">−</button>
                                <span class="qty-value"><?php echo $item['quantity']; ?></span>
                                <button type="button" class="qty-increase" data-id="<?php echo $item['id']; ?>" data-max="<?php echo $item['stock']; ?>">+</button>
                            </div>
                            <button class="cart-item-remove" data-id="<?php echo $item['id']; ?>">
                                <i class="fas fa-trash-alt"></i> Remove
                            </button>
                        </div>
                    </div>
                    <div class="cart-item-price">
                        <span class="price-current item-total"><?php echo format_price($item['price'] * $item['quantity']); ?></span>
                        <span class="price-original" style="text-decoration: none; font-size: 0.78rem;">
                            <?php echo format_price($item['price']); ?> each
                        </span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Cart Summary -->
            <div class="cart-summary">
                <h3>Order Summary</h3>
                <div class="summary-row">
                    <span class="label">Items (<span id="summaryCount"><?php echo $cart_count; ?></span>)</span>
                    <span class="value" id="summarySubtotal"><?php echo format_price($cart_total); ?></span>
                </div>
                <div class="summary-row">
                    <span class="label">Delivery</span>
                    <span class="value" style="color: var(--accent-cyan);">Free (Email)</span>
                </div>
                <div class="summary-row total">
                    <span class="label">Total</span>
                    <span class="value" id="summaryTotal"><?php echo format_price($cart_total); ?></span>
                </div>
                <a href="checkout.php" class="btn btn-primary btn-block btn-lg mt-3">
                    <i class="fas fa-lock"></i> Proceed to Checkout
                </a>
                <a href="catalog.php" class="btn btn-secondary btn-block mt-2">
                    <i class="fas fa-arrow-left"></i> Continue Shopping
                </a>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>
