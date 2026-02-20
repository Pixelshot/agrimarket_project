<?php
/**
 * Registration Page — AgriMarket Solutions
 * Handles both Customer and Vendor registration.
 */
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/auth_check.php';

redirect_if_logged_in();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/User.php';
require_once __DIR__ . '/../classes/Vendor.php';

$errors = [];
$formData = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData = [
        'role'          => in_array($_POST['role'] ?? '', ['customer','vendor']) ? $_POST['role'] : 'customer',
        'username'      => trim($_POST['username']     ?? ''),
        'email'         => strtolower(trim($_POST['email'] ?? '')),
        'password'      => $_POST['password']          ?? '',
        'confirm_pass'  => $_POST['confirm_password']  ?? '',
        'first_name'    => trim($_POST['first_name']   ?? ''),
        'last_name'     => trim($_POST['last_name']    ?? ''),
        'phone'         => trim($_POST['phone']        ?? ''),
        'address'       => trim($_POST['address']      ?? ''),
        'business_name' => trim($_POST['business_name'] ?? ''),
        'business_desc' => trim($_POST['business_desc'] ?? ''),
    ];

    // Validation
    if (empty($formData['username']) || strlen($formData['username']) < 3) {
        $errors[] = 'Username must be at least 3 characters.';
    }
    if (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (strlen($formData['password']) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }
    if ($formData['password'] !== $formData['confirm_pass']) {
        $errors[] = 'Passwords do not match.';
    }
    if ($formData['role'] === 'vendor' && empty($formData['business_name'])) {
        $errors[] = 'Business name is required for vendor registration.';
    }

    if (empty($errors)) {
        $db      = Database::getInstance();
        $userObj = new User($db);

        if ($userObj->exists('username', $formData['username'])) {
            $errors[] = 'That username is already taken.';
        }
        if ($userObj->exists('email', $formData['email'])) {
            $errors[] = 'An account with that email already exists.';
        }

        if (empty($errors)) {
            // Create user
            $userId = $userObj->register($formData);

            if ($formData['role'] === 'vendor') {
                // Create vendor profile (pending approval)
                $vendorObj = new Vendor($db);
                $vendorObj->createVendorProfile($userId, $formData['business_name'], $formData['business_desc']);

                setFlash('info',
                    'Your vendor account has been created. Please wait for admin approval before listing products.');
            } else {
                setFlash('success', 'Account created! Please log in.');
            }
            redirect(BASE_URL . '/auth/login.php');
        }
    }
}

$pageTitle = 'Create Account';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="auth-section">
    <div class="auth-card auth-card--wide">
        <div class="auth-logo">🌾</div>
        <h1>Create Your Account</h1>
        <p class="auth-subtitle">Join <?= SITE_NAME ?> — the agricultural marketplace</p>

        <!-- Role Selector Tabs -->
        <div class="role-tabs" id="roleTabs">
            <button type="button"
                    class="role-tab <?= ($formData['role'] ?? 'customer') === 'customer' ? 'active' : '' ?>"
                    onclick="selectRole('customer')">
                🛒 I'm a Customer
            </button>
            <button type="button"
                    class="role-tab <?= ($formData['role'] ?? '') === 'vendor' ? 'active' : '' ?>"
                    onclick="selectRole('vendor')">
                🌱 I'm a Vendor / Farmer
            </button>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <span class="banner-icon">✕</span>
                <span class="banner-body"><ul><?php foreach ($errors as $e): ?><li><?= sanitize($e) ?></li><?php endforeach; ?></ul></span>
            </div>
        <?php endif; ?>

        <form method="POST" action="" class="auth-form" id="registerForm">
            <input type="hidden" name="role" id="roleInput"
                   value="<?= sanitize($formData['role'] ?? 'customer') ?>">

            <div class="form-row">
                <div class="form-group">
                    <label for="first_name">First Name</label>
                    <input type="text" id="first_name" name="first_name"
                           value="<?= sanitize($formData['first_name'] ?? '') ?>" placeholder="John">
                </div>
                <div class="form-group">
                    <label for="last_name">Last Name</label>
                    <input type="text" id="last_name" name="last_name"
                           value="<?= sanitize($formData['last_name'] ?? '') ?>" placeholder="Smith">
                </div>
            </div>

            <div class="form-group">
                <label for="username">Username <span class="required">*</span></label>
                <input type="text" id="username" name="username" required minlength="3"
                       value="<?= sanitize($formData['username'] ?? '') ?>" placeholder="johnsmith">
            </div>

            <div class="form-group">
                <label for="email">Email Address <span class="required">*</span></label>
                <input type="email" id="email" name="email" required
                       value="<?= sanitize($formData['email'] ?? '') ?>" placeholder="you@example.com">
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="password">Password <span class="required">*</span></label>
                    <div class="input-with-toggle">
                        <input type="password" id="password" name="password" required minlength="8"
                               placeholder="Min 8 characters">
                        <button type="button" class="toggle-password" onclick="togglePassword('password')">👁</button>
                    </div>
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm Password <span class="required">*</span></label>
                    <input type="password" id="confirm_password" name="confirm_password" required
                           placeholder="Repeat password">
                </div>
            </div>

            <div class="form-group">
                <label for="phone">Phone Number</label>
                <input type="tel" id="phone" name="phone"
                       value="<?= sanitize($formData['phone'] ?? '') ?>" placeholder="+1 555-0100">
            </div>

            <div class="form-group">
                <label for="address">Address</label>
                <textarea id="address" name="address" rows="2"
                          placeholder="Street, City, Country"><?= sanitize($formData['address'] ?? '') ?></textarea>
            </div>

            <!-- Vendor-only fields -->
            <div id="vendorFields" style="display:<?= ($formData['role'] ?? '') === 'vendor' ? 'block' : 'none' ?>">
                <hr class="form-divider">
                <h3>Business Information</h3>
                <div class="form-group">
                    <label for="business_name">Business Name <span class="required">*</span></label>
                    <input type="text" id="business_name" name="business_name"
                           value="<?= sanitize($formData['business_name'] ?? '') ?>"
                           placeholder="Green Valley Farms">
                </div>
                <div class="form-group">
                    <label for="business_desc">Business Description</label>
                    <textarea id="business_desc" name="business_desc" rows="3"
                              placeholder="Describe your farm or business..."><?= sanitize($formData['business_desc'] ?? '') ?></textarea>
                </div>
                <div class="alert alert-info">
                    <span class="banner-icon">ℹ</span>
                    <span class="banner-body">Vendor accounts require admin approval before products become visible to buyers.</span>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-full">Create Account</button>
        </form>

        <p class="auth-footer-link">
            Already have an account? <a href="<?= BASE_URL ?>/auth/login.php">Sign in here</a>
        </p>
    </div>
</section>

<script>
function selectRole(role) {
    document.getElementById('roleInput').value = role;
    document.querySelectorAll('.role-tab').forEach(t => t.classList.remove('active'));
    event.target.classList.add('active');
    document.getElementById('vendorFields').style.display = role === 'vendor' ? 'block' : 'none';
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
