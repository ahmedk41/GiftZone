<?php
/**
 * GiftZone - Helper Functions
 * Reusable utilities for the entire application
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/connect.php';

// ── Input Sanitization ──

/**
 * Sanitize user input
 */
function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Validate email format
 */
function validate_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

/**
 * Validate password strength
 */
function validate_password($password) {
    // Minimum 8 chars, at least 1 uppercase, 1 lowercase, 1 number
    return strlen($password) >= 8
        && preg_match('/[A-Z]/', $password)
        && preg_match('/[a-z]/', $password)
        && preg_match('/[0-9]/', $password);
}

// ── Authentication Helpers ──

/**
 * Check if user is logged in
 */
function is_logged_in() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Check if user is admin
 */
function is_admin() {
    return is_logged_in() && isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

/**
 * Require login - redirect to login page if not authenticated
 */
function require_login() {
    if (!is_logged_in()) {
        set_flash('error', 'Please log in to access this page.');
        redirect('login.php');
    }
}

/**
 * Require admin - redirect if not admin
 */
function require_admin() {
    require_login();
    if (!is_admin()) {
        set_flash('error', 'Access denied. Admin privileges required.');
        redirect('index.php');
    }
}

/**
 * Get current user data
 */
function get_current_user_data() {
    if (!is_logged_in()) return null;
    global $pdo;
    $stmt = $pdo->prepare("SELECT id, username, email, full_name, phone, role, created_at FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// ── Navigation & Redirect ──

/**
 * Redirect to a URL
 */
function redirect($url) {
    header("Location: $url");
    exit();
}

/**
 * Get the current page name
 */
function current_page() {
    return basename($_SERVER['PHP_SELF']);
}

// ── Formatting ──

/**
 * Format price with currency
 */
function format_price($price) {
    return number_format($price, 3) . ' ' . SITE_CURRENCY_SYMBOL;
}

/**
 * Format date
 */
function format_date($date) {
    return date('M d, Y', strtotime($date));
}

/**
 * Format date and time
 */
function format_datetime($date) {
    return date('M d, Y h:i A', strtotime($date));
}

/**
 * Generate a unique order number
 */
function generate_order_number() {
    return 'GZ-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
}

/**
 * Generate a gift card code
 */
function generate_card_code() {
    return strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 4) . '-' .
        substr(md5(uniqid(mt_rand(), true)), 0, 4) . '-' .
        substr(md5(uniqid(mt_rand(), true)), 0, 4) . '-' .
        substr(md5(uniqid(mt_rand(), true)), 0, 4));
}

/**
 * Create a URL-friendly slug
 */
function create_slug($string) {
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $string)));
    return $slug;
}

// ── Cart Helpers ──

/**
 * Get cart count for current user
 */
function get_cart_count() {
    if (!is_logged_in()) return 0;
    global $pdo;
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(quantity), 0) as count FROM cart WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return (int) $result['count'];
}

/**
 * Get cart total for current user
 */
function get_cart_total() {
    if (!is_logged_in()) return 0;
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(c.quantity * g.price), 0) as total
        FROM cart c
        JOIN gift_cards g ON c.gift_card_id = g.id
        WHERE c.user_id = ?
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return (float) $result['total'];
}

// ── Pagination Helper ──

/**
 * Calculate pagination details
 */
function paginate($total_items, $per_page, $current_page) {
    $total_pages = max(1, ceil($total_items / $per_page));
    $current_page = max(1, min($current_page, $total_pages));
    $offset = ($current_page - 1) * $per_page;

    return [
        'total_items' => $total_items,
        'per_page' => $per_page,
        'current_page' => $current_page,
        'total_pages' => $total_pages,
        'offset' => $offset,
        'has_prev' => $current_page > 1,
        'has_next' => $current_page < $total_pages
    ];
}

/**
 * Render pagination HTML
 */
function render_pagination($pagination, $base_url) {
    if ($pagination['total_pages'] <= 1) return;

    echo '<div class="pagination">';

    // Previous button
    if ($pagination['has_prev']) {
        echo '<a href="' . $base_url . '&page=' . ($pagination['current_page'] - 1) . '" class="page-btn"><i class="fas fa-chevron-left"></i></a>';
    }

    // Page numbers
    $start = max(1, $pagination['current_page'] - 2);
    $end = min($pagination['total_pages'], $pagination['current_page'] + 2);

    if ($start > 1) {
        echo '<a href="' . $base_url . '&page=1" class="page-btn">1</a>';
        if ($start > 2) echo '<span class="page-dots">...</span>';
    }

    for ($i = $start; $i <= $end; $i++) {
        $active = $i === $pagination['current_page'] ? ' active' : '';
        echo '<a href="' . $base_url . '&page=' . $i . '" class="page-btn' . $active . '">' . $i . '</a>';
    }

    if ($end < $pagination['total_pages']) {
        if ($end < $pagination['total_pages'] - 1) echo '<span class="page-dots">...</span>';
        echo '<a href="' . $base_url . '&page=' . $pagination['total_pages'] . '" class="page-btn">' . $pagination['total_pages'] . '</a>';
    }

    // Next button
    if ($pagination['has_next']) {
        echo '<a href="' . $base_url . '&page=' . ($pagination['current_page'] + 1) . '" class="page-btn"><i class="fas fa-chevron-right"></i></a>';
    }

    echo '</div>';
}

// ── Statistics Helpers (Admin) ──

/**
 * Get dashboard statistics
 */
function get_dashboard_stats() {
    global $pdo;

    $stats = [];

    // Total users
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'customer'");
    $stats['total_users'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    // Total orders
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM orders");
    $stats['total_orders'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    // Total revenue
    $stmt = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) as total FROM orders WHERE payment_status = 'completed'");
    $stats['total_revenue'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    // Total gift cards
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM gift_cards WHERE status = 'active'");
    $stats['total_cards'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    // Recent orders
    $stmt = $pdo->query("
        SELECT o.*, u.username
        FROM orders o
        JOIN users u ON o.user_id = u.id
        ORDER BY o.created_at DESC
        LIMIT 5
    ");
    $stats['recent_orders'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Popular cards
    $stmt = $pdo->query("
        SELECT g.title, g.image_url, COUNT(oi.id) as order_count
        FROM gift_cards g
        LEFT JOIN order_items oi ON g.id = oi.gift_card_id
        GROUP BY g.id
        ORDER BY order_count DESC
        LIMIT 5
    ");
    $stats['popular_cards'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    return $stats;
}
?>
