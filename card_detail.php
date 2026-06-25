<?php
/**
 * GiftZone - Gift Card Detail Page
 * Individual card view with add-to-cart functionality and personalization
 */
require_once 'functions.php';

$slug = sanitize_input($_GET['slug'] ?? '');
if (empty($slug)) {
    redirect('catalog.php');
}

// Fetch card details
$stmt = $pdo->prepare("
    SELECT g.*, c.name as category_name, c.slug as category_slug, c.icon as category_icon
    FROM gift_cards g
    JOIN categories c ON g.category_id = c.id
    WHERE g.slug = ? AND g.status = 'active'
");
$stmt->execute([$slug]);
$card = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$card) {
    set_flash('error', 'Gift card not found.');
    redirect('catalog.php');
}

$page_title = $card['title'];

// Fetch related cards
$stmt = $pdo->prepare("
    SELECT g.*, c.name as category_name
    FROM gift_cards g
    JOIN categories c ON g.category_id = c.id
    WHERE g.category_id = ? AND g.id != ? AND g.status = 'active'
    ORDER BY RAND()
    LIMIT 4
");
$stmt->execute([$card['category_id'], $card['id']]);
$related_cards = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once 'includes/header.php';
?>

<div class="card-detail">
    <!-- Image Section -->
    <div class="card-detail-image">
        <i class="fas fa-gift detail-icon-placeholder"></i>
    </div>

    <!-- Info Section -->
    <div class="card-detail-info">
        <a href="catalog.php?category=<?php echo urlencode($card['category_slug']); ?>" class="detail-category">
            <i class="fas <?php echo htmlspecialchars($card['category_icon']); ?>"></i>
            <?php echo htmlspecialchars($card['category_name']); ?>
        </a>

        <h1><?php echo htmlspecialchars($card['title']); ?></h1>

        <p class="detail-description">
            <?php echo htmlspecialchars($card['description']); ?>
        </p>

        <div class="detail-price-box">
            <span class="detail-price"><?php echo format_price($card['price']); ?></span>
            <?php if ($card['original_price'] && $card['original_price'] > $card['price']): ?>
                <span class="detail-original-price"><?php echo format_price($card['original_price']); ?></span>
                <span class="detail-discount">Save <?php echo round($card['discount_percentage']); ?>%</span>
            <?php endif; ?>
        </div>

        <!-- Features -->
        <div class="detail-features">
            <div class="detail-feature">
                <i class="fas fa-bolt"></i>
                <span>Instant Delivery</span>
            </div>
            <div class="detail-feature">
                <i class="fas fa-shield-alt"></i>
                <span>Secure Payment</span>
            </div>
            <div class="detail-feature">
                <i class="fas fa-envelope"></i>
                <span><?php echo ucfirst($card['delivery_type']); ?> Delivery</span>
            </div>
            <div class="detail-feature">
                <i class="fas fa-check-circle"></i>
                <span><?php echo $card['stock']; ?> In Stock</span>
            </div>
        </div>

        <!-- Add to Cart Form -->
        <form id="addToCartForm" class="detail-form">
            <input type="hidden" name="gift_card_id" value="<?php echo $card['id']; ?>">

            <div class="form-group">
                <label for="quantity">Quantity</label>
                <select name="quantity" id="quantity" class="form-input" style="max-width: 120px;">
                    <?php for ($i = 1; $i <= min(10, $card['stock']); $i++): ?>
                    <option value="<?php echo $i; ?>"><?php echo $i; ?></option>
                    <?php endfor; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="recipient_name">Recipient Name</label>
                <input type="text" id="recipient_name" name="recipient_name" class="form-input" placeholder="Who is this gift for?">
            </div>

            <div class="form-group">
                <label for="recipient_email">Recipient Email</label>
                <input type="email" id="recipient_email" name="recipient_email" class="form-input" placeholder="Where should we send the card?">
            </div>

            <div class="form-group">
                <label for="personal_message">Personal Message (optional)</label>
                <textarea id="personal_message" name="personal_message" class="form-input" rows="3"
                    placeholder="Add a personal touch to your gift..."></textarea>
            </div>

            <?php if (is_logged_in()): ?>
                <button type="submit" class="btn btn-primary btn-lg btn-block" id="addToCartBtn">
                    <i class="fas fa-cart-plus"></i> Add to Cart — <?php echo format_price($card['price']); ?>
                </button>
            <?php else: ?>
                <a href="login.php" class="btn btn-primary btn-lg btn-block">
                    <i class="fas fa-sign-in-alt"></i> Log In to Purchase
                </a>
            <?php endif; ?>
        </form>

        <?php if ($card['terms_conditions']): ?>
        <div class="mt-3" style="font-size: 0.82rem; color: var(--text-muted);">
            <strong>Terms & Conditions:</strong><br>
            <?php echo nl2br(htmlspecialchars($card['terms_conditions'])); ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Related Cards -->
<?php if (!empty($related_cards)): ?>
<section class="section">
    <div class="section-header">
        <h2 class="section-title">You May Also Like</h2>
    </div>
    <div class="cards-grid">
        <?php foreach ($related_cards as $rc): ?>
        <a href="card_detail.php?slug=<?php echo urlencode($rc['slug']); ?>" class="gift-card">
            <?php if ($rc['discount_percentage'] > 0): ?>
                <div class="gift-card-badge"><?php echo round($rc['discount_percentage']); ?>% OFF</div>
            <?php endif; ?>
            <div class="gift-card-image">
                <i class="fas fa-gift card-icon-placeholder"></i>
            </div>
            <div class="gift-card-body">
                <div class="gift-card-category"><?php echo htmlspecialchars($rc['category_name']); ?></div>
                <h3 class="gift-card-title"><?php echo htmlspecialchars($rc['title']); ?></h3>
                <div class="gift-card-footer">
                    <div class="gift-card-price">
                        <span class="price-current"><?php echo format_price($rc['price']); ?></span>
                    </div>
                    <span class="btn btn-primary btn-sm">View</span>
                </div>
            </div>
        </a>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
