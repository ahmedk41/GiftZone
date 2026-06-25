<?php
/**
 * GiftZone - Landing Page
 * Homepage with hero section, categories, and featured gift cards
 */
$page_title = 'Home';
require_once 'functions.php';

// Fetch categories with card counts
$stmt = $pdo->query("
    SELECT c.*, COUNT(g.id) as card_count
    FROM categories c
    LEFT JOIN gift_cards g ON c.id = g.category_id AND g.status = 'active'
    WHERE c.is_active = 1
    GROUP BY c.id
    ORDER BY c.sort_order ASC
");
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch featured gift cards
$stmt = $pdo->query("
    SELECT g.*, c.name as category_name
    FROM gift_cards g
    JOIN categories c ON g.category_id = c.id
    WHERE g.status = 'active' AND g.is_featured = 1
    ORDER BY g.created_at DESC
    LIMIT 8
");
$featured_cards = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch latest cards
$stmt = $pdo->query("
    SELECT g.*, c.name as category_name
    FROM gift_cards g
    JOIN categories c ON g.category_id = c.id
    WHERE g.status = 'active'
    ORDER BY g.created_at DESC
    LIMIT 4
");
$latest_cards = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once 'includes/header.php';
?>

<!-- Hero Section -->
<section class="hero">
    <div class="hero-container">
        <div class="hero-content">
            <div class="hero-badge">
                <i class="fas fa-bolt"></i>
                Instant Digital Delivery
            </div>
            <h1>
                Send <span class="gradient-text">Digital Gift Cards</span> Instantly
            </h1>
            <p class="hero-description">
                Discover the perfect gift card for every occasion. From gaming to shopping, dining to entertainment — delivered instantly via email.
            </p>
            <div class="hero-buttons">
                <a href="catalog.php" class="btn btn-primary btn-lg">
                    <i class="fas fa-th-large"></i> Browse Catalog
                </a>
                <a href="#categories" class="btn btn-secondary btn-lg">
                    <i class="fas fa-layer-group"></i> View Categories
                </a>
            </div>
            <div class="hero-stats">
                <div>
                    <div class="hero-stat-value">50+</div>
                    <div class="hero-stat-label">Gift Cards</div>
                </div>
                <div>
                    <div class="hero-stat-value">6</div>
                    <div class="hero-stat-label">Categories</div>
                </div>
                <div>
                    <div class="hero-stat-value">24/7</div>
                    <div class="hero-stat-label">Instant Delivery</div>
                </div>
            </div>
        </div>
        <div class="hero-visual">
            <div class="hero-cards-stack">
                <div class="hero-floating-card">
                    <div class="floating-card-icon" style="background: rgba(108, 99, 255, 0.15); color: #6C63FF;">
                        <i class="fas fa-gamepad"></i>
                    </div>
                    <div class="floating-card-title">PlayStation Store</div>
                    <div class="floating-card-price">10.000 KD</div>
                </div>
                <div class="hero-floating-card">
                    <div class="floating-card-icon" style="background: rgba(255, 107, 157, 0.15); color: #FF6B9D;">
                        <i class="fas fa-film"></i>
                    </div>
                    <div class="floating-card-title">Netflix Premium</div>
                    <div class="floating-card-price">10.000 KD</div>
                </div>
                <div class="hero-floating-card">
                    <div class="floating-card-icon" style="background: rgba(78, 205, 196, 0.15); color: #4ECDC4;">
                        <i class="fas fa-shopping-bag"></i>
                    </div>
                    <div class="floating-card-title">Amazon Gift Card</div>
                    <div class="floating-card-price">10.000 KD</div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Categories Section -->
<section class="section" id="categories">
    <div class="section-header">
        <div class="section-label"><i class="fas fa-layer-group"></i> Categories</div>
        <h2 class="section-title">Browse by Category</h2>
        <p class="section-subtitle">Find the perfect gift card from our curated categories</p>
    </div>
    <div class="categories-grid">
        <?php foreach ($categories as $cat): ?>
        <a href="catalog.php?category=<?php echo urlencode($cat['slug']); ?>" class="category-card">
            <div class="category-icon" style="background: <?php echo htmlspecialchars($cat['color']); ?>20; color: <?php echo htmlspecialchars($cat['color']); ?>;">
                <i class="fas <?php echo htmlspecialchars($cat['icon']); ?>"></i>
            </div>
            <div class="category-name"><?php echo htmlspecialchars($cat['name']); ?></div>
            <div class="category-count"><?php echo $cat['card_count']; ?> cards</div>
        </a>
        <?php endforeach; ?>
    </div>
</section>

<!-- Featured Gift Cards -->
<section class="section featured-section">
    <div class="section-header">
        <div class="section-label"><i class="fas fa-fire"></i> Featured</div>
        <h2 class="section-title">Popular Gift Cards</h2>
        <p class="section-subtitle">Most loved gift cards by our customers</p>
    </div>
    <div class="cards-grid">
        <?php foreach ($featured_cards as $card): ?>
        <a href="card_detail.php?slug=<?php echo urlencode($card['slug']); ?>" class="gift-card">
            <?php if ($card['discount_percentage'] > 0): ?>
                <div class="gift-card-badge"><?php echo round($card['discount_percentage']); ?>% OFF</div>
            <?php endif; ?>
            <div class="gift-card-image">
                <i class="fas fa-gift card-icon-placeholder"></i>
            </div>
            <div class="gift-card-body">
                <div class="gift-card-category"><?php echo htmlspecialchars($card['category_name']); ?></div>
                <h3 class="gift-card-title"><?php echo htmlspecialchars($card['title']); ?></h3>
                <p class="gift-card-desc"><?php echo htmlspecialchars($card['description']); ?></p>
                <div class="gift-card-footer">
                    <div class="gift-card-price">
                        <span class="price-current"><?php echo format_price($card['price']); ?></span>
                        <?php if ($card['original_price'] && $card['original_price'] > $card['price']): ?>
                            <span class="price-original"><?php echo format_price($card['original_price']); ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="gift-card-action">
                        <span class="btn btn-primary btn-sm">View Details</span>
                    </div>
                </div>
            </div>
        </a>
        <?php endforeach; ?>
    </div>
    <div class="text-center mt-4">
        <a href="catalog.php" class="btn btn-secondary btn-lg">
            <i class="fas fa-th-large"></i> View All Gift Cards
        </a>
    </div>
</section>

<!-- How It Works -->
<section class="section">
    <div class="section-header">
        <div class="section-label"><i class="fas fa-question-circle"></i> How It Works</div>
        <h2 class="section-title">Gift in 3 Simple Steps</h2>
        <p class="section-subtitle">Sending a digital gift card has never been easier</p>
    </div>
    <div class="categories-grid" style="max-width: 800px; grid-template-columns: repeat(3, 1fr);">
        <div class="category-card" style="cursor: default;">
            <div class="category-icon" style="background: rgba(108, 99, 255, 0.15); color: #6C63FF;">
                <i class="fas fa-search"></i>
            </div>
            <div class="category-name">1. Choose a Card</div>
            <div class="category-count" style="color: var(--text-secondary);">Browse our catalog and pick the perfect gift card</div>
        </div>
        <div class="category-card" style="cursor: default;">
            <div class="category-icon" style="background: rgba(255, 107, 157, 0.15); color: #FF6B9D;">
                <i class="fas fa-pen"></i>
            </div>
            <div class="category-name">2. Personalize</div>
            <div class="category-count" style="color: var(--text-secondary);">Add a personal message and recipient details</div>
        </div>
        <div class="category-card" style="cursor: default;">
            <div class="category-icon" style="background: rgba(78, 205, 196, 0.15); color: #4ECDC4;">
                <i class="fas fa-paper-plane"></i>
            </div>
            <div class="category-name">3. Send Instantly</div>
            <div class="category-count" style="color: var(--text-secondary);">Pay securely and deliver via email instantly</div>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
