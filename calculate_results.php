<?php
/**
 * Orshe Primary School Examination Results Management System
 * Results Calculation Engine & Ranking Processor
 */

require_once __DIR__ . '/config.php';

/**
 * Recalculate rankings, totals, percentages, and grades for a specific class in an exam.
 * 
 * @param int $examId
 * @param int $classId
 * @return array
 */
function recalculateClassRankings(int $examId, int $classId): array {
    $pdo = getDBConnection();

    // 1. Fetch all subjects assigned to this class
    $subStmt = $pdo->prepare("
        SELECT s.id, s.subject_name, s.max_marks, s.pass_marks 
        FROM subjects s
        INNER JOIN class_subjects cs ON s.id = cs.subject_id
        WHERE cs.class_id = ?
        ORDER BY s.order_num ASC
    ");
    $subStmt->execute([$classId]);
    $subjects = $subStmt->fetchAll();

    if (empty($subjects)) {
        // Fallback: If not explicitly mapped in class_subjects, fetch all subjects
        $subjects = $pdo->query("SELECT id, subject_name, max_marks, pass_marks FROM subjects ORDER BY order_num ASC")->fetchAll();
    }

    $totalPossibleMarks = 0;
    foreach ($subjects as $s) {
        $totalPossibleMarks += (float)$s['max_marks'];
    }
    if ($totalPossibleMarks <= 0) {
        $totalPossibleMarks = 100.0;
    }

    // 2. Fetch all active students in this class
    $stuStmt = $pdo->prepare("
        SELECT id, admission_number, full_name 
        FROM students 
        WHERE class_id = ? AND status = 'Active'
        ORDER BY admission_number ASC
    ");
    $stuStmt->execute([$classId]);
    $students = $stuStmt->fetchAll();

    if (empty($students)) {
        return ['status' => 'empty', 'message' => 'No active students found in this class.'];
    }

    // 3. For each student, compute total marks, percentage, grade, pass/fail
    $studentSummaries = [];

    $markQuery = $pdo->prepare("
        SELECT subject_id, marks_obtained, is_absent 
        FROM marks 
        WHERE exam_id = ? AND class_id = ? AND student_id = ?
    ");

    $passCutoff = (float)getSetting('pass_percentage', '50.0');

    foreach ($students as $stu) {
        $markQuery->execute([$examId, $classId, $stu['id']]);
        $rows = $markQuery->fetchAll(PDO::FETCH_ASSOC);
        $enteredMarks = [];
        foreach ($rows as $r) {
            $enteredMarks[$r['subject_id']] = [
                'score' => $r['marks_obtained'] !== null ? (float)$r['marks_obtained'] : null,
                'absent' => (bool)$r['is_absent']
            ];
        }

        $totalScore = 0.0;
        $subjectsAppeared = 0;
        $failedSubjectCount = 0;

        foreach ($subjects as $sub) {
            $subId = $sub['id'];
            if (isset($enteredMarks[$subId]) && $enteredMarks[$subId]['score'] !== null) {
                $score = $enteredMarks[$subId]['score'];
                $totalScore += $score;
                $subjectsAppeared++;
                if ($score < (float)$sub['pass_marks']) {
                    $failedSubjectCount++;
                }
            }
        }

        $percentage = ($totalPossibleMarks > 0) ? ($totalScore / $totalPossibleMarks) * 100 : 0.0;
        $gradeInfo = calculateGradeDetails($percentage);

        // Overall pass status: Percentage >= passCutoff and at least 1 subject entered
        $isPassed = ($percentage >= $passCutoff && $subjectsAppeared > 0);
        $status = ($subjectsAppeared === 0) ? 'Incomplete' : ($isPassed ? 'Pass' : 'Fail');

        $studentSummaries[] = [
            'student_id'          => $stu['id'],
            'subjects_count'      => $subjectsAppeared,
            'total_marks'         => $totalScore,
            'max_possible_marks'  => $totalPossibleMarks,
            'average_percentage'  => round($percentage, 2),
            'grade'               => $gradeInfo['grade'],
            'grade_points'        => $gradeInfo['points'],
            'remarks'             => $gradeInfo['remark'],
            'status'              => $status,
            'rank_position'       => 0
        ];
    }

    // 4. Sort students descending by total_marks for ranking (Standard Competition 1224)
    usort($studentSummaries, function ($a, $b) {
        if ($b['total_marks'] == $a['total_marks']) {
            return ($b['average_percentage'] <=> $a['average_percentage']);
        }
        return ($b['total_marks'] <=> $a['total_marks']);
    });

    $rank = 1;
    $prevScore = null;
    $tieCount = 0;

    foreach ($studentSummaries as $index => &$summary) {
        if ($summary['subjects_count'] === 0 || $summary['total_marks'] <= 0) {
            $summary['rank_position'] = 0; // Unranked if no marks
            continue;
        }

        if ($prevScore !== null && abs($summary['total_marks'] - $prevScore) < 0.001) {
            // Same score as previous -> tie rank
            $summary['rank_position'] = $rank;
            $tieCount++;
        } else {
            // New score -> advance rank by 1 + previous ties
            $rank += $tieCount;
            $summary['rank_position'] = $rank;
            $prevScore = $summary['total_marks'];
            $tieCount = 1;
        }
    }
    unset($summary);

    // 5. Upsert into `exam_results` table
    $upsertStmt = $pdo->prepare("
        INSERT INTO `exam_results` 
        (`exam_id`, `class_id`, `student_id`, `subjects_count`, `total_marks`, `max_possible_marks`, `average_percentage`, `grade`, `grade_points`, `rank_position`, `status`, `remarks`)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            `subjects_count` = VALUES(`subjects_count`),
            `total_marks` = VALUES(`total_marks`),
            `max_possible_marks` = VALUES(`max_possible_marks`),
            `average_percentage` = VALUES(`average_percentage`),
            `grade` = VALUES(`grade`),
            `grade_points` = VALUES(`grade_points`),
            `rank_position` = VALUES(`rank_position`),
            `status` = VALUES(`status`),
            `remarks` = VALUES(`remarks`),
            `calculated_at` = CURRENT_TIMESTAMP
    ");

    $pdo->beginTransaction();
    try {
        foreach ($studentSummaries as $res) {
            $upsertStmt->execute([
                $examId,
                $classId,
                $res['student_id'],
                $res['subjects_count'],
                $res['total_marks'],
                $res['max_possible_marks'],
                $res['average_percentage'],
                $res['grade'],
                $res['grade_points'],
                $res['rank_position'],
                $res['status'],
                $res['remarks']
            ]);
        }
        $pdo->commit();
    } catch (Exception $e) {
        $pdo->rollBack();
        return ['status' => 'error', 'message' => $e->getMessage()];
    }

    return [
        'status' => 'success',
        'count' => count($studentSummaries),
        'message' => 'Rankings calculated successfully for ' . count($studentSummaries) . ' students.'
    ];
}

/**
 * Recalculate all classes in an examination
 */
function recalculateExamAll(int $examId): array {
    $pdo = getDBConnection();
    $classes = $pdo->query("SELECT id FROM classes ORDER BY order_num ASC")->fetchAll(PDO::FETCH_COLUMN);
    $totalProcessed = 0;
    foreach ($classes as $cId) {
        $res = recalculateClassRankings($examId, (int)$cId);
        if ($res['status'] === 'success') {
            $totalProcessed += $res['count'];
        }
    }
    return ['status' => 'success', 'processed' => $totalProcessed];
}

// If invoked directly from web request
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'calculate_results.php') {
    requireAdminAuth();

    $examId = isset($_REQUEST['exam_id']) ? (int)$_REQUEST['exam_id'] : 0;
    $classId = isset($_REQUEST['class_id']) ? (int)$_REQUEST['class_id'] : 0;

    $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || (isset($_REQUEST['format']) && $_REQUEST['format'] === 'json');

    if ($examId <= 0) {
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => 'Invalid Examination ID.']);
            exit;
        }
        setFlash('error', 'Please select an examination to calculate results.');
        header('Location: examinations.php');
        exit;
    }

    if ($classId > 0) {
        $result = recalculateClassRankings($examId, $classId);
    } else {
        $result = recalculateExamAll($examId);
    }

    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode($result);
        exit;
    }

    if ($result['status'] === 'success') {
        setFlash('success', 'Examination results and positions calculated successfully!');
    } else {
        setFlash('error', 'Error calculating results: ' . ($result['message'] ?? 'Unknown error'));
    }

    $redirectUrl = "result_sheet.php?exam_id=" . $examId . ($classId > 0 ? "&class_id=" . $classId : "");
    header("Location: " . $redirectUrl);
    exit;
}
