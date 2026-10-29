<?php
/**
 * Orshe Primary School Examination Results Management System
 * AJAX Endpoint - Save Single Mark
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../config.php';

// Verify Administrator Authentication
if (!isAdminLoggedIn()) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access. Please log in as administrator.']);
    exit;
}

// Verify CSRF Token
$token = $_POST['csrf_token'] ?? '';
if (!verifyCSRFToken($token)) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Security token expired. Please refresh the page.']);
    exit;
}

$examId = isset($_POST['exam_id']) ? (int)$_POST['exam_id'] : 0;
$classId = isset($_POST['class_id']) ? (int)$_POST['class_id'] : 0;
$studentId = isset($_POST['student_id']) ? (int)$_POST['student_id'] : 0;
$subjectId = isset($_POST['subject_id']) ? (int)$_POST['subject_id'] : 0;
$scoreRaw = isset($_POST['marks_obtained']) ? trim($_POST['marks_obtained']) : '';
$isAbsent = isset($_POST['is_absent']) && ($_POST['is_absent'] === '1' || $_POST['is_absent'] === 'true') ? 1 : 0;

if ($examId <= 0 || $classId <= 0 || $studentId <= 0 || $subjectId <= 0) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Missing required examination or student parameters.']);
    exit;
}

$pdo = getDBConnection();

// Fetch subject max marks for validation
$subStmt = $pdo->prepare("SELECT max_marks, pass_marks FROM subjects WHERE id = ?");
$subStmt->execute([$subjectId]);
$subject = $subStmt->fetch();

if (!$subject) {
    http_response_code(404);
    echo json_encode(['status' => 'error', 'message' => 'Subject not found.']);
    exit;
}

$maxMarks = (float)$subject['max_marks'];
$score = null;

if ($isAbsent) {
    $score = 0.0;
} else if ($scoreRaw !== '') {
    if (!is_numeric($scoreRaw)) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Marks must be a valid number.']);
        exit;
    }
    $score = (float)$scoreRaw;
    if ($score < 0 || $score > $maxMarks) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => "Marks must be between 0 and {$maxMarks}."]);
        exit;
    }
}

try {
    if ($score === null && !$isAbsent) {
        // If field was cleared and not absent, delete or set to null
        $stmt = $pdo->prepare("DELETE FROM marks WHERE exam_id = ? AND student_id = ? AND subject_id = ?");
        $stmt->execute([$examId, $studentId, $subjectId]);
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO marks (`exam_id`, `class_id`, `student_id`, `subject_id`, `marks_obtained`, `is_absent`)
            VALUES (?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                `marks_obtained` = VALUES(`marks_obtained`),
                `is_absent` = VALUES(`is_absent`),
                `updated_at` = CURRENT_TIMESTAMP
        ");
        $stmt->execute([$examId, $classId, $studentId, $subjectId, $score, $isAbsent]);
    }

    // Auto-update class rankings cache in background
    require_once __DIR__ . '/../calculate_results.php';
    if (function_exists('recalculateClassRankings')) {
        recalculateClassRankings($examId, $classId);
    }

    echo json_encode([
        'status' => 'success',
        'message' => 'Mark recorded successfully.',
        'student_id' => $studentId,
        'marks_obtained' => $score,
        'is_absent' => (bool)$isAbsent
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
}
