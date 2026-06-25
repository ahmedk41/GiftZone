<?php
/**
 * GiftZone - Admin: Manage Gift Cards
 * CRUD operations for gift cards with image upload
 */
$page_title = 'Manage Gift Cards';
require_once __DIR__ . '/../functions.php';
require_admin();

$errors = [];
$editing = false;
$edit_card = null;

// Handle Delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    if (!validate_csrf_token($_GET['token'] ?? '')) {
        set_flash('error', 'Invalid request.');
    } else {
        $stmt = $pdo->prepare("DELETE FROM gift_cards WHERE id = ?");
        $stmt->execute([$id]);
        set_flash('success', 'Gift card deleted successfully.');
    }
    redirect('manage_cards.php');
}

// Handle Edit Load
if (isset($_GET['edit'])) {
    $id = intval($_GET['edit']);
    $stmt = $pdo->prepare("SELECT * FROM gift_cards WHERE id = ?");
    $stmt->execute([$id]);
    $edit_card = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($edit_card) {
        $editing = true;
    }
}

// Handle Add / Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf_token($_POST[CSRF_TOKEN_NAME] ?? '')) {
        $errors[] = 'Invalid form submission.';
    } else {
        $title = sanitize_input($_POST['title'] ?? '');
        $description = sanitize_input($_POST['description'] ?? '');
        $category_id = intval($_POST['category_id'] ?? 0);
        $price = floatval($_POST['price'] ?? 0);
        $original_price = floatval($_POST['original_price'] ?? 0);
        $discount = $original_price > 0 && $original_price > $price
            ? round((($original_price - $price) / $original_price) * 100, 2)
            : 0;
        $stock = intval($_POST['stock'] ?? 100);
        $status = sanitize_input($_POST['status'] ?? 'active');
        $is_featured = isset($_POST['is_featured']) ? 1 : 0;
        $delivery_type = sanitize_input($_POST['delivery_type'] ?? 'email');
        $slug = create_slug($title);

        if (empty($title)) $errors[] = 'Title is required.';
        if ($price <= 0) $errors[] = 'Price must be greater than 0.';
        if ($category_id <= 0) $errors[] = 'Please select a category.';

        if (empty($errors)) {
            if (isset($_POST['card_id']) && !empty($_POST['card_id'])) {
                // Update existing card
                $card_id = intval($_POST['card_id']);
                $stmt = $pdo->prepare("
                    UPDATE gift_cards SET title=?, slug=?, description=?, category_id=?, price=?, original_price=?,
                    discount_percentage=?, stock=?, status=?, is_featured=?, delivery_type=?
                    WHERE id=?
                ");
                $stmt->execute([$title, $slug, $description, $category_id, $price, $original_price,
                    $discount, $stock, $status, $is_featured, $delivery_type, $card_id]);
                set_flash('success', 'Gift card updated successfully!');
            } else {
                // Insert new card
                $stmt = $pdo->prepare("
                    INSERT INTO gift_cards (title, slug, description, category_id, price, original_price,
                    discount_percentage, stock, status, is_featured, delivery_type)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$title, $slug, $description, $category_id, $price, $original_price,
                    $discount, $stock, $status, $is_featured, $delivery_type]);
                set_flash('success', 'Gift card added successfully!');
            }
            redirect('manage_cards.php');
        }
    }
}

// Fetch all cards with pagination
$page_num = max(1, intval($_GET['page'] ?? 1));
$total_stmt = $pdo->query("SELECT COUNT(*) FROM gift_cards");
$total = $total_stmt->fetchColumn();
$pagination = paginate($total, ADMIN_ITEMS_PER_PAGE, $page_num);

