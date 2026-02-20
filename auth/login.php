<?php
/**
 * Login Page — AgriMarket Solutions
 */
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/auth_check.php';

redirect_if_logged_in();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/User.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email']    ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($email) || empty($password)) {
        $error = 'Please enter your email and password.';
    } else {
        $userObj = new User(Database::getInstance());
        $user    = $userObj->login($email, $password);

        if ($user) {
            setFlash('success', 'Hey, ' . htmlspecialchars($user['username']) . ' — good to see you.');
            redirect(role_dashboard_url());
        } else {
            $error = 'Invalid email or password. Please try again.';
        }
    }
}

$pageTitle = 'Login';
$bodyClass = 'page-login';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="login-page">
    <!-- Left: branding panel -->
    <div class="login-panel">
        <div class="login-panel-inner">
            <a href="<?= BASE_URL ?>/index.php" class="login-brand">
                🌾 <?= SITE_NAME ?>
            </a>
            <div class="login-panel-content">
                <h2>Fresh from the farm,<br>direct to your door.</h2>
                <p>Connect with verified farmers and vendors across the region. Source quality agricultural products with full traceability.</p>
                <div class="login-stats">
                    <div class="login-stat"><span>500+</span><small>Verified Vendors</small></div>
                    <div class="login-stat"><span>2,000+</span><small>Products Listed</small></div>
                    <div class="login-stat"><span>10k+</span><small>Happy Customers</small></div>
                </div>
            </div>
            <div class="login-panel-emojis">🌽 🥬 🥛 🌿 🐄</div>
        </div>
    </div>

    <!-- Right: form -->
    <div class="login-form-side">
        <div class="login-form-wrap">
            <h1>Welcome Back</h1>
            <p class="auth-subtitle">Sign in to your <?= SITE_NAME ?> account</p>

            <?php if ($error): ?>
                <div class="login-error">⚠️ <?= sanitize($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="" class="auth-form" id="loginForm">
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" required
                           value="<?= sanitize($_POST['email'] ?? '') ?>"
                           placeholder="you@example.com" autocomplete="email">
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-with-toggle">
                        <input type="password" id="password" name="password" required
                               placeholder="••••••••" autocomplete="current-password">
                        <button type="button" class="toggle-password" onclick="togglePassword('password')">👁</button>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-full">Sign In</button>
            </form>

            <p class="auth-footer-link">
                Don't have an account? <a href="<?= BASE_URL ?>/auth/register.php">Create one here</a>
            </p>

            <!-- Demo accounts banner -->
            <div class="demo-banner">
                <div class="demo-banner-header">🔑 Demo Accounts <span>password: <code>password</code></span></div>
                <div class="demo-banner-grid">
                    <button type="button" class="demo-btn" onclick="fillDemo('admin@agrimarket.test')">
                        <span class="demo-role admin">Admin</span>
                        <small>admin@agrimarket.test</small>
                    </button>
                    <button type="button" class="demo-btn" onclick="fillDemo('vendor@agrimarket.test')">
                        <span class="demo-role vendor">Vendor</span>
                        <small>vendor@agrimarket.test</small>
                    </button>
                    <button type="button" class="demo-btn" onclick="fillDemo('customer@agrimarket.test')">
                        <span class="demo-role customer">Customer</span>
                        <small>customer@agrimarket.test</small>
                    </button>
                    <button type="button" class="demo-btn" onclick="fillDemo('staff@agrimarket.test')">
                        <span class="demo-role staff">Staff</span>
                        <small>staff@agrimarket.test</small>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function fillDemo(email) {
    document.getElementById('email').value = email;
    document.getElementById('password').value = 'password';
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
