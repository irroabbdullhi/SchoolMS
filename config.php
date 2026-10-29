<?php
/**
 * Orshe Primary School Examination Results Management System
 * System Configuration & Database Connection
 */

// Prevent multiple inclusions
if (defined('ORSHE_SYSTEM_INIT')) {
    return;
}
define('ORSHE_SYSTEM_INIT', true);

// Set strict error reporting for development, log for production
error_reporting(E_ALL);
ini_set('display_errors', '1');

// Set default timezone
date_default_timezone_set('Africa/Mogadishu'); // EAT UTC+3

// Secure Session Configuration
if (session_status() === PHP_SESSION_NONE) {
    // Cookie security parameters
    $cookieParams = [
        'lifetime' => 0, // Until browser closes
        'path'     => '/',
        'domain'   => '',
        'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
        'httponly' => true,
        'samesite' => 'Lax'
    ];
    session_set_cookie_params($cookieParams);
    session_start();
}

// Database Credentials
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'orshe_school_db');
define('DB_CHARSET', 'utf8mb4');

// System Information
define('SYSTEM_NAME', 'Orshe Primary School');
define('SYSTEM_TAGLINE', 'Examination Results Management System');
define('SYSTEM_VERSION', '2.0.0');

// Base URL detection
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)) ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$baseUrl = rtrim($protocol . $host . $scriptDir, '/');
// If scriptDir is inside /api, /includes, etc., normalize to root
$baseUrl = preg_replace('#/(api|includes|assets.*)$#', '', $baseUrl);
define('BASE_URL', $baseUrl);

/**
 * Get PDO Database Connection
 * @return PDO
 */
function getDBConnection(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Attempt to auto-create database if not exists
            if ($e->getCode() === 1049) {
                try {
                    $rootPdo = new PDO("mysql:host=" . DB_HOST . ";charset=" . DB_CHARSET, DB_USER, DB_PASS);
                    $rootPdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
                } catch (PDOException $ex) {
                    die("Database Connection Error: " . htmlspecialchars($ex->getMessage()));
                }
            } else {
                die("Database Connection Error: " . htmlspecialchars($e->getMessage()));
            }
        }
    }
    return $pdo;
}

/**
 * Authentication Helper - Check if Administrator is Logged In
 * @return bool
 */
function isAdminLoggedIn(): bool {
    return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true && !empty($_SESSION['admin_id']);
}

/**
 * Require Administrator Login (Protects Admin Pages)
 */
function requireAdminAuth(): void {
    if (!isAdminLoggedIn()) {
        $_SESSION['flash_error'] = 'Please log in to access the examination system.';
        header('Location: login.php');
        exit;
    }
}

/**
 * CSRF Protection Helpers
 */
function generateCSRFToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCSRFToken(?string $token): bool {
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function csrfField(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(generateCSRFToken(), ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Sanitize Output
 */
function e(?string $string): string {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Format Grade & Remarks based on percentage
 * @param float $percentage
 * @return array{grade: string, remark: string, points: float, pass: bool}
 */
function calculateGradeDetails(float $percentage): array {
    if ($percentage >= 80.0) {
        return ['grade' => 'A', 'remark' => 'Distinction', 'points' => 4.0, 'pass' => true];
    } elseif ($percentage >= 65.0) {
        return ['grade' => 'B', 'remark' => 'Credit', 'points' => 3.0, 'pass' => true];
    } elseif ($percentage >= 50.0) {
        return ['grade' => 'C', 'remark' => 'Pass', 'points' => 2.0, 'pass' => true];
    } elseif ($percentage >= 40.0) {
        return ['grade' => 'D', 'remark' => 'Weak Pass', 'points' => 1.0, 'pass' => true];
    } else {
        return ['grade' => 'E', 'remark' => 'Fail', 'points' => 0.0, 'pass' => false];
    }
}

/**
 * Format Ordinal Numbers (1st, 2nd, 3rd, etc.)
 */
function formatOrdinal(int $number): string {
    if ($number <= 0) return '-';
    $ends = ['th','st','nd','rd','th','th','th','th','th','th'];
    if ((($number % 100) >= 11) && (($number % 100) <= 13)) {
        return $number . 'th';
    }
    return $number . $ends[$number % 10];
}

/**
 * Flash Notification Helpers
 */
function setFlash(string $type, string $message): void {
    $_SESSION['flash_' . $type] = $message;
}

function getFlash(string $type): ?string {
    $key = 'flash_' . $type;
    if (isset($_SESSION[$key])) {
        $msg = $_SESSION[$key];
        unset($_SESSION[$key]);
        return $msg;
    }
    return null;
}

/**
 * Get System Setting with fallback
 */
function getSetting(string $key, string $default = ''): string {
    static $cache = null;
    $db = getDBConnection();
    if ($cache === null) {
        try {
            $stmt = $db->query("SELECT setting_key, setting_value FROM settings");
            $cache = [];
            while ($row = $stmt->fetch()) {
                $cache[$row['setting_key']] = $row['setting_value'];
            }
        } catch (Exception $e) {
            $cache = [];
        }
    }
    return $cache[$key] ?? $default;
}
