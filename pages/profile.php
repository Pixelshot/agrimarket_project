<?php
/**
 * Profile Page
 * This page lets users manage their account. It has four tabs:
 * 1. Profile (edit personal info)
 * 2. Notifications (view and mark as read)
 * 3. Security (change password)
 * 4. Settings (notification preferences)
 *
 * Each tab has its own POST form that talks to the database through the User class.
 */
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../classes/User.php';
require_once __DIR__ . '/../classes/Notification.php';

// Any logged in user can access their profile
require_role(['admin', 'staff', 'vendor', 'customer']);

// Set up the database connection and get the current user's data
$db = Database::getInstance();
$userObj = new User($db);
$notifObj = new Notification($db);
$uid = current_user_id();
$user = $userObj->getById($uid);

$success = '';
$errors = [];

// ── Form Handler: Profile Update ─────────────────────────────
// This runs when the user submits the profile edit form.
// It collects the form data, handles the optional image upload,
// then calls updateProfile() to save everything to the database.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $data = [
        'first_name' => trim($_POST['first_name'] ?? ''),
        'last_name' => trim($_POST['last_name'] ?? ''),
        'phone' => trim($_POST['phone'] ?? ''),
        'address' => trim($_POST['address'] ?? ''),
    ];

    // If the user uploaded a new profile image, try to save it
    if (!empty($_FILES['profile_image']['name'])) {
        try {
            $data['profile_image'] = uploadImage($_FILES['profile_image'], 'avatars');
        } catch (RuntimeException $e) {
            $errors[] = 'Image upload failed: ' . $e->getMessage();
        }
    }

    // Only update if there are no errors from the image upload
    if (empty($errors)) {
        $userObj->updateProfile($uid, $data);
        $user = $userObj->getById($uid); // reload the user data so the page shows the new info
        $success = 'Profile updated successfully.';
    }
}

// ── Form Handler: Password Change ────────────────────────────
// This runs when the user submits the password change form.
// We verify the current password first, then check the new password is valid.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current = $_POST['current_password'] ?? '';
    $new = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    // Validate the password change step by step
    if (!password_verify($current, $user['password_hash'])) {
        $errors[] = 'Current password is incorrect.';
    } elseif (strlen($new) < 8) {
        $errors[] = 'New password must be at least 8 characters.';
    } elseif ($new !== $confirm) {
        $errors[] = 'New passwords do not match.';
    } else {
        // Everything looks good, update the password in the database
        $userObj->changePassword($uid, $new);
        $success = 'Password changed successfully.';
    }
}

// ── Form Handler: Mark All Notifications Read ────────────────
// This runs when the user clicks the "Mark All as Read" button
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_all_read'])) {
    $notifObj->markAllRead($uid);
    redirect(BASE_URL . '/pages/profile.php?tab=notifications');
}

// Mark a single notification as read when clicked
if (isset($_GET['read'])) {
    $notifObj->markRead((int) $_GET['read'], $uid);
    redirect(BASE_URL . '/pages/profile.php?tab=notifications');
}

// ── Form Handler: Save Settings ──────────────────────────────
// This runs when the user saves their notification preferences.
// The preferences get stored in the database through savePreferences().
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_settings'])) {
    $prefs = [
        'notify_email' => isset($_POST['notify_email']) ? '1' : '0',
        'notify_sms' => isset($_POST['notify_sms']) ? '1' : '0',
        'notify_push' => isset($_POST['notify_push']) ? '1' : '0',
        'theme' => in_array($_POST['theme'] ?? '', ['light', 'dark']) ? $_POST['theme'] : 'light',
    ];
    $userObj->savePreferences($uid, $prefs);
    $success = 'Settings saved successfully.';
}

// Figure out which tab is active and load the data we need
$activeTab = sanitize($_GET['tab'] ?? 'profile');
$notifications = $notifObj->getAll($uid);
$userPrefs = $userObj->getPreferences($uid);

