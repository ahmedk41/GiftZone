<?php
/**
 * GiftZone - Checkout Page
 * Order review and payment with Stripe integration
 */
$page_title = 'Checkout';
require_once 'functions.php';
require_login();

// Get cart items
$stmt = $pdo->prepare("
    SELECT c.*, g.title, g.price, g.image_url, cat.name as category_name
    FROM cart c
    JOIN gift_cards g ON c.gift_card_id = g.id
    JOIN categories cat ON g.category_id = cat.id
    WHERE c.user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($cart_items)) {
    set_flash('warning', 'Your cart is empty. Add some gift cards first!');
    redirect('catalog.php');
}

$cart_total = get_cart_total();
$user = get_current_user_data();

require_once 'includes/header.php';
?>

<div class="checkout-page">
    <h1 style="font-size: 1.8rem; font-weight: 800; margin-bottom: 32px;">
        <i class="fas fa-lock"></i> Secure Checkout
    </h1>

    <div class="checkout-grid">
        <div>
            <!-- Order Items Review -->
            <div class="checkout-section">
                <h3>
                    <span class="step-number">1</span>
                    Review Your Items
                </h3>
                <?php foreach ($cart_items as $item): ?>
                <div class="cart-item" style="border: none; padding: 12px 0; border-bottom: 1px solid var(--border-color);">
                    <div class="cart-item-image" style="width: 60px; height: 50px;">
                        <i class="fas fa-gift" style="font-size: 1.2rem;"></i>
                    </div>
                    <div class="cart-item-details" style="flex: 1;">
                        <div class="cart-item-title"><?php echo htmlspecialchars($item['title']); ?></div>
                        <div class="cart-item-recipient">
                            Qty: <?php echo $item['quantity']; ?>
                            <?php if ($item['recipient_name']): ?>
                                &bull; For: <?php echo htmlspecialchars($item['recipient_name']); ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="cart-item-price">
                        <span class="price-current" style="font-size: 0.95rem;"><?php echo format_price($item['price'] * $item['quantity']); ?></span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Payment Method -->
            <div class="checkout-section">
                <h3>
                    <span class="step-number">2</span>
                    Payment Method
                </h3>
                <div class="payment-methods">
                    <label class="payment-method selected" id="paymentStripe">
                        <input type="radio" name="payment_method" value="stripe" checked>
                        <i class="fab fa-cc-stripe" style="color: #6772E5; font-size: 2rem;"></i>
                        <div>
                            <span>Credit / Debit Card</span>
                            <div style="font-size: 0.78rem; color: var(--text-muted);">Powered by Stripe</div>
                        </div>
                    </label>
                    <label class="payment-method" id="paymentKnet">
                        <input type="radio" name="payment_method" value="knet">
                        <i class="fas fa-credit-card" style="color: #00A4E4; font-size: 1.5rem;"></i>
                        <div>
                            <span>KNET</span>
                            <div style="font-size: 0.78rem; color: var(--text-muted);">Kuwait local payment</div>
                        </div>
                    </label>
                </div>

                <!-- Simulated Card Form -->
                <div id="stripeCardForm" class="mt-3">
                    <div class="form-group">
                        <label>Card Number</label>
                        <div class="input-icon-wrapper">
                            <i class="fas fa-credit-card"></i>
                            <input type="text" class="form-input" placeholder="4242 4242 4242 4242" maxlength="19" id="cardNumber">
                        </div>
                    </div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                        <div class="form-group">
                            <label>Expiry Date</label>
                            <input type="text" class="form-input" placeholder="MM/YY" maxlength="5" id="cardExpiry">
                        </div>
                        <div class="form-group">
                            <label>CVC</label>
                            <input type="text" class="form-input" placeholder="123" maxlength="4" id="cardCvc">
                        </div>
                    </div>
                    <p style="font-size: 0.75rem; color: var(--text-muted); margin-top: 8px;">
                        <i class="fas fa-lock"></i> Your payment information is encrypted and secure. This is a test/demo environment.
                    </p>
                </div>
            </div>
        </div>

        <!-- Order Summary Sidebar -->
        <div>
            <div class="cart-summary">
                <h3>Payment Summary</h3>
                <div class="summary-row">
                    <span class="label">Subtotal</span>
                    <span class="value"><?php echo format_price($cart_total); ?></span>
                </div>
                <div class="summary-row">
                    <span class="label">Delivery (Email)</span>
                    <span class="value" style="color: var(--accent-cyan);">Free</span>
                </div>
                <div class="summary-row">
                    <span class="label">VAT (0%)</span>
                    <span class="value">0.000 <?php echo SITE_CURRENCY_SYMBOL; ?></span>
                </div>
                <div class="summary-row total">
                    <span class="label">Total</span>
                    <span class="value"><?php echo format_price($cart_total); ?></span>
                </div>

                <button type="button" class="btn btn-success btn-block btn-lg mt-3" id="payBtn">
                    <i class="fas fa-lock"></i> Pay <?php echo format_price($cart_total); ?>
                </button>

                <div style="text-align: center; margin-top: 16px; font-size: 0.78rem; color: var(--text-muted);">
                    <i class="fas fa-shield-alt"></i> Secure checkout powered by Stripe
                </div>

                <div style="display: flex; justify-content: center; gap: 12px; margin-top: 12px; font-size: 1.3rem; color: var(--text-muted);">
                    <i class="fab fa-cc-visa"></i>
                    <i class="fab fa-cc-mastercard"></i>
                    <i class="fab fa-cc-amex"></i>
                    <i class="fab fa-cc-apple-pay"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