$stmt = $pdo->prepare("
    SELECT g.*, c.name as category_name
    FROM gift_cards g
    JOIN categories c ON g.category_id = c.id
    ORDER BY g.created_at DESC
    LIMIT ? OFFSET ?
");
$stmt->execute([$pagination['per_page'], $pagination['offset']]);
$cards = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch categories for dropdown
$categories = $pdo->query("SELECT * FROM categories WHERE is_active = 1 ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="admin-page">
    <div class="d-flex align-center justify-between mb-4">
        <h1><i class="fas fa-gift"></i> Manage Gift Cards</h1>
        <div class="d-flex gap-2">
            <a href="dashboard.php" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left"></i> Dashboard</a>
            <button class="btn btn-primary btn-sm" onclick="document.getElementById('cardFormSection').style.display='block'; window.scrollTo({top: 0, behavior: 'smooth'});">
                <i class="fas fa-plus"></i> Add New Card
            </button>
        </div>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="flash-message flash-error" style="margin-bottom: 20px;">
            <i class="fas fa-exclamation-circle"></i>
            <span><?php echo implode('<br>', $errors); ?></span>
        </div>
    <?php endif; ?>

    <!-- Add/Edit Form -->
    <div id="cardFormSection" class="checkout-section mb-4" style="display: <?php echo ($editing || !empty($errors)) ? 'block' : 'none'; ?>;">
        <h3>
            <span class="step-number"><i class="fas fa-<?php echo $editing ? 'edit' : 'plus'; ?>"></i></span>
            <?php echo $editing ? 'Edit Gift Card' : 'Add New Gift Card'; ?>
        </h3>
        <form method="POST" action="manage_cards.php">
            <?php csrf_field(); ?>
            <?php if ($editing): ?>
                <input type="hidden" name="card_id" value="<?php echo $edit_card['id']; ?>">
            <?php endif; ?>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                <div class="form-group">
                    <label>Title *</label>
                    <input type="text" name="title" class="form-input" required
                        value="<?php echo htmlspecialchars($edit_card['title'] ?? ''); ?>" placeholder="e.g. PlayStation Store Card">
                </div>
                <div class="form-group">
                    <label>Category *</label>
                    <select name="category_id" class="form-input" required>
                        <option value="">Select Category</option>
                        <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>" <?php echo ($edit_card['category_id'] ?? '') == $cat['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label>Description</label>
                <textarea name="description" class="form-input" rows="3" placeholder="Describe the gift card..."><?php echo htmlspecialchars($edit_card['description'] ?? ''); ?></textarea>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 16px;">
                <div class="form-group">
                    <label>Price (KWD) *</label>
                    <input type="number" name="price" class="form-input" step="0.001" min="0" required
                        value="<?php echo $edit_card['price'] ?? ''; ?>" placeholder="10.000">
                </div>
                <div class="form-group">
                    <label>Original Price (KWD)</label>
                    <input type="number" name="original_price" class="form-input" step="0.001" min="0"
                        value="<?php echo $edit_card['original_price'] ?? ''; ?>" placeholder="12.000 (for discount)">
                </div>
                <div class="form-group">
                    <label>Stock</label>
                    <input type="number" name="stock" class="form-input" min="0"
                        value="<?php echo $edit_card['stock'] ?? 100; ?>">
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 16px;">
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" class="form-input">
                        <option value="active" <?php echo ($edit_card['status'] ?? '') === 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo ($edit_card['status'] ?? '') === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        <option value="out_of_stock" <?php echo ($edit_card['status'] ?? '') === 'out_of_stock' ? 'selected' : ''; ?>>Out of Stock</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Delivery Type</label>
                    <select name="delivery_type" class="form-input">
                        <option value="email" <?php echo ($edit_card['delivery_type'] ?? '') === 'email' ? 'selected' : ''; ?>>Email</option>
                        <option value="sms" <?php echo ($edit_card['delivery_type'] ?? '') === 'sms' ? 'selected' : ''; ?>>SMS</option>
                        <option value="both" <?php echo ($edit_card['delivery_type'] ?? '') === 'both' ? 'selected' : ''; ?>>Both</option>
                    </select>
                </div>
                <div class="form-group" style="display: flex; align-items: end; padding-bottom: 4px;">
                    <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; margin-bottom: 0;">
                        <input type="checkbox" name="is_featured" value="1" style="accent-color: var(--primary);"
                            <?php echo ($edit_card['is_featured'] ?? 0) ? 'checked' : ''; ?>>
                        <span>Featured Card</span>
                    </label>
                </div>
            </div>

            <div class="d-flex gap-2 mt-2">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> <?php echo $editing ? 'Update Card' : 'Add Card'; ?>
                </button>
                <button type="button" class="btn btn-secondary" onclick="document.getElementById('cardFormSection').style.display='none';">
                    Cancel
                </button>
            </div>
        </form>
    </div>

    <!-- Cards Table -->
    <div class="admin-table-container">
        <div class="admin-table-header">
            <h3><?php echo $total; ?> Gift Cards</h3>
        </div>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Card</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Status</th>
                    <th>Featured</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($cards as $card): ?>
                <tr>
                    <td>
                        <strong><?php echo htmlspecialchars($card['title']); ?></strong>
                        <div style="font-size: 0.75rem; color: var(--text-muted);"><?php echo htmlspecialchars($card['slug']); ?></div>
                    </td>
                    <td><?php echo htmlspecialchars($card['category_name']); ?></td>
                    <td>
                        <strong><?php echo format_price($card['price']); ?></strong>
                        <?php if ($card['discount_percentage'] > 0): ?>
                            <div style="font-size: 0.72rem; color: var(--accent-pink);"><?php echo round($card['discount_percentage']); ?>% off</div>
                        <?php endif; ?>
                    </td>
                    <td><?php echo $card['stock']; ?></td>
                    <td><span class="status-badge <?php echo $card['status'] === 'active' ? 'completed' : ($card['status'] === 'inactive' ? 'pending' : 'failed'); ?>"><?php echo ucfirst(str_replace('_', ' ', $card['status'])); ?></span></td>
                    <td>
                        <?php if ($card['is_featured']): ?>
                            <i class="fas fa-star" style="color: var(--accent-orange);"></i>
                        <?php else: ?>
                            <i class="far fa-star" style="color: var(--text-muted);"></i>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="admin-actions">
                            <a href="manage_cards.php?edit=<?php echo $card['id']; ?>" class="btn btn-secondary btn-sm">
                                <i class="fas fa-edit"></i>
                            </a>
                            <a href="manage_cards.php?delete=<?php echo $card['id']; ?>&token=<?php echo generate_csrf_token(); ?>"
                                class="btn btn-danger btn-sm delete-confirm"
                                data-name="<?php echo htmlspecialchars($card['title']); ?>">
                                <i class="fas fa-trash"></i>
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php render_pagination($pagination, 'manage_cards.php?x=1'); ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
