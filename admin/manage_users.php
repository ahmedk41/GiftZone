<?php
/**
 * GiftZone - Admin: Manage Users
 * Enhanced user management with search, pagination, and role management
 */
$page_title = 'Manage Users';
require_once __DIR__ . '/../functions.php';
require_admin();

// Handle role toggle
if (isset($_GET['toggle_role'])) {
    $user_id = intval($_GET['toggle_role']);
    if (!validate_csrf_token($_GET['token'] ?? '')) {
        set_flash('error', 'Invalid request.');
    } else {
        // Don't let admin change their own role
        if ($user_id == $_SESSION['user_id']) {
            set_flash('error', 'You cannot change your own role.');
        } else {
            $stmt = $pdo->prepare("UPDATE users SET role = IF(role='admin','customer','admin') WHERE id = ?");
            $stmt->execute([$user_id]);
            set_flash('success', 'User role updated.');
        }
    }
    redirect('manage_users.php');
}

// Handle toggle active
if (isset($_GET['toggle_active'])) {
    $user_id = intval($_GET['toggle_active']);
    if (!validate_csrf_token($_GET['token'] ?? '')) {
        set_flash('error', 'Invalid request.');
    } else {
        if ($user_id == $_SESSION['user_id']) {
            set_flash('error', 'You cannot deactivate your own account.');
        } else {
            $stmt = $pdo->prepare("UPDATE users SET is_active = NOT is_active WHERE id = ?");
            $stmt->execute([$user_id]);
            set_flash('success', 'User status updated.');
        }
    }
    redirect('manage_users.php');
}

// Handle delete
if (isset($_GET['delete'])) {
    $user_id = intval($_GET['delete']);
    if (!validate_csrf_token($_GET['token'] ?? '')) {
        set_flash('error', 'Invalid request.');
    } else {
        if ($user_id == $_SESSION['user_id']) {
            set_flash('error', 'You cannot delete your own account.');
        } else {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            set_flash('success', 'User deleted successfully.');
        }
    }
    redirect('manage_users.php');
}

// Search
$search = sanitize_input($_GET['search'] ?? '');
$page_num = max(1, intval($_GET['page'] ?? 1));

$where = "1=1";
$params = [];
if (!empty($search)) {
    $where = "(username LIKE ? OR email LIKE ? OR full_name LIKE ?)";
    $search_term = "%$search%";
    $params = [$search_term, $search_term, $search_term];
}

// Count
$count_stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE $where");
$count_stmt->execute($params);
$total = $count_stmt->fetchColumn();
$pagination = paginate($total, ADMIN_ITEMS_PER_PAGE, $page_num);

// Fetch users
$sql = "SELECT * FROM users WHERE $where ORDER BY created_at DESC LIMIT {$pagination['per_page']} OFFSET {$pagination['offset']}";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

$base_url = 'manage_users.php?search=' . urlencode($search);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="admin-page">
    <div class="d-flex align-center justify-between mb-4">
        <h1><i class="fas fa-users"></i> Manage Users</h1>
        <a href="dashboard.php" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left"></i> Dashboard</a>
    </div>

    <!-- Search Bar -->
    <div class="catalog-toolbar" style="padding: 0; margin-bottom: 24px;">
        <form class="catalog-search" method="GET" action="manage_users.php" style="max-width: 500px;">
            <i class="fas fa-search"></i>
            <input type="text" name="search" placeholder="Search users by name, email, or username..."
                value="<?php echo htmlspecialchars($search); ?>">
        </form>
        <div style="color: var(--text-muted); font-size: 0.875rem;">
            <?php echo $total; ?> user<?php echo $total !== 1 ? 's' : ''; ?> found
        </div>
    </div>

    <!-- Users Table -->
    <div class="admin-table-container">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>User</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Joined</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($users)): ?>
                <tr>
                    <td colspan="6" style="text-align: center; padding: 40px; color: var(--text-muted);">
                        No users found.
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($users as $u): ?>
                <tr>
                    <td>
                        <div class="d-flex align-center gap-2">
                            <div class="user-avatar" style="width: 36px; height: 36px; font-size: 0.8rem; flex-shrink: 0;">
                                <?php echo strtoupper(substr($u['username'], 0, 1)); ?>
                            </div>
                            <div>
                                <strong><?php echo htmlspecialchars($u['username']); ?></strong>
                                <?php if ($u['full_name']): ?>
                                <div style="font-size: 0.75rem; color: var(--text-muted);"><?php echo htmlspecialchars($u['full_name']); ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </td>
                    <td><?php echo htmlspecialchars($u['email']); ?></td>
                    <td>
                        <span class="status-badge <?php echo $u['role'] === 'admin' ? 'completed' : 'pending'; ?>">
                            <?php echo ucfirst($u['role']); ?>
                        </span>
                    </td>
                    <td>
                        <?php if ($u['is_active']): ?>
                            <span style="color: var(--accent-cyan);"><i class="fas fa-check-circle"></i> Active</span>
                        <?php else: ?>
                            <span style="color: var(--accent-red);"><i class="fas fa-times-circle"></i> Inactive</span>
                        <?php endif; ?>
                    </td>
                    <td><?php echo format_date($u['created_at']); ?></td>
                    <td>
                        <?php if ($u['id'] != $_SESSION['user_id']): ?>
                        <div class="admin-actions">
                            <a href="manage_users.php?toggle_role=<?php echo $u['id']; ?>&token=<?php echo generate_csrf_token(); ?>"
                                class="btn btn-secondary btn-sm" title="Toggle Role">
                                <i class="fas fa-user-shield"></i>
                            </a>
                            <a href="manage_users.php?toggle_active=<?php echo $u['id']; ?>&token=<?php echo generate_csrf_token(); ?>"
                                class="btn btn-secondary btn-sm" title="Toggle Active">
                                <i class="fas fa-<?php echo $u['is_active'] ? 'ban' : 'check'; ?>"></i>
                            </a>
                            <a href="manage_users.php?delete=<?php echo $u['id']; ?>&token=<?php echo generate_csrf_token(); ?>"
                                class="btn btn-danger btn-sm delete-confirm"
                                data-name="<?php echo htmlspecialchars($u['username']); ?>">
                                <i class="fas fa-trash"></i>
                            </a>
                        </div>
                        <?php else: ?>
                            <span style="font-size: 0.78rem; color: var(--text-muted);">You</span>
                        <?php endif; ?>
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
