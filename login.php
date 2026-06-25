<?php
/**
 * GiftZone - User Login
 * Secure login with password_verify, session management, and brute-force protection
 */
$page_title = 'Login';
require_once 'functions.php';

// Redirect if already logged in
if (is_logged_in()) {
    redirect('index.php');
}

$errors = [];
$old_username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!validate_csrf_token($_POST[CSRF_TOKEN_NAME] ?? '')) {
        $errors[] = 'Invalid form submission. Please try again.';
    } else {
        $username = sanitize_input($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $old_username = $username;

        if (empty($username) || empty($password)) {
            $errors[] = 'Please enter both username and password.';
        } else {
            // Look up user
            $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $username]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user) {
                // Check brute-force lockout
                if ($user['login_attempts'] >= MAX_LOGIN_ATTEMPTS) {
                    $lockout_expires = strtotime($user['last_login_attempt']) + LOGIN_LOCKOUT_TIME;
                    if (time() < $lockout_expires) {
                        $remaining = ceil(($lockout_expires - time()) / 60);
                        $errors[] = "Account temporarily locked. Try again in {$remaining} minutes.";
                    } else {
                        // Reset attempts after lockout period
                        $stmt = $pdo->prepare("UPDATE users SET login_attempts = 0 WHERE id = ?");
                        $stmt->execute([$user['id']]);
                        $user['login_attempts'] = 0;
                    }
                }

                if (empty($errors)) {
                    // Verify password
                    if (password_verify($password, $user['password_hash'])) {
                        // Check if account is active
                        if (!$user['is_active']) {
                            $errors[] = 'Your account has been deactivated. Contact support.';
                        } else {
                            // Reset login attempts
                            $stmt = $pdo->prepare("UPDATE users SET login_attempts = 0, last_login_attempt = NULL WHERE id = ?");
                            $stmt->execute([$user['id']]);

                            // Set session
                            $_SESSION['user_id'] = $user['id'];
                            $_SESSION['username'] = $user['username'];
                            $_SESSION['user_role'] = $user['role'];
                            $_SESSION['user_email'] = $user['email'];

                            // Regenerate session ID for security
                            session_regenerate_id(true);

                            set_flash('success', 'Welcome back, ' . htmlspecialchars($user['username']) . '!');

                            // Redirect admin to dashboard, users to home
                            if ($user['role'] === 'admin') {
                                redirect('admin/dashboard.php');
                            } else {
                                redirect('index.php');
                            }
                        }
                    } else {
                        // Increment login attempts
                        $stmt = $pdo->prepare("UPDATE users SET login_attempts = login_attempts + 1, last_login_attempt = NOW() WHERE id = ?");
                        $stmt->execute([$user['id']]);
                        $errors[] = 'Invalid username or password.';
                    }
                }
            } else {
                $errors[] = 'Invalid username or password.';
            }
        }
    }
}

require_once 'includes/header.php';
?>

<div class="auth-page">
    <div class="auth-card">
        <div class="auth-header">
            <div class="auth-icon">
                <i class="fas fa-sign-in-alt"></i>
            </div>
            <h2>Welcome Back</h2>
            <p>Log in to your GiftZone account</p>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="flash-message flash-error" style="margin-bottom: 20px;">
                <i class="fas fa-exclamation-circle"></i>
                <span><?php echo implode('<br>', array_map('htmlspecialchars', $errors)); ?></span>
            </div>
        <?php endif; ?>

        <form id="loginForm" method="POST" action="login.php" novalidate>
            <?php csrf_field(); ?>

            <div class="form-group">
                <label for="username">Username or Email</label>
                <div class="input-icon-wrapper">
                    <i class="fas fa-user"></i>
                    <input type="text" id="username" name="username" class="form-input" placeholder="Enter username or email" required
                        value="<?php echo htmlspecialchars($old_username); ?>" autofocus>
                </div>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <div class="input-icon-wrapper">
                    <i class="fas fa-lock"></i>
                    <input type="password" id="password" name="password" class="form-input" placeholder="Enter your password" required>
                    <button type="button" class="password-toggle" data-target="password">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-block btn-lg">
                <i class="fas fa-sign-in-alt"></i> Log In
            </button>
        </form>

        <div class="form-footer">
            Don't have an account? <a href="register.php">Sign up</a>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
