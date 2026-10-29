<?php
/**
 * Orshe Primary School Examination Results Management System
 * Administrator Profile & Security Settings
 */

require_once __DIR__ . '/config.php';
requireAdminAuth();

$pdo = getDBConnection();
$pageTitle = 'Administrator Security & Profile';
$adminId = (int)$_SESSION['admin_id'];

// Fetch current admin info
$stmt = $pdo->prepare("SELECT id, username, full_name, email, phone, last_login, created_at FROM admins WHERE id = ?");
$stmt->execute([$adminId]);
$admin = $stmt->fetch();

if (!$admin) {
    header('Location: logout.php');
    exit;
}

$profileError = '';
$passwordError = '';

// Handle Profile Information Update
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['update_profile'])) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlash('error', 'Security token expired. Please try again.');
        header('Location: profile.php');
        exit;
    }

    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $username = trim($_POST['username'] ?? '');

    if (empty($fullName) || empty($email) || empty($username)) {
        $profileError = 'Full name, email, and username cannot be empty.';
    } else {
        // Check duplicate username if changed
        if ($username !== $admin['username']) {
            $chk = $pdo->prepare("SELECT COUNT(*) FROM admins WHERE username = ? AND id != ?");
            $chk->execute([$username, $adminId]);
            if ($chk->fetchColumn() > 0) {
                $profileError = "Username '{$username}' is already in use.";
            }
        }

        if (empty($profileError)) {
            $uStmt = $pdo->prepare("UPDATE admins SET full_name = ?, email = ?, phone = ?, username = ? WHERE id = ?");
            $uStmt->execute([$fullName, $email, $phone, $username, $adminId]);

            // Update session values
            $_SESSION['admin_user'] = $username;
            $_SESSION['admin_name'] = $fullName;
            $_SESSION['admin_email'] = $email;

            setFlash('success', 'Profile information updated successfully.');
            header('Location: profile.php');
            exit;
        }
    }
}

// Handle Password Change
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['change_password'])) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlash('error', 'Security token expired. Please try again.');
        header('Location: profile.php');
        exit;
    }

    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // Verify current password against database
    $pwStmt = $pdo->prepare("SELECT password_hash FROM admins WHERE id = ?");
    $pwStmt->execute([$adminId]);
    $currentHash = $pwStmt->fetchColumn();

    if (!password_verify($currentPassword, $currentHash)) {
        $passwordError = 'Current password verification failed. Please try again.';
    } elseif (strlen($newPassword) < 8) {
        $passwordError = 'New password must be at least 8 characters long.';
    } elseif ($newPassword !== $confirmPassword) {
        $passwordError = 'New password and confirmation do not match.';
    } else {
        // Hash and update
        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $upPw = $pdo->prepare("UPDATE admins SET password_hash = ? WHERE id = ?");
        $upPw->execute([$newHash, $adminId]);

        setFlash('success', 'Administrator password updated successfully. Your new credentials are active.');
        header('Location: profile.php');
        exit;
    }
}

include __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">
            <svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
            </svg>
            Administrator Security & Profile
        </h1>
        <div class="page-subtitle">Manage single-admin authentication credentials and contact details</div>
    </div>
</div>

<!-- Single Admin Notice Alert -->
<div class="alert alert-info">
    <svg width="20" height="20" fill="currentColor" viewBox="0 0 20 20" style="flex-shrink: 0;"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/></svg>
    <div>
        <strong>Sole Administrator Mode Enforced:</strong><br>
        Only this administrator account possesses authorization to manage marks, calculate rankings, and publish examinations. Teacher dashboards and teacher registrations are strictly disabled.
    </div>
</div>

<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 1.5rem;">

    <!-- Left: Profile Particulars -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">
                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                </svg>
                Administrator Details
            </h2>
        </div>
        <form method="POST" action="profile.php">
            <?= csrfField() ?>
            <input type="hidden" name="update_profile" value="1">
            <div class="card-body">
                <?php if (!empty($profileError)): ?>
                    <div class="alert alert-error"><?= e($profileError) ?></div>
                <?php endif; ?>

                <div class="form-group">
                    <label class="form-label" for="username">Login Username *</label>
                    <input type="text" id="username" name="username" class="form-control" 
                           value="<?= e($admin['username']) ?>" required>
                    <div class="form-help">Unique identifier used for logging into the portal.</div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="full_name">Administrator Full Name *</label>
                    <input type="text" id="full_name" name="full_name" class="form-control" 
                           value="<?= e($admin['full_name']) ?>" required>
                </div>

                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label" for="email">Official Email *</label>
                        <input type="email" id="email" name="email" class="form-control" 
                               value="<?= e($admin['email']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="phone">Contact Phone</label>
                        <input type="text" id="phone" name="phone" class="form-control" 
                               value="<?= e($admin['phone'] ?? '') ?>">
                    </div>
                </div>

                <div style="font-size: 0.8rem; color: #64748b; margin-top: 0.5rem;">
                    Last Login Timestamp: <strong><?= $admin['last_login'] ? date('d M Y, h:i A', strtotime($admin['last_login'])) : 'Initial session' ?></strong>
                </div>
            </div>
            <div class="card-footer">
                <button type="submit" class="btn btn-primary">Save Profile Details</button>
            </div>
        </form>
    </div>

    <!-- Right: Change Password -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">
                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                </svg>
                Change Secure Password
            </h2>
        </div>
        <form method="POST" action="profile.php">
            <?= csrfField() ?>
            <input type="hidden" name="change_password" value="1">
            <div class="card-body">
                <?php if (!empty($passwordError)): ?>
                    <div class="alert alert-error"><?= e($passwordError) ?></div>
                <?php endif; ?>

                <div class="form-group">
                    <label class="form-label" for="current_password">Current Password *</label>
                    <div class="input-group" style="position: relative;">
                        <input type="password" id="current_password" name="current_password" class="form-control" 
                               required placeholder="Enter current password" style="padding-right: 44px;">
                        <button type="button" class="password-toggle-btn" data-target="current_password" aria-label="Toggle password visibility">
                            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        </button>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="new_password">New Password *</label>
                    <div class="input-group" style="position: relative;">
                        <input type="password" id="new_password" name="new_password" class="form-control" 
                               required minlength="8" placeholder="Minimum 8 characters" style="padding-right: 44px;">
                        <button type="button" class="password-toggle-btn" data-target="new_password" aria-label="Toggle password visibility">
                            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        </button>
                    </div>
                    <div class="form-help">Must be at least 8 characters. Passwords are securely hashed with bcrypt.</div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="confirm_password">Confirm New Password *</label>
                    <div class="input-group" style="position: relative;">
                        <input type="password" id="confirm_password" name="confirm_password" class="form-control" 
                               required minlength="8" placeholder="Re-type new password" style="padding-right: 44px;">
                        <button type="button" class="password-toggle-btn" data-target="confirm_password" aria-label="Toggle password visibility">
                            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        </button>
                    </div>
                </div>
            </div>
            <div class="card-footer">
                <button type="submit" class="btn btn-warning">Update Password</button>
            </div>
        </form>
    </div>

</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
