<?php
/**
 * GiftZone - Configuration File
 * Centralized settings for database, site, and security
 */

// ── Session Configuration ──
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_strict_mode', 1);
    session_start();
}

// ── Database Configuration ──
define('DB_HOST', 'localhost');
define('DB_NAME', 'giftzone_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// ── Site Configuration ──
define('SITE_NAME', 'GiftZone');
define('SITE_URL', 'http://localhost:8000');
define('SITE_CURRENCY', 'KWD');
define('SITE_CURRENCY_SYMBOL', 'KD');

// ── Stripe API Configuration (Test Mode) ──
define('STRIPE_PUBLIC_KEY', 'pk_test_YOUR_STRIPE_PUBLIC_KEY');
define('STRIPE_SECRET_KEY', 'sk_test_YOUR_STRIPE_SECRET_KEY');

// ── Security Configuration ──
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_TIME', 900); // 15 minutes in seconds
define('CSRF_TOKEN_NAME', 'csrf_token');

// ── Pagination ──
define('ITEMS_PER_PAGE', 12);
define('ADMIN_ITEMS_PER_PAGE', 15);

// ── CSRF Token Functions ──

/**
 * Generate a CSRF token and store in session
 */
function generate_csrf_token() {
    if (empty($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

/**
 * Output a hidden CSRF input field
 */
function csrf_field() {
    $token = generate_csrf_token();
    echo '<input type="hidden" name="' . CSRF_TOKEN_NAME . '" value="' . htmlspecialchars($token) . '">';
}

/**
 * Validate a CSRF token
 */
function validate_csrf_token($token) {
    if (empty($_SESSION[CSRF_TOKEN_NAME]) || empty($token)) {
        return false;
    }
    $valid = hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
    // Regenerate token after validation
    unset($_SESSION[CSRF_TOKEN_NAME]);
    return $valid;
}

// ── Flash Message System ──

/**
 * Set a flash message
 */
function set_flash($type, $message) {
    $_SESSION['flash_messages'][] = [
        'type' => $type, // success, error, warning, info
        'message' => $message
    ];
}

/**
 * Get and clear flash messages
 */
function get_flash_messages() {
    $messages = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);
    return $messages;
}

/**
 * Render flash messages as HTML
 */
function render_flash_messages() {
    $messages = get_flash_messages();
    foreach ($messages as $msg) {
        $icon = match($msg['type']) {
            'success' => 'fa-check-circle',
            'error' => 'fa-exclamation-circle',
            'warning' => 'fa-exclamation-triangle',
            'info' => 'fa-info-circle',
            default => 'fa-info-circle'
        };
        echo '<div class="flash-message flash-' . htmlspecialchars($msg['type']) . '" data-auto-dismiss>';
        echo '<i class="fas ' . $icon . '"></i>';
        echo '<span>' . htmlspecialchars($msg['message']) . '</span>';
        echo '<button class="flash-close" onclick="this.parentElement.remove()">&times;</button>';
        echo '</div>';
    }
}
?>
