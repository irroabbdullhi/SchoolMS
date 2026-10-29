<?php
/**
 * Orshe Primary School Examination Results Management System
 * Responsive Marks Entry Portal (Mobile & Laptop Optimized)
 */

require_once __DIR__ . '/config.php';
requireAdminAuth();

$pdo = getDBConnection();
$pageTitle = 'Enter Examination Marks';

// 1. Fetch dropdown options
$exams = $pdo->query("SELECT id, exam_name, academic_year, term, status FROM examinations ORDER BY id DESC")->fetchAll();
$classes = $pdo->query("SELECT id, class_name, section FROM classes ORDER BY order_num ASC")->fetchAll();
$subjects = $pdo->query("SELECT id, subject_name, subject_code, max_marks, pass_marks FROM subjects ORDER BY order_num ASC")->fetchAll();

// 2. Resolve selected filters
$selectedExamId = isset($_REQUEST['exam_id']) ? (int)$_REQUEST['exam_id'] : (isset($exams[0]['id']) ? (int)$exams[0]['id'] : 0);
$selectedClassId = isset($_REQUEST['class_id']) ? (int)$_REQUEST['class_id'] : (isset($classes[0]['id']) ? (int)$classes[0]['id'] : 0);
$selectedSubjectId = isset($_REQUEST['subject_id']) ? (int)$_REQUEST['subject_id'] : (isset($subjects[0]['id']) ? (int)$subjects[0]['id'] : 0);

// Selected entities detail
$currentExam = null;
foreach ($exams as $e) {
    if ($e['id'] == $selectedExamId) { $currentExam = $e; break; }
}
$currentClass = null;
foreach ($classes as $c) {
    if ($c['id'] == $selectedClassId) { $currentClass = $c; break; }
}
$currentSubject = null;
foreach ($subjects as $s) {
    if ($s['id'] == $selectedSubjectId) { $currentSubject = $s; break; }
}

$maxMarks = $currentSubject ? (float)$currentSubject['max_marks'] : 100.0;
$passMarks = $currentSubject ? (float)$currentSubject['pass_marks'] : 50.0;

