<?php
/**
 * GiftZone - User Registration
 * Secure registration with bcrypt password hashing and input validation
 */
$page_title = 'Create Account';
require_once 'functions.php';

// Redirect if already logged in
if (is_logged_in()) {
    redirect('index.php');
}

$errors = [];
$old = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!validate_csrf_token($_POST[CSRF_TOKEN_NAME] ?? '')) {
        $errors[] = 'Invalid form submission. Please try again.';
    } else {
        // Sanitize inputs
        $username = sanitize_input($_POST['username'] ?? '');
        $email = sanitize_input($_POST['email'] ?? '');
        $full_name = sanitize_input($_POST['full_name'] ?? '');
        $password = $_POST['password'] ?? '';
        $cpassword = $_POST['cpassword'] ?? '';

        $old = ['username' => $username, 'email' => $email, 'full_name' => $full_name];

        // Validation
        if (empty($username) || strlen($username) < 3) {
            $errors[] = 'Username must be at least 3 characters.';
        }
        if (!validate_email($email)) {
            $errors[] = 'Please enter a valid email address.';
        }
        if (!validate_password($password)) {
            $errors[] = 'Password must be at least 8 characters with uppercase, lowercase, and a number.';
        }
        if ($password !== $cpassword) {
            $errors[] = 'Passwords do not match.';
        }

        if (empty($errors)) {
            // Check if username or email already exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);

            if ($stmt->fetch()) {
                $errors[] = 'Username or email already registered.';
            } else {
                // Hash password and insert user
                $password_hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

                $stmt = $pdo->prepare("INSERT INTO users (username, email, full_name, password_hash) VALUES (?, ?, ?, ?)");
                $result = $stmt->execute([$username, $email, $full_name, $password_hash]);

                if ($result) {
                    set_flash('success', 'Account created successfully! Please log in.');
                    redirect('login.php');
                } else {
                    $errors[] = 'Registration failed. Please try again.';
                }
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
                <i class="fas fa-user-plus"></i>
            </div>
            <h2>Create Account</h2>
            <p>Join GiftZone and start gifting today</p>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="flash-message flash-error" style="margin-bottom: 20px;">
                <i class="fas fa-exclamation-circle"></i>
                <span><?php echo implode('<br>', array_map('htmlspecialchars', $errors)); ?></span>
            </div>
        <?php endif; ?>

        <form id="registerForm" method="POST" action="register.php" novalidate>
            <?php csrf_field(); ?>

            <div class="form-group">
                <label for="full_name">Full Name</label>
                <div class="input-icon-wrapper">
                    <i class="fas fa-user"></i>
                    <input type="text" id="full_name" name="full_name" class="form-input" placeholder="Enter your full name"
                        value="<?php echo htmlspecialchars($old['full_name'] ?? ''); ?>">
                </div>
            </div>

            <div class="form-group">
                <label for="username">Username *</label>
                <div class="input-icon-wrapper">
                    <i class="fas fa-at"></i>
                    <input type="text" id="username" name="username" class="form-input" placeholder="Choose a username" required
                        value="<?php echo htmlspecialchars($old['username'] ?? ''); ?>">
                </div>
                <div class="form-error" id="usernameError">Username must be at least 3 characters</div>
            </div>

            <div class="form-group">
                <label for="email">Email Address *</label>
                <div class="input-icon-wrapper">
                    <i class="fas fa-envelope"></i>
                    <input type="email" id="email" name="email" class="form-input" placeholder="you@example.com" required
                        value="<?php echo htmlspecialchars($old['email'] ?? ''); ?>">
                </div>
                <div class="form-error" id="emailError">Please enter a valid email address</div>
            </div>

            <div class="form-group">
                <label for="password">Password *</label>
                <div class="input-icon-wrapper">
                    <i class="fas fa-lock"></i>
                    <input type="password" id="password" name="password" class="form-input" placeholder="Min 8 chars, uppercase, lowercase, number" required>
                    <button type="button" class="password-toggle" data-target="password">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
                <div class="form-error" id="passwordError">Must be 8+ chars with uppercase, lowercase, and number</div>
            </div>

            <div class="form-group">
                <label for="cpassword">Confirm Password *</label>
                <div class="input-icon-wrapper">
                    <i class="fas fa-lock"></i>
                    <input type="password" id="cpassword" name="cpassword" class="form-input" placeholder="Re-enter your password" required>
                </div>
                <div class="form-error" id="cpasswordError">Passwords do not match</div>
            </div>

            <button type="submit" class="btn btn-primary btn-block btn-lg">
                <i class="fas fa-user-plus"></i> Create Account
            </button>
        </form>

        <div class="form-footer">
            Already have an account? <a href="login.php">Log in</a>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