$pageTitle = 'My Profile';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="profile-section">
    <h1>My Account</h1>

    <!-- Tab navigation -->
    <div class="tab-nav">
        <a href="?tab=profile" class="tab-btn <?= $activeTab === 'profile' ? 'active' : '' ?>">👤 Profile</a>
        <a href="?tab=notifications" class="tab-btn <?= $activeTab === 'notifications' ? 'active' : '' ?>">
            🔔 Notifications
            <?php $unread = $notifObj->countUnread($uid);
            if ($unread): ?>
                <span class="badge"><?= $unread ?></span>
            <?php endif; ?>
        </a>
        <a href="?tab=security" class="tab-btn <?= $activeTab === 'security' ? 'active' : '' ?>">🔒 Security</a>
        <a href="?tab=settings" class="tab-btn <?= $activeTab === 'settings' ? 'active' : '' ?>">⚙️ Settings</a>
    </div>

    <!-- Show success or error messages -->
    <?php if ($success): ?>
        <div class="alert alert-success"><span class="banner-icon">✓</span><span
                class="banner-body"><?= sanitize($success) ?></span></div><?php endif; ?>
    <?php if (!empty($errors)): ?>
        <div class="alert alert-error"><span class="banner-icon">✕</span><span
                class="banner-body"><?php foreach ($errors as $e): ?>
                    <p><?= sanitize($e) ?></p><?php endforeach; ?>
            </span></div>
    <?php endif; ?>

    <!-- Profile Edit Tab -->
    <?php if ($activeTab === 'profile'): ?>
        <div class="profile-card">
            <div class="profile-avatar-section">
                <?php if ($user['profile_image']): ?>
                    <img src="<?= sanitize($user['profile_image']) ?>" alt="Avatar" class="profile-avatar">
                <?php else: ?>
                    <div class="profile-avatar-placeholder">👤</div>
                <?php endif; ?>
                <div>
                    <strong><?= sanitize($user['username']) ?></strong>
                    <span class="role-badge"><?= ucfirst($user['role']) ?></span>
                </div>
            </div>

            <!-- Profile edit form that POSTs back to this same page -->
            <form method="POST" enctype="multipart/form-data" class="profile-form">
                <div class="form-row">
                    <div class="form-group">
                        <label>First Name</label>
                        <input type="text" name="first_name" value="<?= sanitize($user['first_name'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>Last Name</label>
                        <input type="text" name="last_name" value="<?= sanitize($user['last_name'] ?? '') ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label>Email (read-only)</label>
                    <input type="email" value="<?= sanitize($user['email']) ?>" disabled>
                </div>
                <div class="form-group">
                    <label>Phone</label>
                    <input type="tel" name="phone" value="<?= sanitize($user['phone'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Address</label>
                    <textarea name="address" rows="3"><?= sanitize($user['address'] ?? '') ?></textarea>
                </div>
                <div class="form-group">
                    <label>Profile Photo</label>
                    <input type="file" name="profile_image" accept="image/*">
                    <small>Max 5 MB. JPEG, PNG, WebP supported.</small>
                </div>
                <button type="submit" name="update_profile" class="btn btn-primary">Save Changes</button>
            </form>
        </div>

        <!-- Security Tab (Password Change Form) -->
    <?php elseif ($activeTab === 'security'): ?>
        <div class="profile-card">
            <h3>Change Password</h3>
            <form method="POST" class="profile-form">
                <div class="form-group">
                    <label>Current Password</label>
                    <input type="password" name="current_password" required>
                </div>
                <div class="form-group">
                    <label>New Password</label>
                    <input type="password" name="new_password" required minlength="8">
                </div>
                <div class="form-group">
                    <label>Confirm New Password</label>
                    <input type="password" name="confirm_password" required>
                </div>
                <button type="submit" name="change_password" class="btn btn-primary">Update Password</button>
            </form>
        </div>

        <!-- Notifications Tab -->
    <?php elseif ($activeTab === 'notifications'): ?>
        <div class="notifications-panel">
            <div class="notif-header">
                <h3>Notifications</h3>
                <?php if ($notifObj->countUnread($uid) > 0): ?>
                    <form method="POST">
                        <button type="submit" name="mark_all_read" class="btn btn-sm btn-outline">
                            Mark All as Read
                        </button>
                    </form>
                <?php endif; ?>
            </div>

            <?php if (empty($notifications)): ?>
                <p class="empty-state">No notifications yet.</p>
            <?php else: ?>
                <div class="notifications-list">
                    <!-- Loop through each notification and display it -->
                    <?php foreach ($notifications as $notif): ?>
                        <div class="notif-item <?= $notif['is_read'] ? 'read' : 'unread' ?>">
                            <div class="notif-icon">
                                <?php
                                // Pick an icon based on the notification type
                                $icons = [
                                    'order_update' => '📦',
                                    'low_stock' => '⚠️',
                                    'review' => '⭐',
                                    'system' => '🔧',
                                    'task' => '📋',
                                    'promotional' => '🎉',
                                ];
                                echo $icons[$notif['type']] ?? '🔔';
                                ?>
                            </div>
                            <div class="notif-body">
                                <strong><?= sanitize($notif['title']) ?></strong>
                                <p><?= sanitize($notif['message']) ?></p>
                                <small><?= timeAgo($notif['created_at']) ?></small>
                            </div>
                            <?php if (!$notif['is_read']): ?>
                                <a href="?tab=notifications&read=<?= $notif['notification_id'] ?>" class="notif-mark-read"
                                    title="Mark as read">✓</a>
                            <?php endif; ?>
                            <?php if ($notif['link']): ?>
                                <a href="<?= sanitize($notif['link']) ?>" class="btn btn-sm btn-outline">View →</a>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <!-- Settings Tab -->
    <?php if ($activeTab === 'settings'): ?>
        <div class="profile-card">
            <h3>⚙️ Account Settings</h3>
            <form method="POST" class="profile-form">

                <fieldset class="settings-group">
                    <legend>Notification Channels</legend>
                    <p class="settings-help">Choose how you receive notifications. In-app notifications are always on.</p>

                    <label class="toggle-label">
                        <input type="checkbox" name="notify_email" value="1" <?= $userPrefs['notify_email'] === '1' ? 'checked' : '' ?>>
                        <span class="toggle-switch"></span>
                        📧 Email Notifications
                    </label>
                    <label class="toggle-label">
                        <input type="checkbox" name="notify_sms" value="1" <?= $userPrefs['notify_sms'] === '1' ? 'checked' : '' ?>>
                        <span class="toggle-switch"></span>
                        📱 SMS Notifications
                    </label>
                    <label class="toggle-label">
                        <input type="checkbox" name="notify_push" value="1" <?= $userPrefs['notify_push'] === '1' ? 'checked' : '' ?>>
                        <span class="toggle-switch"></span>
                        🔔 Push Notifications
                    </label>

                    <div class="mock-notif-info"
                        style="margin-top: 1rem; padding: 1rem; background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; font-size: .85rem; color: #374151;">
                        <strong>📋 How Mock Notifications Work</strong>
                        <p style="margin: .4rem 0 0;">Since this is a simulated environment, email, SMS, and push
                            notifications are <strong>not actually sent</strong>. Instead, they are logged to text files
                            that you can review:</p>
                        <ul style="margin: .5rem 0 0; padding-left: 1.25rem; list-style: disc;">
                            <li><strong>Email</strong> → <code>uploads/logs/email_log.txt</code></li>
                            <li><strong>SMS</strong> → <code>uploads/logs/sms_log.txt</code></li>
                            <li><strong>Push</strong> → <code>uploads/logs/push_log.txt</code></li>
                        </ul>
                        <p style="margin: .5rem 0 0;">Each log entry includes the timestamp, recipient, subject/message, and
                            content. Toggle the channels above to control which notifications are logged.</p>
                    </div>
                </fieldset>

                <button type="submit" name="save_settings" class="btn btn-primary">Save Settings</button>
            </form>
        </div>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>