// 3. Handle Full Batch Form Submission (Traditional POST Fallback)
$formErrors = [];
$formSuccess = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['save_all_marks'])) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlash('error', 'Session expired. Please try again.');
        header("Location: marks_entry.php?exam_id={$selectedExamId}&class_id={$selectedClassId}&subject_id={$selectedSubjectId}");
        exit;
    }

    $marksData = $_POST['marks'] ?? [];
    $absentData = $_POST['absent'] ?? [];

    $pdo->beginTransaction();
    try {
        $saveStmt = $pdo->prepare("
            INSERT INTO marks (`exam_id`, `class_id`, `student_id`, `subject_id`, `marks_obtained`, `is_absent`)
            VALUES (?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                `marks_obtained` = VALUES(`marks_obtained`),
                `is_absent` = VALUES(`is_absent`),
                `updated_at` = CURRENT_TIMESTAMP
        ");

        $delStmt = $pdo->prepare("DELETE FROM marks WHERE exam_id = ? AND student_id = ? AND subject_id = ?");

        foreach ($marksData as $studentId => $markVal) {
            $sId = (int)$studentId;
            $isAbsent = isset($absentData[$sId]) ? 1 : 0;
            $markTrimmed = trim($markVal);

            if ($isAbsent) {
                $saveStmt->execute([$selectedExamId, $selectedClassId, $sId, $selectedSubjectId, 0.0, 1]);
            } elseif ($markTrimmed !== '') {
                $score = (float)$markTrimmed;
                if ($score < 0 || $score > $maxMarks) {
                    $formErrors[] = "Invalid score {$score} for student #{$sId} (Must be between 0 and {$maxMarks}).";
                    continue;
                }
                $saveStmt->execute([$selectedExamId, $selectedClassId, $sId, $selectedSubjectId, $score, 0]);
            } else {
                // Empty mark and not absent -> remove record
                $delStmt->execute([$selectedExamId, $sId, $selectedSubjectId]);
            }
        }

        $pdo->commit();

        // Automatically update rankings
        require_once __DIR__ . '/calculate_results.php';
        if (function_exists('recalculateClassRankings')) {
            recalculateClassRankings($selectedExamId, $selectedClassId);
        }

        if (empty($formErrors)) {
            setFlash('success', "Marks saved and rankings recalculated successfully for {$currentSubject['subject_name']}!");
            header("Location: marks_entry.php?exam_id={$selectedExamId}&class_id={$selectedClassId}&subject_id={$selectedSubjectId}");
            exit;
        }
    } catch (Exception $e) {
        $pdo->rollBack();
        $formErrors[] = "Database error: " . $e->getMessage();
    }
}

// 4. Fetch Students for the selected class and their existing marks
$students = [];
$existingMarks = [];

if ($selectedClassId > 0) {
    $stuStmt = $pdo->prepare("
        SELECT id, admission_number, full_name, gender, status 
        FROM students 
        WHERE class_id = ? AND status = 'Active'
        ORDER BY admission_number ASC
    ");
    $stuStmt->execute([$selectedClassId]);
    $students = $stuStmt->fetchAll();

    if ($selectedExamId > 0 && $selectedSubjectId > 0 && !empty($students)) {
        $mStmt = $pdo->prepare("
            SELECT student_id, marks_obtained, is_absent 
            FROM marks 
            WHERE exam_id = ? AND class_id = ? AND subject_id = ?
        ");
        $mStmt->execute([$selectedExamId, $selectedClassId, $selectedSubjectId]);
        $rows = $mStmt->fetchAll();
        foreach ($rows as $r) {
            $existingMarks[$r['student_id']] = [
                'score' => $r['marks_obtained'] !== null ? (float)$r['marks_obtained'] : '',
                'absent' => (bool)$r['is_absent']
            ];
        }
    }
}

include __DIR__ . '/includes/header.php';
?>

<!-- Header -->
<div class="page-header">
    <div>
        <h1 class="page-title">
            <svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
            </svg>
            Examination Marks Entry
        </h1>
        <div class="page-subtitle">
            Enter subject marks with automatic saving, keyboard navigation, and instant validation.
        </div>
    </div>
    <div class="header-buttons">
        <?php if ($selectedExamId > 0 && $selectedClassId > 0): ?>
            <a href="result_sheet.php?exam_id=<?= $selectedExamId ?>&class_id=<?= $selectedClassId ?>" class="btn btn-secondary btn-sm">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                View Result Sheet
            </a>
        <?php endif; ?>
    </div>
</div>

<!-- Selection Filter Bar -->
<div class="filter-bar">
    <form method="GET" action="marks_entry.php" id="filterForm" style="display: contents;">
        <div class="form-group">
            <label class="form-label" for="select_exam">1. Select Examination</label>
            <select id="select_exam" name="exam_id" class="form-select" onchange="this.form.submit();">
                <?php foreach ($exams as $e): ?>
                    <option value="<?= $e['id'] ?>" <?= $selectedExamId == $e['id'] ? 'selected' : '' ?>>
                        <?= e($e['exam_name']) ?> (<?= e($e['academic_year']) ?> - <?= e($e['term']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label class="form-label" for="select_class">2. Select Class</label>
            <select id="select_class" name="class_id" class="form-select" onchange="this.form.submit();">
                <?php foreach ($classes as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= $selectedClassId == $c['id'] ? 'selected' : '' ?>>
                        <?= e($c['class_name']) ?> (Section <?= e($c['section']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label class="form-label" for="select_subject">3. Select Subject</label>
            <select id="select_subject" name="subject_id" class="form-select" onchange="this.form.submit();">
                <?php foreach ($subjects as $s): ?>
                    <option value="<?= $s['id'] ?>" <?= $selectedSubjectId == $s['id'] ? 'selected' : '' ?>>
                        <?= e($s['subject_name']) ?> (<?= e($s['subject_code']) ?> - Max <?= (float)$s['max_marks'] ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </form>
</div>

<!-- Validation errors if batch post failed -->
<?php if (!empty($formErrors)): ?>
    <div class="alert alert-error">
        <div>
            <strong>Please resolve the following mark errors:</strong>
            <ul style="margin: 0.5rem 0 0 1.25rem;">
                <?php foreach ($formErrors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
<?php endif; ?>

<!-- Subject Information Card -->
<?php if ($currentSubject && $currentClass && $currentExam): ?>
<div class="card" style="background: #ffffff; border-left: 4px solid #2563eb;">
    <div class="card-body" style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 0.75rem;">
        <div>
            <span style="font-size: 0.75rem; text-transform: uppercase; font-weight: 700; color: #2563eb; letter-spacing: 0.05em;">Current Entry Mode</span>
            <h2 style="font-size: 1.25rem; color: #1e3a8a; margin: 0.2rem 0;">
                <?= e($currentSubject['subject_name']) ?> (<?= e($currentSubject['subject_code']) ?>)
            </h2>
            <div style="font-size: 0.85rem; color: #64748b;">
                Class: <strong><?= e($currentClass['class_name']) ?> (<?= e($currentClass['section']) ?>)</strong> &bull; 
                Exam: <strong><?= e($currentExam['exam_name']) ?></strong>
            </div>
        </div>
        <div style="display: flex; gap: 1rem; align-items: center;">
            <div style="text-align: right;">
                <div style="font-size: 0.75rem; color: #64748b; text-transform: uppercase; font-weight: 600;">Max Marks</div>
                <strong style="font-size: 1.25rem; color: #0f172a;"><?= number_format($maxMarks, 0) ?></strong>
            </div>
            <div style="text-align: right;">
                <div style="font-size: 0.75rem; color: #64748b; text-transform: uppercase; font-weight: 600;">Passing Cutoff</div>
                <strong style="font-size: 1.25rem; color: #059669;"><?= number_format($passMarks, 0) ?></strong>
            </div>
        </div>
    </div>
</div>

<!-- Mobile Marks Entry Instructions -->
<div class="scroll-hint" style="display: flex; justify-content: space-between;">
    <span>Tip: Press <strong>Enter</strong> or <strong>Down Arrow</strong> to move directly to the next student.</span>
    <span style="color: #059669; font-weight: 600;">Auto-saves on input!</span>
</div>

<!-- Main Marks Entry Form -->
<form method="POST" action="marks_entry.php">
    <?= csrfField() ?>
    <input type="hidden" name="save_all_marks" value="1">
    <input type="hidden" name="exam_id" value="<?= $selectedExamId ?>">
    <input type="hidden" name="class_id" value="<?= $selectedClassId ?>">
    <input type="hidden" name="subject_id" value="<?= $selectedSubjectId ?>">

    <div class="marks-entry-grid">
        <?php if (empty($students)): ?>
            <div class="card">
                <div class="card-body" style="text-align: center; color: #94a3b8; padding: 2.5rem;">
                    No active students registered in this class. Please select another class or add students from the Student Roster.
                </div>
            </div>
        <?php else: ?>
            <?php foreach ($students as $index => $stu): 
                $sId = $stu['id'];
                $currScore = '';
                $isAbsent = false;

                // Check POST data first (to preserve entries on validation error), then existingMarks
                if (isset($_POST['marks'][$sId])) {
                    $currScore = $_POST['marks'][$sId];
                    $isAbsent = isset($_POST['absent'][$sId]);
                } elseif (isset($existingMarks[$sId])) {
                    $currScore = $existingMarks[$sId]['score'] !== '' ? $existingMarks[$sId]['score'] : '';
                    $isAbsent = $existingMarks[$sId]['absent'];
                }

                // Initial avatar initials
                $nameParts = explode(' ', trim($stu['full_name']));
                $initials = strtoupper(substr($nameParts[0], 0, 1) . (isset($nameParts[1]) ? substr($nameParts[1], 0, 1) : ''));
            ?>
                <div class="marks-row-card">
                    <div class="marks-student-info">
                        <div class="student-avatar"><?= e($initials) ?></div>
                        <div>
                            <div style="font-weight: 700; color: #0f172a; font-size: 0.975rem;">
                                <?= ($index + 1) ?>. <?= e($stu['full_name']) ?>
                            </div>
                            <div style="font-size: 0.8rem; color: #64748b;">
                                Roll No: <code><?= e($stu['admission_number']) ?></code> &bull; Gender: <?= e($stu['gender']) ?>
                            </div>
                        </div>
                    </div>

                    <div class="marks-input-group">
                        <!-- Auto-save Status Indicator -->
                        <span id="status_<?= $sId ?>" class="save-status-pill"></span>

                        <!-- Absent Checkbox -->
                        <label class="absent-toggle-label" for="absent_<?= $sId ?>">
                            <input type="checkbox" id="absent_<?= $sId ?>" name="absent[<?= $sId ?>]" value="1" <?= $isAbsent ? 'checked' : '' ?>>
                            <span>Absent</span>
                        </label>

                        <!-- Mark Input -->
                        <div style="display: flex; align-items: center; gap: 0.4rem;">
                            <input type="number" 
                                   id="mark_<?= $sId ?>" 
                                   name="marks[<?= $sId ?>]" 
                                   class="mark-input" 
                                   value="<?= e((string)$currScore) ?>" 
                                   step="any" 
                                   min="0" 
                                   max="<?= $maxMarks ?>" 
                                   inputmode="decimal"
                                   placeholder="0"
                                   data-student-id="<?= $sId ?>"
                                   data-exam-id="<?= $selectedExamId ?>"
                                   data-class-id="<?= $selectedClassId ?>"
                                   data-subject-id="<?= $selectedSubjectId ?>"
                                   data-max="<?= $maxMarks ?>"
                                   <?= $isAbsent ? 'disabled' : '' ?>
                                   autocomplete="off">
                            <span style="font-size: 0.8rem; color: #94a3b8; font-weight: 600;">/ <?= (float)$maxMarks ?></span>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>

            <!-- Sticky Save Footer for quick access on both Laptop & Mobile -->
            <div class="marks-sticky-footer">
                <div style="font-size: 0.85rem; color: #475569;">
                    Total Students: <strong><?= count($students) ?></strong>
                </div>
                <div style="display: flex; gap: 0.5rem;">
                    <a href="result_sheet.php?exam_id=<?= $selectedExamId ?>&class_id=<?= $selectedClassId ?>" class="btn btn-secondary">
                        View Sheet
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/>
                        </svg>
                        Save All Marks
                    </button>
                </div>
            </div>

        <?php endif; ?>
    </div>
</form>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
