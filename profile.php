<?php
/**
 * GiftZone - User Profile
 * View/edit profile and order history
 */
$page_title = 'My Profile';
require_once 'functions.php';
require_login();

$user = get_current_user_data();
$tab = $_GET['tab'] ?? 'profile';
$errors = [];
$success = false;

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    if (!validate_csrf_token($_POST[CSRF_TOKEN_NAME] ?? '')) {
        $errors[] = 'Invalid form submission.';
    } else {
        $full_name = sanitize_input($_POST['full_name'] ?? '');
        $phone = sanitize_input($_POST['phone'] ?? '');
        $email = sanitize_input($_POST['email'] ?? '');

        if (!validate_email($email)) {
            $errors[] = 'Please enter a valid email address.';
        }

        // Check if email is taken by another user
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->execute([$email, $_SESSION['user_id']]);
        if ($stmt->fetch()) {
            $errors[] = 'Email is already in use by another account.';
        }

        if (empty($errors)) {
            $stmt = $pdo->prepare("UPDATE users SET full_name = ?, phone = ?, email = ? WHERE id = ?");
            $stmt->execute([$full_name, $phone, $email, $_SESSION['user_id']]);
            $_SESSION['user_email'] = $email;
            set_flash('success', 'Profile updated successfully!');
            redirect('profile.php');
        }
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    if (!validate_csrf_token($_POST[CSRF_TOKEN_NAME] ?? '')) {
        $errors[] = 'Invalid form submission.';
    } else {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        // Verify current password
        $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $hash = $stmt->fetchColumn();

        if (!password_verify($current_password, $hash)) {
            $errors[] = 'Current password is incorrect.';
        }
        if (!validate_password($new_password)) {
            $errors[] = 'New password must be at least 8 characters with uppercase, lowercase, and a number.';
        }
        if ($new_password !== $confirm_password) {
            $errors[] = 'New passwords do not match.';
        }

        if (empty($errors)) {
            $new_hash = password_hash($new_password, PASSWORD_BCRYPT, ['cost' => 12]);
            $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
            $stmt->execute([$new_hash, $_SESSION['user_id']]);
            set_flash('success', 'Password changed successfully!');
            redirect('profile.php?tab=password');
        }
    }
    $tab = 'password';
}

// Get user's orders
$orders = [];
if ($tab === 'orders') {
    $stmt = $pdo->prepare("
        SELECT o.*, COUNT(oi.id) as item_count
        FROM orders o
        LEFT JOIN order_items oi ON o.id = oi.order_id
        WHERE o.user_id = ?
        GROUP BY o.id
        ORDER BY o.created_at DESC
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

require_once 'includes/header.php';
?>

<div class="profile-page">
    <div class="profile-layout">
        <!-- Sidebar -->
        <div class="profile-sidebar">
            <div class="profile-avatar">
                <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
            </div>
            <h3><?php echo htmlspecialchars($user['full_name'] ?: $user['username']); ?></h3>
            <p class="user-email"><?php echo htmlspecialchars($user['email']); ?></p>
            <p class="user-email" style="margin-bottom: 4px;">Member since <?php echo format_date($user['created_at']); ?></p>

            <nav class="profile-nav">
                <a href="profile.php?tab=profile" class="<?php echo $tab === 'profile' ? 'active' : ''; ?>">
                    <i class="fas fa-user"></i> My Profile
                </a>
                <a href="profile.php?tab=orders" class="<?php echo $tab === 'orders' ? 'active' : ''; ?>">
                    <i class="fas fa-receipt"></i> Order History
                </a>
                <a href="profile.php?tab=password" class="<?php echo $tab === 'password' ? 'active' : ''; ?>">
                    <i class="fas fa-lock"></i> Change Password
                </a>
            </nav>
        </div>

        <!-- Content -->
        <div class="profile-content">
            <?php if (!empty($errors)): ?>
                <div class="flash-message flash-error" style="margin-bottom: 20px;">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?php echo implode('<br>', array_map('htmlspecialchars', $errors)); ?></span>
                </div>
            <?php endif; ?>

            <?php if ($tab === 'profile'): ?>
                <h2><i class="fas fa-user"></i> Edit Profile</h2>
                <form method="POST" action="profile.php">
                    <?php csrf_field(); ?>
                    <input type="hidden" name="update_profile" value="1">

                    <div class="form-group">
                        <label for="full_name">Full Name</label>
                        <input type="text" id="full_name" name="full_name" class="form-input"
                            value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>" placeholder="Your full name">
                    </div>

                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" class="form-input" value="<?php echo htmlspecialchars($user['username']); ?>" disabled>
                    </div>

                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" name="email" class="form-input"
                            value="<?php echo htmlspecialchars($user['email']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="phone">Phone Number</label>
                        <input type="tel" id="phone" name="phone" class="form-input"
                            value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" placeholder="+965 XXXX XXXX">
                    </div>

                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Save Changes
                    </button>
                </form>

            <?php elseif ($tab === 'orders'): ?>
                <h2><i class="fas fa-receipt"></i> Order History</h2>
                <?php if (empty($orders)): ?>
                    <div class="cart-empty">
                        <i class="fas fa-receipt"></i>
                        <h3>No orders yet</h3>
                        <p>Your order history will appear here after your first purchase.</p>
                        <a href="catalog.php" class="btn btn-primary mt-3">Browse Gift Cards</a>
                    </div>
                <?php else: ?>
                    <table class="orders-table">
                        <thead>
                            <tr>
                                <th>Order #</th>
                                <th>Date</th>
                                <th>Items</th>
                                <th>Total</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $order): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($order['order_number']); ?></strong></td>
                                <td><?php echo format_date($order['created_at']); ?></td>
                                <td><?php echo $order['item_count']; ?> item(s)</td>
                                <td><strong><?php echo format_price($order['total_amount']); ?></strong></td>
                                <td>
                                    <span class="status-badge <?php echo $order['payment_status']; ?>">
                                        <?php echo ucfirst($order['payment_status']); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>

            <?php elseif ($tab === 'password'): ?>
                <h2><i class="fas fa-lock"></i> Change Password</h2>
                <form method="POST" action="profile.php">
                    <?php csrf_field(); ?>
                    <input type="hidden" name="change_password" value="1">

                    <div class="form-group">
                        <label for="current_password">Current Password</label>
                        <div class="input-icon-wrapper">
                            <i class="fas fa-lock"></i>
                            <input type="password" id="current_password" name="current_password" class="form-input" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="new_password">New Password</label>
                        <div class="input-icon-wrapper">
                            <i class="fas fa-lock"></i>
                            <input type="password" id="new_password" name="new_password" class="form-input"
                                placeholder="Min 8 chars, uppercase, lowercase, number" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">Confirm New Password</label>
                        <div class="input-icon-wrapper">
                            <i class="fas fa-lock"></i>
                            <input type="password" id="confirm_password" name="confirm_password" class="form-input" required>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-key"></i> Update Password
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
