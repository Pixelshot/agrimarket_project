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
            setFlash('success', 'Welcome back, ' . htmlspecialchars($user['username']) . '!');
            redirect(role_dashboard_url());
        } else {
            $error = 'Invalid email or password. Please try again.';
        }
    }
}

$pageTitle = 'Login';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="auth-section">
    <div class="auth-card">
        <div class="auth-logo">🌾</div>
        <h1>Welcome Back</h1>
        <p class="auth-subtitle">Sign in to your <?= SITE_NAME ?> account</p>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= sanitize($error) ?></div>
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

        <!-- Demo accounts hint -->
        <div class="demo-hint">
            <strong>Demo Accounts:</strong>
            <ul>
                <li>admin@agrimarket.test / password</li>
                <li>vendor@agrimarket.test / password</li>
                <li>customer@agrimarket.test / password</li>
                <li>staff@agrimarket.test / password</li>
            </ul>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
