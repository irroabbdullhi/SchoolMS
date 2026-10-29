<?php
/**
 * Orshe Primary School Examination Results Management System
 * Global Responsive Header & Navigation
 */

require_once __DIR__ . '/../config.php';

// Unless explicitly marked as public, protect all pages
if (!isset($isPublic) || $isPublic !== true) {
    requireAdminAuth();
}

$currentPage = basename($_SERVER['PHP_SELF'] ?? '');
$adminName = $_SESSION['admin_name'] ?? 'Administrator';
$adminUser = $_SESSION['admin_user'] ?? 'admin';
$schoolName = getSetting('school_name', 'ORSHE PRIMARY SCHOOL');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title><?= isset($pageTitle) ? e($pageTitle) . ' - ' : '' ?><?= e($schoolName) ?></title>
    
    <!-- Core Responsive CSS -->
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%231e3a8a'><path d='M12 3L1 9l4 2.18v6L12 21l7-3.82v-6l2-1.09V17h2V9L12 3zm6.82 6L12 12.72 5.18 9 12 5.28 18.82 9zM17 15.99l-5 2.73-5-2.73v-3.72L12 15l5-2.73v3.72z'/></svg>">
</head>
<body>

<?php if (isAdminLoggedIn()): ?>
<div class="app-container">
    <!-- Mobile Sidebar Backdrop -->
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

    <!-- Navigation Drawer / Sidebar -->
    <aside class="app-sidebar" id="appSidebar">
        <div class="sidebar-header">
            <div style="display: flex; align-items: center; gap: 0.6rem;">
                <!-- Official Crest SVG -->
                <svg class="brand-logo-svg" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <circle cx="32" cy="32" r="30" fill="#1E3A8A" stroke="#D97706" stroke-width="2"/>
                    <path d="M16 46C16 46 22 42 32 42C42 42 48 46 48 46V22C48 22 42 18 32 18C22 18 16 22 16 22V46Z" fill="#FFFFFF"/>
                    <path d="M32 18V42" stroke="#1E3A8A" stroke-width="2"/>
                    <path d="M22 26H28M22 31H28M22 36H28M36 26H42M36 31H42M36 36H42" stroke="#CBD5E1" stroke-width="1.5" stroke-linecap="round"/>
                    <path d="M32 10L35 15L41 16L37 20L38 26L32 23L26 26L27 20L23 16L29 15L32 10Z" fill="#F59E0B"/>
                </svg>
                <div>
                    <strong style="color: #1e3a8a; font-size: 0.95rem; display: block; line-height: 1.2;">ORSHE PRIMARY</strong>
                    <span style="font-size: 0.7rem; color: #64748b; font-weight: 600; text-transform: uppercase;">Examination Portal</span>
                </div>
            </div>
            <button class="sidebar-close-btn" id="sidebarCloseBtn" style="background:none; border:none; color:#64748b; font-size:1.5rem; cursor:pointer; line-height:1;" aria-label="Close menu">&times;</button>
        </div>

        <nav class="sidebar-nav">
            <span class="nav-section-title">Overview</span>
            <a href="dashboard.php" class="nav-item <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                </svg>
                <span>Dashboard</span>
            </a>

            <span class="nav-section-title">Examination & Marks</span>
            <a href="marks_entry.php" class="nav-item <?= $currentPage === 'marks_entry.php' ? 'active' : '' ?>">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                </svg>
                <span>Enter Marks</span>
            </a>
            <a href="result_sheet.php" class="nav-item <?= $currentPage === 'result_sheet.php' ? 'active' : '' ?>">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>Result Sheets (Master)</span>
            </a>
            <a href="examinations.php" class="nav-item <?= $currentPage === 'examinations.php' ? 'active' : '' ?>">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
                <span>Examinations</span>
            </a>

            <span class="nav-section-title">School Registry</span>
            <a href="students.php" class="nav-item <?= $currentPage === 'students.php' ? 'active' : '' ?>">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                </svg>
                <span>Students</span>
            </a>
            <a href="classes.php" class="nav-item <?= $currentPage === 'classes.php' ? 'active' : '' ?>">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                </svg>
                <span>Classes</span>
            </a>
            <a href="subjects.php" class="nav-item <?= $currentPage === 'subjects.php' ? 'active' : '' ?>">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                </svg>
                <span>Subjects</span>
            </a>

            <span class="nav-section-title">Administration</span>
            <a href="profile.php" class="nav-item <?= $currentPage === 'profile.php' ? 'active' : '' ?>">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                </svg>
                <span>Admin Profile & Security</span>
            </a>
            <a href="settings.php" class="nav-item <?= $currentPage === 'settings.php' ? 'active' : '' ?>">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
                <span>School Settings</span>
            </a>
            <a href="logout.php" class="nav-item" style="color: #dc2626;">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                </svg>
                <span>Log Out</span>
            </a>
        </nav>

        <div class="sidebar-footer">
            <div style="font-size: 0.75rem; color: #64748b; line-height: 1.4;">
                <div style="font-weight: 700; color: #1e3a8a;">Orshe Primary School</div>
                <div>Single Administrator System</div>
                <div style="margin-top: 0.25rem; font-size: 0.7rem; color: #059669;">&#9679; Strictly Protected Mode</div>
            </div>
        </div>
    </aside>

    <!-- Main Container -->
    <div class="app-main">
        <!-- Top Sticky Header -->
        <header class="app-header">
            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <button class="menu-toggle" id="menuToggleBtn" aria-label="Open Navigation Menu">
                    <svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
                <a href="dashboard.php" class="brand-link">
                    <div class="brand-text">
                        <h1><?= e($schoolName) ?></h1>
                        <p>Examination Results Management Portal</p>
                    </div>
                </a>
            </div>

            <div class="header-actions">
                <div class="admin-badge">
                    <svg width="14" height="14" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd"/>
                    </svg>
                    <span>Admin</span>
                </div>
                <a href="profile.php" class="btn btn-secondary btn-sm" title="My Profile & Security">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                    <span style="display: none; @media(min-width: 640px){display:inline;}"><?= e($adminUser) ?></span>
                </a>
                <a href="logout.php" class="btn btn-danger btn-sm" title="Log out">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                    </svg>
                </a>
            </div>
        </header>

        <div class="content-wrapper">
            <!-- Flash Notifications -->
            <?php if ($flashSuccess = getFlash('success')): ?>
                <div class="alert alert-success">
                    <svg width="20" height="20" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                    <span><?= e($flashSuccess) ?></span>
                </div>
            <?php endif; ?>

            <?php if ($flashError = getFlash('error')): ?>
                <div class="alert alert-error">
                    <svg width="20" height="20" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                    <span><?= e($flashError) ?></span>
                </div>
            <?php endif; ?>

            <?php if ($flashWarning = getFlash('warning')): ?>
                <div class="alert alert-warning">
                    <svg width="20" height="20" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                    <span><?= e($flashWarning) ?></span>
                </div>
            <?php endif; ?>

<?php else: ?>
<!-- Unauthenticated Container for Public/Login Views -->
<div class="content-wrapper" style="max-width: 500px; padding-top: 2.5rem;">
<?php endif; ?>
