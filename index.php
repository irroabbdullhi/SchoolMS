<?php
/**
 * Orshe Primary School Examination Results Management System
 * System Entrypoint Router
 */

require_once __DIR__ . '/config.php';

if (isAdminLoggedIn()) {
    header('Location: dashboard.php');
} else {
    header('Location: login.php');
}
exit;
