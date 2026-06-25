<?php
/**
 * GiftZone - Header Include
 * Common navigation bar and HTML head
 */
require_once __DIR__ . '/../functions.php';

$cart_count = get_cart_count();
$current = current_page();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="GiftZone - Your premier destination for digital gift cards and e-cards in Kuwait. Gaming, shopping, entertainment, and more.">
    <meta name="keywords" content="gift cards, e-cards, digital gifts, Kuwait, gaming cards, shopping vouchers">
    <title><?php echo isset($page_title) ? htmlspecialchars($page_title) . ' | ' . SITE_NAME : SITE_NAME . ' - Digital Gift Cards & E-Cards'; ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/style.css">
</head>
<body>
    <!-- Flash Messages -->
    <div id="flash-container">
        <?php render_flash_messages(); ?>
    </div>

    <!-- Navigation -->
    <nav class="navbar" id="navbar">
        <div class="nav-container">
            <a href="<?php echo SITE_URL; ?>/index.php" class="nav-logo">
                <i class="fas fa-gift"></i>
                <span>Gift<span class="logo-accent">Zone</span></span>
            </a>

            <div class="nav-links" id="navLinks">
                <a href="<?php echo SITE_URL; ?>/index.php" class="nav-link <?php echo $current === 'index.php' ? 'active' : ''; ?>">
                    <i class="fas fa-home"></i> Home
                </a>
                <a href="<?php echo SITE_URL; ?>/catalog.php" class="nav-link <?php echo $current === 'catalog.php' ? 'active' : ''; ?>">
                    <i class="fas fa-th-large"></i> Catalog
                </a>
                <?php if (is_admin()): ?>
                <a href="<?php echo SITE_URL; ?>/admin/dashboard.php" class="nav-link <?php echo strpos($current, 'admin') !== false ? 'active' : ''; ?>">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
                <?php endif; ?>
            </div>

            <div class="nav-actions">
                <?php if (is_logged_in()): ?>
                    <a href="<?php echo SITE_URL; ?>/cart.php" class="nav-cart" id="navCart">
                        <i class="fas fa-shopping-cart"></i>
                        <span class="cart-badge" id="cartBadge"><?php echo $cart_count; ?></span>
                    </a>
                    <div class="nav-user-menu">
                        <button class="nav-user-btn" id="userMenuBtn">
                            <div class="user-avatar"><?php echo strtoupper(substr($_SESSION['username'] ?? 'U', 0, 1)); ?></div>
                            <span class="user-name"><?php echo htmlspecialchars($_SESSION['username'] ?? 'User'); ?></span>
                            <i class="fas fa-chevron-down"></i>
                        </button>
                        <div class="user-dropdown" id="userDropdown">
                            <a href="<?php echo SITE_URL; ?>/profile.php"><i class="fas fa-user"></i> My Profile</a>
                            <a href="<?php echo SITE_URL; ?>/profile.php?tab=orders"><i class="fas fa-receipt"></i> My Orders</a>
                            <?php if (is_admin()): ?>
                            <a href="<?php echo SITE_URL; ?>/admin/dashboard.php"><i class="fas fa-cog"></i> Admin Panel</a>
                            <?php endif; ?>
                            <div class="dropdown-divider"></div>
                            <a href="<?php echo SITE_URL; ?>/logout.php" class="logout-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
                        </div>
                    </div>
                <?php else: ?>
                    <a href="<?php echo SITE_URL; ?>/login.php" class="nav-btn nav-btn-outline">Login</a>
                    <a href="<?php echo SITE_URL; ?>/register.php" class="nav-btn nav-btn-primary">Sign Up</a>
                <?php endif; ?>

                <button class="nav-toggle" id="navToggle">
                    <span></span><span></span><span></span>
                </button>
            </div>
        </div>
    </nav>

    <main class="main-content">
