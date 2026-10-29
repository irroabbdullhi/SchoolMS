<?php
/**
 * Automated System Verification Test Suite
 * Tests authentication, calculations, data integrity, and API endpoints
 */

require_once __DIR__ . '/config.php';
$pdo = getDBConnection();

echo "=================================================\n";
echo "ORSHE PRIMARY SCHOOL RESULTS SYSTEM TEST SUITE\n";
echo "=================================================\n";

$passes = 0;
$fails = 0;

function runTest(string $desc, callable $test) {
    global $passes, $fails;
    try {
        $result = $test();
        if ($result === true) {
            echo "[PASS] " . $desc . "\n";
            $passes++;
        } else {
            echo "[FAIL] " . $desc . " - Assertion failed\n";
            $fails++;
        }
    } catch (Throwable $e) {
        echo "[FAIL] " . $desc . " - Exception: " . $e->getMessage() . "\n";
        $fails++;
    }
}

// Test 1: Single Admin Account Exists
runTest("Single administrator account exists", function() use ($pdo) {
    $count = (int)$pdo->query("SELECT COUNT(*) FROM admins")->fetchColumn();
    return $count === 1;
});

// Test 2: Admin Password Verification
runTest("Admin credentials verify against bcrypt hash", function() use ($pdo) {
    $stmt = $pdo->query("SELECT * FROM admins WHERE username = 'admin'");
    $admin = $stmt->fetch();
    return $admin && password_verify('Admin@Orshe2026!', $admin['password_hash']);
});

// Test 3: No Teacher Accounts Exist
runTest("Teacher accounts and tables are strictly absent (Single Admin)", function() use ($pdo) {
    $tables = $pdo->query("SHOW TABLES LIKE 'teacher%'")->fetchAll();
    return count($tables) === 0;
});

// Test 4: Classes Configuration
runTest("Grade classes are seeded and active", function() use ($pdo) {
    $classes = $pdo->query("SELECT COUNT(*) FROM classes")->fetchColumn();
    return (int)$classes >= 8;
});

// Test 5: Curriculum Subjects
runTest("Standard curriculum subjects exist with correct max marks", function() use ($pdo) {
    $subjects = $pdo->query("SELECT COUNT(*) FROM subjects WHERE max_marks = 100.00")->fetchColumn();
    return (int)$subjects >= 7;
});

// Test 6: Examination Engine & Rankings Calculation
runTest("Calculation engine computes rankings without error", function() {
    require_once __DIR__ . '/calculate_results.php';
    $res = recalculateClassRankings(1, 8);
    return $res['status'] === 'success' && $res['count'] === 10;
});

// Test 7: Verify Rankings Order & Consistency
runTest("Student rankings strictly follow total score descending", function() use ($pdo) {
    $rows = $pdo->query("SELECT rank_position, total_marks, average_percentage FROM exam_results WHERE exam_id = 1 AND class_id = 8 ORDER BY rank_position ASC")->fetchAll();
    if (count($rows) < 10) return false;

    for ($i = 1; $i < count($rows); $i++) {
        if ($rows[$i]['total_marks'] > $rows[$i - 1]['total_marks']) {
            return false;
        }
    }
    return true;
});

// Test 8: Verify Grade Details calculation
runTest("calculateGradeDetails helper produces accurate grades", function() {
    $a = calculateGradeDetails(92.5);
    $b = calculateGradeDetails(72.0);
    $c = calculateGradeDetails(55.0);
    $d = calculateGradeDetails(45.0);
    $e = calculateGradeDetails(32.0);

    return ($a['grade'] === 'A' && $b['grade'] === 'B' && $c['grade'] === 'C' && $d['grade'] === 'D' && $e['grade'] === 'E');
});

// Test 10: View Rendering Verification
runTest("All administrative pages render cleanly without warnings", function() {
    $_SESSION['admin_logged_in'] = true;
    $_SESSION['admin_id'] = 1;
    $_SESSION['admin_user'] = 'admin';
    $_SESSION['admin_name'] = 'Chief Administrator';
    $_SESSION['admin_email'] = 'admin@orsheprimary.edu.so';

    $pages = ['dashboard.php', 'students.php', 'classes.php', 'subjects.php', 'examinations.php', 'marks_entry.php', 'result_sheet.php', 'profile.php', 'settings.php'];

    foreach ($pages as $page) {
        ob_start();
        include __DIR__ . '/' . $page;
        $html = ob_get_clean();
        if (strlen($html) < 200 || strpos($html, 'Fatal error') !== false || strpos($html, 'Parse error') !== false) {
            return false;
        }
    }
    return true;
});

echo "=================================================\n";
echo "SUMMARY: {$passes} Passed, {$fails} Failed.\n";
echo "=================================================\n";

exit($fails === 0 ? 0 : 1);
