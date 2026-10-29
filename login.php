<?php
/**
 * Orshe Primary School Examination Results Management System
 * Administrator Login Portal (Single Administrator Only)
 */

$isPublic = true;
require_once __DIR__ . '/config.php';

// If already logged in, redirect straight to dashboard
if (isAdminLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$usernameVal = '';

// Check if database is initialized
$pdo = getDBConnection();
$adminCount = 0;
try {
    $adminCount = (int)$pdo->query("SELECT COUNT(*) FROM admins")->fetchColumn();
} catch (Exception $e) {
    header('Location: install.php');
    exit;
}

if ($adminCount === 0) {
    header('Location: install.php');
    exit;
}

// Handle Login Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF verification
    $token = $_POST['csrf_token'] ?? '';
    if (!verifyCSRFToken($token)) {
        $error = 'Security session expired. Please refresh and try again.';
    } else {
        $usernameVal = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        // Simple brute-force prevention
        $attempts = $_SESSION['login_attempts'] ?? 0;
        $lastAttempt = $_SESSION['last_attempt_time'] ?? 0;

        if ($attempts >= 5 && (time() - $lastAttempt) < 60) {
            $waitSeconds = 60 - (time() - $lastAttempt);
            $error = "Too many failed attempts. Please wait {$waitSeconds} seconds before trying again.";
        } elseif (empty($usernameVal) || empty($password)) {
            $error = 'Please enter both username and password.';
        } else {
            $stmt = $pdo->prepare("SELECT id, username, password_hash, full_name, email FROM admins WHERE username = ? LIMIT 1");
            $stmt->execute([$usernameVal]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($password, $admin['password_hash'])) {
                // Success - Reset attempts
                $_SESSION['login_attempts'] = 0;
                session_regenerate_id(true);

                // Populate secure session
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_id'] = (int)$admin['id'];
                $_SESSION['admin_user'] = $admin['username'];
                $_SESSION['admin_name'] = $admin['full_name'];
                $_SESSION['admin_email'] = $admin['email'];

                // Update last login
                $updateStmt = $pdo->prepare("UPDATE admins SET last_login = NOW() WHERE id = ?");
                $updateStmt->execute([$admin['id']]);

                setFlash('success', 'Welcome back, ' . htmlspecialchars($admin['full_name']) . '!');
                header('Location: dashboard.php');
                exit;
            } else {
                $_SESSION['login_attempts'] = $attempts + 1;
                $_SESSION['last_attempt_time'] = time();
                $error = 'Invalid administrator credentials. Access is restricted.';
            }
        }
    }
}

$pageTitle = 'Administrator Login';
$schoolName = getSetting('school_name', 'ORSHE PRIMARY SCHOOL');
$schoolTagline = getSetting('school_tagline', 'Excellence in Education, Character and Discipline');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <title>Administrator Login &mdash; <?= e($schoolName) ?></title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">
    <style>
        body {
            background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.25rem;
        }
        .login-card {
            background: #ffffff;
            border-radius: var(--radius-lg);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.2), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 440px;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        .login-header {
            background: #f8fafc;
            border-bottom: 1px solid var(--border-color);
            padding: 2rem 1.5rem 1.5rem;
            text-align: center;
        }
        .login-body {
            padding: 2rem 1.75rem;
        }
        .single-admin-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            background: #eff6ff;
            color: #1e40af;
            font-size: 0.75rem;
            font-weight: 700;
            padding: 0.3rem 0.75rem;
            border-radius: 9999px;
            border: 1px solid #bfdbfe;
            margin-top: 0.5rem;
        }
        .input-group {
            position: relative;
        }
        .password-toggle-btn {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #64748b;
            cursor: pointer;
            padding: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
    </style>
</head>
<body>

<div class="login-card">
    <div class="login-header">
        <!-- School Crest SVG -->
        <svg class="school-logo-large" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg" style="width: 58px; height: 58px; margin-bottom: 0.75rem;">
            <circle cx="32" cy="32" r="30" fill="#1E3A8A" stroke="#D97706" stroke-width="2.5"/>
            <path d="M16 46C16 46 22 42 32 42C42 42 48 46 48 46V22C48 22 42 18 32 18C22 18 16 22 16 22V46Z" fill="#FFFFFF"/>
            <path d="M32 18V42" stroke="#1E3A8A" stroke-width="2.5"/>
            <path d="M22 26H28M22 31H28M22 36H28M36 26H42M36 31H42M36 36H42" stroke="#CBD5E1" stroke-width="1.8" stroke-linecap="round"/>
            <path d="M32 10L35 15L41 16L37 20L38 26L32 23L26 26L27 20L23 16L29 15L32 10Z" fill="#F59E0B"/>
        </svg>

        <h1 style="font-size: 1.35rem; color: #1e3a8a; margin: 0; font-weight: 800; letter-spacing: -0.01em;">
            <?= e($schoolName) ?>
        </h1>
        <p style="font-size: 0.8rem; color: #64748b; margin: 0.25rem 0 0.5rem;">
            <?= e($schoolTagline) ?>
        </p>

        <div class="single-admin-pill">
            <svg width="12" height="12" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 1.944A11.954 11.954 0 012.166 5C2.056 5.649 2 6.319 2 7c0 5.225 3.34 9.67 8 11.317C14.66 16.67 18 12.225 18 7c0-.682-.057-1.35-.166-2.001A11.954 11.954 0 0110 1.944zM11 14a1 1 0 11-2 0 1 1 0 012 0zm0-7a1 1 0 10-2 0v3a1 1 0 002 0V7z" clip-rule="evenodd"/>
            </svg>
            Sole Administrator Portal
        </div>
    </div>

    <div class="login-body">
        <?php if (!empty($error)): ?>
            <div class="alert alert-error" style="margin-bottom: 1.25rem;">
                <svg width="18" height="18" fill="currentColor" viewBox="0 0 20 20" style="flex-shrink:0;">
                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                </svg>
                <span><?= e($error) ?></span>
            </div>
        <?php endif; ?>

        <?php if ($flashMsg = getFlash('error')): ?>
            <div class="alert alert-error">
                <span><?= e($flashMsg) ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php" autocomplete="on">
            <?= csrfField() ?>

            <div class="form-group">
                <label for="username" class="form-label">Administrator Username</label>
                <input type="text" id="username" name="username" class="form-control" 
                       value="<?= e($usernameVal) ?>" required autofocus autocomplete="username"
                       placeholder="Enter administrator username">
            </div>

            <div class="form-group">
                <label for="password" class="form-label">Password</label>
                <div class="input-group">
                    <input type="password" id="password" name="password" class="form-control" 
                           required autocomplete="current-password" placeholder="Enter secure password"
                           style="padding-right: 44px;">
                    <button type="button" class="password-toggle-btn" data-target="password" aria-label="Toggle password visibility">
                        <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                        </svg>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-block btn-lg" style="margin-top: 1.5rem;">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/>
                </svg>
                Sign In to Admin Portal
            </button>
        </form>

        <div style="margin-top: 1.5rem; text-align: center; border-top: 1px solid #f1f5f9; padding-top: 1.25rem;">
            <p style="font-size: 0.775rem; color: #64748b; margin: 0;">
                Restricted to school administrator only.<br>
                Unauthorized access is strictly monitored.
            </p>
        </div>
    </div>
</div>

<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . '/assets/js/app.js') ?>"></script>
</body>
</html>
