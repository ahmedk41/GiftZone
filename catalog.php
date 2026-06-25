<?php
/**
 * GiftZone - Gift Card Catalog
 * Browse, search, filter, and sort gift cards with pagination
 */
$page_title = 'Gift Card Catalog';
require_once 'functions.php';

// Get filter parameters
$category_slug = $_GET['category'] ?? '';
$search = sanitize_input($_GET['search'] ?? '');
$sort = $_GET['sort'] ?? 'newest';
$page = max(1, intval($_GET['page'] ?? 1));

// Build query
$where_clauses = ["g.status = 'active'"];
$params = [];

if (!empty($category_slug)) {
    $where_clauses[] = "c.slug = ?";
    $params[] = $category_slug;
}

if (!empty($search)) {
    $where_clauses[] = "(g.title LIKE ? OR g.description LIKE ? OR c.name LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

$where_sql = implode(' AND ', $where_clauses);

// Sort options
$order_sql = match($sort) {
    'price_low' => 'g.price ASC',
    'price_high' => 'g.price DESC',
    'name' => 'g.title ASC',
    'discount' => 'g.discount_percentage DESC',
    default => 'g.created_at DESC'
};

// Count total results
$count_sql = "SELECT COUNT(*) FROM gift_cards g JOIN categories c ON g.category_id = c.id WHERE $where_sql";
$stmt = $pdo->prepare($count_sql);
$stmt->execute($params);
$total_items = $stmt->fetchColumn();

$pagination = paginate($total_items, ITEMS_PER_PAGE, $page);

// Fetch cards
$sql = "
    SELECT g.*, c.name as category_name, c.slug as category_slug
    FROM gift_cards g
    JOIN categories c ON g.category_id = c.id
    WHERE $where_sql
    ORDER BY $order_sql
    LIMIT {$pagination['per_page']} OFFSET {$pagination['offset']}
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$cards = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch all categories for filter chips
$categories = $pdo->query("
    SELECT c.*, COUNT(g.id) as card_count
    FROM categories c
    LEFT JOIN gift_cards g ON c.id = g.category_id AND g.status = 'active'
    WHERE c.is_active = 1
    GROUP BY c.id
    ORDER BY c.sort_order ASC
")->fetchAll(PDO::FETCH_ASSOC);

// Build base URL for pagination
$base_url = 'catalog.php?sort=' . urlencode($sort);
if ($category_slug) $base_url .= '&category=' . urlencode($category_slug);
if ($search) $base_url .= '&search=' . urlencode($search);

require_once 'includes/header.php';
?>

<div class="catalog-header">
    <h1 class="section-title" style="margin-bottom: 8px;">
        <?php if ($category_slug): ?>
            <?php
                $cat_name = '';
                foreach ($categories as $c) {
                    if ($c['slug'] === $category_slug) { $cat_name = $c['name']; break; }
                }
                echo htmlspecialchars($cat_name) . ' Gift Cards';
            ?>
        <?php elseif ($search): ?>
            Search Results for "<?php echo htmlspecialchars($search); ?>"
        <?php else: ?>
            All Gift Cards
        <?php endif; ?>
    </h1>
    <p class="section-subtitle" style="text-align: left; margin: 0 0 24px 0;">
        <?php echo $total_items; ?> gift card<?php echo $total_items !== 1 ? 's' : ''; ?> available
    </p>
</div>

<!-- Toolbar: Search, Filter, Sort -->
<div class="catalog-toolbar">
    <div class="catalog-search">
        <i class="fas fa-search"></i>
        <input type="text" id="catalogSearch" placeholder="Search gift cards..."
            value="<?php echo htmlspecialchars($search); ?>" data-url="catalog.php">
    </div>

    <div class="catalog-filters">
        <a href="catalog.php" class="filter-chip <?php echo empty($category_slug) ? 'active' : ''; ?>">All</a>
        <?php foreach ($categories as $cat): ?>
        <a href="catalog.php?category=<?php echo urlencode($cat['slug']); ?>&sort=<?php echo urlencode($sort); ?>"
            class="filter-chip <?php echo $category_slug === $cat['slug'] ? 'active' : ''; ?>">
            <?php echo htmlspecialchars($cat['name']); ?>
        </a>
        <?php endforeach; ?>
    </div>

    <div class="catalog-sort">
        <select id="catalogSort" onchange="window.location.href=this.value">
            <?php
            $sort_base = 'catalog.php?';
            if ($category_slug) $sort_base .= 'category=' . urlencode($category_slug) . '&';
            if ($search) $sort_base .= 'search=' . urlencode($search) . '&';
            ?>
            <option value="<?php echo $sort_base; ?>sort=newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Newest First</option>
            <option value="<?php echo $sort_base; ?>sort=price_low" <?php echo $sort === 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
            <option value="<?php echo $sort_base; ?>sort=price_high" <?php echo $sort === 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
            <option value="<?php echo $sort_base; ?>sort=name" <?php echo $sort === 'name' ? 'selected' : ''; ?>>Name A-Z</option>
            <option value="<?php echo $sort_base; ?>sort=discount" <?php echo $sort === 'discount' ? 'selected' : ''; ?>>Biggest Discount</option>
        </select>
    </div>
</div>

<!-- Cards Grid -->
<div class="section" style="padding-top: 0;">
    <?php if (empty($cards)): ?>
        <div class="cart-empty">
            <i class="fas fa-search"></i>
            <h3>No gift cards found</h3>
            <p>Try adjusting your filters or search terms.</p>
            <a href="catalog.php" class="btn btn-primary mt-3">View All Cards</a>
        </div>
    <?php else: ?>
        <div class="cards-grid">
            <?php foreach ($cards as $card): ?>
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
                            <span class="btn btn-primary btn-sm">View</span>
                        </div>
                    </div>
                </div>
            </a>
            <?php endforeach; ?>
        </div>

        <?php render_pagination($pagination, $base_url); ?>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>
