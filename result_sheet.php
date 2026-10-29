<?php
/**
 * Orshe Primary School Examination Results Management System
 * Master Examination Tabulation Sheet (Laptop & Mobile Responsive, Landscape A4 Printable)
 */

require_once __DIR__ . '/config.php';
requireAdminAuth();

$pdo = getDBConnection();
$pageTitle = 'Examination Results Sheet';

// Fetch dropdown options
$exams = $pdo->query("SELECT id, exam_name, academic_year, term, status FROM examinations ORDER BY id DESC")->fetchAll();
$classes = $pdo->query("SELECT id, class_name, section FROM classes ORDER BY order_num ASC")->fetchAll();

// Resolve selected exam and class
$selectedExamId = isset($_REQUEST['exam_id']) ? (int)$_REQUEST['exam_id'] : (isset($exams[0]['id']) ? (int)$exams[0]['id'] : 0);
$selectedClassId = isset($_REQUEST['class_id']) ? (int)$_REQUEST['class_id'] : (isset($classes[0]['id']) ? (int)$classes[0]['id'] : 0);

$currentExam = null;
foreach ($exams as $e) {
    if ($e['id'] == $selectedExamId) { $currentExam = $e; break; }
}
$currentClass = null;
foreach ($classes as $c) {
    if ($c['id'] == $selectedClassId) { $currentClass = $c; break; }
}

// Handle CSV Export
if (isset($_GET['export']) && $_GET['export'] === 'csv' && $currentExam && $currentClass) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=Orshe_Result_Sheet_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $currentClass['class_name']) . '.csv');
    $output = fopen('php://output', 'w');

    // Fetch subjects for header
    $csvSubs = $pdo->prepare("SELECT s.id, s.subject_name, s.subject_code, s.max_marks FROM subjects s JOIN class_subjects cs ON s.id = cs.subject_id WHERE cs.class_id = ? ORDER BY s.order_num ASC");
    $csvSubs->execute([$selectedClassId]);
    $subList = $csvSubs->fetchAll();

    // CSV Header rows
    fputcsv($output, [getSetting('school_name', 'ORSHE PRIMARY SCHOOL')]);
    fputcsv($output, ['OFFICIAL EXAMINATION RESULTS TABULATION SHEET']);
    fputcsv($output, ['Examination:', $currentExam['exam_name'], 'Class:', $currentClass['class_name'] . ' (' . $currentClass['section'] . ')', 'Year:', $currentExam['academic_year'], 'Term:', $currentExam['term']]);
    fputcsv($output, []);

    $headerRow = ['Rank', 'Admission No', 'Student Full Name', 'Gender'];
    foreach ($subList as $s) {
        $headerRow[] = $s['subject_code'] . ' (' . (float)$s['max_marks'] . ')';
    }
    $headerRow = array_merge($headerRow, ['Total Marks', 'Max Marks', 'Average %', 'Grade', 'Status', 'Remarks']);
    fputcsv($output, $headerRow);

    // Fetch Results
    $resStmt = $pdo->prepare("
        SELECT r.*, s.admission_number, s.full_name, s.gender 
        FROM exam_results r
        JOIN students s ON r.student_id = s.id
        WHERE r.exam_id = ? AND r.class_id = ?
        ORDER BY r.rank_position ASC, r.total_marks DESC
    ");
    $resStmt->execute([$selectedExamId, $selectedClassId]);
    $rows = $resStmt->fetchAll();

    // Fetch marks map
    $marksStmt = $pdo->prepare("SELECT student_id, subject_id, marks_obtained, is_absent FROM marks WHERE exam_id = ? AND class_id = ?");
    $marksStmt->execute([$selectedExamId, $selectedClassId]);
    $markRows = $marksStmt->fetchAll();
    $marksMap = [];
    foreach ($markRows as $mr) {
        $marksMap[$mr['student_id']][$mr['subject_id']] = $mr['is_absent'] ? 'ABS' : ($mr['marks_obtained'] !== null ? (float)$mr['marks_obtained'] : '-');
    }

    foreach ($rows as $row) {
        $line = [
            $row['rank_position'] > 0 ? $row['rank_position'] : '-',
            $row['admission_number'],
            $row['full_name'],
            $row['gender']
        ];
        foreach ($subList as $s) {
            $line[] = $marksMap[$row['student_id']][$s['id']] ?? '-';
        }
        $line[] = (float)$row['total_marks'];
        $line[] = (float)$row['max_possible_marks'];
        $line[] = (float)$row['average_percentage'] . '%';
        $line[] = $row['grade'];
        $line[] = $row['status'];
        $line[] = $row['remarks'];
        fputcsv($output, $line);
    }
    fclose($output);
    exit;
}

// 1. Fetch Subjects assigned to this class
$subStmt = $pdo->prepare("
    SELECT s.id, s.subject_name, s.subject_code, s.max_marks, s.pass_marks 
    FROM subjects s
    INNER JOIN class_subjects cs ON s.id = cs.subject_id
    WHERE cs.class_id = ?
    ORDER BY s.order_num ASC
");
$subStmt->execute([$selectedClassId]);
$subjects = $subStmt->fetchAll();

if (empty($subjects) && $selectedClassId > 0) {
    $subjects = $pdo->query("SELECT id, subject_name, subject_code, max_marks, pass_marks FROM subjects ORDER BY order_num ASC")->fetchAll();
}

$maxTotalPossible = 0;
foreach ($subjects as $s) {
    $maxTotalPossible += (float)$s['max_marks'];
}

// 2. Fetch Results & Students
$results = [];
$marksMatrix = [];
$classStats = [
    'appeared' => 0,
    'passed' => 0,
    'failed' => 0,
    'pass_rate' => 0.0,
    'class_avg' => 0.0,
    'highest_score' => 0.0,
    'lowest_score' => 0.0,
    'subject_stats' => []
];

if ($selectedExamId > 0 && $selectedClassId > 0) {
    // Check if results exist; if not, trigger auto-calculation
    $existingResCount = (int)$pdo->query("SELECT COUNT(*) FROM exam_results WHERE exam_id = {$selectedExamId} AND class_id = {$selectedClassId}")->fetchColumn();
    if ($existingResCount === 0) {
        require_once __DIR__ . '/calculate_results.php';
        if (function_exists('recalculateClassRankings')) {
            recalculateClassRankings($selectedExamId, $selectedClassId);
        }
    }

    $resQuery = $pdo->prepare("
        SELECT r.*, s.admission_number, s.full_name, s.gender 
        FROM exam_results r
        JOIN students s ON r.student_id = s.id
        WHERE r.exam_id = ? AND r.class_id = ?
        ORDER BY CASE WHEN r.rank_position > 0 THEN r.rank_position ELSE 9999 END ASC, r.total_marks DESC
    ");
    $resQuery->execute([$selectedExamId, $selectedClassId]);
    $results = $resQuery->fetchAll();

    // Fetch all individual subject marks for quick lookup
    $marksQuery = $pdo->prepare("
        SELECT student_id, subject_id, marks_obtained, is_absent 
        FROM marks 
        WHERE exam_id = ? AND class_id = ?
    ");
    $marksQuery->execute([$selectedExamId, $selectedClassId]);
    $markRows = $marksQuery->fetchAll();

    foreach ($markRows as $mr) {
        $marksMatrix[$mr['student_id']][$mr['subject_id']] = [
            'score' => $mr['marks_obtained'] !== null ? (float)$mr['marks_obtained'] : null,
            'absent' => (bool)$mr['is_absent']
        ];
    }

    // Compute Subject Statistics (Average, Highest, Lowest)
    foreach ($subjects as $sub) {
        $subId = $sub['id'];
        $scores = [];
        foreach ($results as $res) {
            $stuId = $res['student_id'];
            if (isset($marksMatrix[$stuId][$subId]) && $marksMatrix[$stuId][$subId]['score'] !== null && !$marksMatrix[$stuId][$subId]['absent']) {
                $scores[] = $marksMatrix[$stuId][$subId]['score'];
            }
        }
        $classStats['subject_stats'][$subId] = [
            'avg' => !empty($scores) ? round(array_sum($scores) / count($scores), 1) : 0,
            'max' => !empty($scores) ? max($scores) : 0,
            'min' => !empty($scores) ? min($scores) : 0,
            'count' => count($scores)
        ];
    }

    // Compute Overall Class Statistics
    if (!empty($results)) {
        $totalScoresArr = [];
        $totalPercentages = [];
        $passedCount = 0;
        $failedCount = 0;

        foreach ($results as $r) {
            if ($r['subjects_count'] > 0) {
                $totalScoresArr[] = (float)$r['total_marks'];
                $totalPercentages[] = (float)$r['average_percentage'];
                if ($r['status'] === 'Pass') {
                    $passedCount++;
                } else {
                    $failedCount++;
                }
            }
        }

        $classStats['appeared'] = count($totalScoresArr);
        $classStats['passed'] = $passedCount;
        $classStats['failed'] = $failedCount;
        $classStats['pass_rate'] = $classStats['appeared'] > 0 ? round(($passedCount / $classStats['appeared']) * 100, 1) : 0;
        $classStats['class_avg'] = $classStats['appeared'] > 0 ? round(array_sum($totalPercentages) / $classStats['appeared'], 1) : 0;
        $classStats['highest_score'] = !empty($totalScoresArr) ? max($totalScoresArr) : 0;
        $classStats['lowest_score'] = !empty($totalScoresArr) ? min($totalScoresArr) : 0;
    }
}

$schoolName = getSetting('school_name', 'ORSHE PRIMARY SCHOOL');
$schoolTagline = getSetting('school_tagline', 'Excellence in Education, Character and Discipline');
$schoolAddress = getSetting('school_address', 'KM4 District, Mogadishu, Somalia');

include __DIR__ . '/includes/header.php';
?>

<!-- Action Bar (Hidden in Print) -->
<div class="page-header no-print">
    <div>
        <h1 class="page-title">
            <svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
            Master Results Tabulation Sheet
        </h1>
        <div class="page-subtitle">Comprehensive examination results with subject scores, rankings, and landscape print</div>
    </div>
    <div class="header-buttons">
        <a href="calculate_results.php?exam_id=<?= $selectedExamId ?>&class_id=<?= $selectedClassId ?>" class="btn btn-secondary" onclick="return confirm('Recalculate rankings and grades for this class?');">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
            Recalculate Rankings
        </a>
        <a href="result_sheet.php?exam_id=<?= $selectedExamId ?>&class_id=<?= $selectedClassId ?>&export=csv" class="btn btn-secondary">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            Export CSV
        </a>
        <button type="button" class="btn btn-primary" onclick="window.print();">
            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
            </svg>
            Print / PDF (Landscape A4)
        </button>
    </div>
</div>

<!-- Selection Filter Bar (Hidden in Print) -->
<div class="filter-bar no-print">
    <form method="GET" action="result_sheet.php" style="display: contents;">
        <div class="form-group">
            <label class="form-label" for="res_exam_select">Select Examination</label>
            <select id="res_exam_select" name="exam_id" class="form-select" onchange="this.form.submit();">
                <?php foreach ($exams as $e): ?>
                    <option value="<?= $e['id'] ?>" <?= $selectedExamId == $e['id'] ? 'selected' : '' ?>>
                        <?= e($e['exam_name']) ?> (<?= e($e['academic_year']) ?> - <?= e($e['term']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label class="form-label" for="res_class_select">Select Class</label>
            <select id="res_class_select" name="class_id" class="form-select" onchange="this.form.submit();">
                <?php foreach ($classes as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= $selectedClassId == $c['id'] ? 'selected' : '' ?>>
                        <?= e($c['class_name']) ?> (Section <?= e($c['section']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group" style="flex: 0; min-width: 140px;">
            <a href="marks_entry.php?exam_id=<?= $selectedExamId ?>&class_id=<?= $selectedClassId ?>" class="btn btn-secondary btn-block">
                Edit Marks &rarr;
            </a>
        </div>
    </form>
</div>

<!-- Master Examination Result Sheet Document Container -->
<div class="card" style="border: 1px solid #cbd5e1; box-shadow: var(--shadow-md);">
    <div class="card-body">

        <!-- Formal Header for Orshe Primary School -->
        <div class="sheet-header-block">
            <!-- Crest SVG -->
            <svg class="school-logo-large" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
                <circle cx="32" cy="32" r="30" fill="#1E3A8A" stroke="#D97706" stroke-width="2.5"/>
                <path d="M16 46C16 46 22 42 32 42C42 42 48 46 48 46V22C48 22 42 18 32 18C22 18 16 22 16 22V46Z" fill="#FFFFFF"/>
                <path d="M32 18V42" stroke="#1E3A8A" stroke-width="2.5"/>
                <path d="M22 26H28M22 31H28M22 36H28M36 26H42M36 31H42M36 36H42" stroke="#CBD5E1" stroke-width="1.8" stroke-linecap="round"/>
                <path d="M32 10L35 15L41 16L37 20L38 26L32 23L26 26L27 20L23 16L29 15L32 10Z" fill="#F59E0B"/>
            </svg>

            <div class="sheet-school-name"><?= e($schoolName) ?></div>
            <div style="font-size: 0.85rem; color: #475569; margin: 0.15rem 0; font-weight: 500;"><?= e($schoolAddress) ?></div>
            <div class="sheet-sub-title">OFFICIAL MASTER EXAMINATION RESULTS TABULATION SHEET</div>

            <?php if ($currentExam && $currentClass): ?>
            <div class="sheet-meta-bar">
                <span>Examination: <strong><?= e($currentExam['exam_name']) ?></strong></span>
                <span>Academic Year: <strong><?= e($currentExam['academic_year']) ?></strong></span>
                <span>Term: <strong><?= e($currentExam['term']) ?></strong></span>
                <span>Class: <strong><?= e($currentClass['class_name']) ?> (Section <?= e($currentClass['section']) ?>)</strong></span>
                <span>Date: <strong><?= date('d/m/Y') ?></strong></span>
            </div>
            <?php endif; ?>
        </div>

        <!-- Mobile Scroll Indicator (Hidden in Print & Large screens) -->
        <div class="scroll-hint no-print">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
            <span>Swipe horizontally to view all examination subjects. Student names remain pinned.</span>
        </div>

        <!-- Master Tabulation Table -->
        <div class="table-responsive">
            <table class="table results-table">
                <thead>
                    <tr>
                        <th style="width: 45px;" class="sticky-col-roll">Pos</th>
                        <th style="width: 110px;">Roll No</th>
                        <th class="col-student sticky-col-name">Student Full Name</th>
                        <th style="width: 40px;">Sex</th>

                        <!-- Subject Column Headers -->
                        <?php foreach ($subjects as $sub): ?>
                            <th class="subject-th" title="<?= e($sub['subject_name']) ?>">
                                <div><?= e($sub['subject_code']) ?></div>
                                <div style="font-size: 0.7rem; font-weight: 400; opacity: 0.9;">(<?= (float)$sub['max_marks'] ?>)</div>
                            </th>
                        <?php endforeach; ?>

                        <!-- Summary Column Headers -->
                        <th class="summary-th">Total<br><small>(<?= $maxTotalPossible ?>)</small></th>
                        <th class="summary-th">Avg %</th>
                        <th class="summary-th">Grade</th>
                        <th class="summary-th">Status</th>
                        <th class="summary-th">Remarks</th>
                        <th class="summary-th no-print">Card</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($results)): ?>
                        <tr>
                            <td colspan="<?= count($subjects) + 10 ?>" style="text-align: center; color: #94a3b8; padding: 3rem;">
                                No marks recorded yet for this examination and class. 
                                <br><br>
                                <a href="marks_entry.php?exam_id=<?= $selectedExamId ?>&class_id=<?= $selectedClassId ?>" class="btn btn-primary btn-sm">
                                    Enter Marks Now &rarr;
                                </a>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($results as $r): 
                            $stuId = $r['student_id'];
                            $rankPos = (int)$r['rank_position'];
                        ?>
                            <tr>
                                <!-- Position / Rank -->
                                <td class="sticky-col-roll">
                                    <?php if ($rankPos > 0): ?>
                                        <strong style="color: #1e3a8a;"><?= formatOrdinal($rankPos) ?></strong>
                                    <?php else: ?>
                                        <span style="color: #94a3b8;">-</span>
                                    <?php endif; ?>
                                </td>

                                <!-- Roll No -->
                                <td>
                                    <code><?= e($r['admission_number']) ?></code>
                                </td>

                                <!-- Student Name (Sticky on Mobile) -->
                                <td class="col-student sticky-col-name">
                                    <strong><?= e($r['full_name']) ?></strong>
                                </td>

                                <!-- Gender -->
                                <td><?= substr($r['gender'], 0, 1) ?></td>

                                <!-- Marks for each subject -->
                                <?php foreach ($subjects as $sub): 
                                    $subId = $sub['id'];
                                    $cell = $marksMatrix[$stuId][$subId] ?? null;
                                    $isPassSub = true;
                                    if ($cell && $cell['score'] !== null) {
                                        $isPassSub = ($cell['score'] >= (float)$sub['pass_marks']);
                                    }
                                ?>
                                    <td style="<?= (!$isPassSub && $cell && $cell['score'] !== null) ? 'color: #dc2626; font-weight: 700;' : '' ?>">
                                        <?php if ($cell && $cell['absent']): ?>
                                            <span style="color: #d97706; font-weight: 700; font-size: 0.75rem;">ABS</span>
                                        <?php elseif ($cell && $cell['score'] !== null): ?>
                                            <?= number_format($cell['score'], 1) ?>
                                        <?php else: ?>
                                            <span style="color: #cbd5e1;">-</span>
                                        <?php endif; ?>
                                    </td>
                                <?php endforeach; ?>

                                <!-- Total Marks -->
                                <td>
                                    <strong style="color: #0f172a; font-size: 0.95rem;">
                                        <?= number_format((float)$r['total_marks'], 1) ?>
                                    </strong>
                                </td>

                                <!-- Average % -->
                                <td>
                                    <strong><?= number_format((float)$r['average_percentage'], 1) ?>%</strong>
                                </td>

                                <!-- Grade -->
                                <td>
                                    <span class="badge badge-grade-<?= strtolower($r['grade']) ?>">
                                        <?= e($r['grade']) ?>
                                    </span>
                                </td>

                                <!-- Status -->
                                <td>
                                    <span class="badge badge-<?= strtolower($r['status']) ?>">
                                        <?= e($r['status']) ?>
                                    </span>
                                </td>

                                <!-- Remarks -->
                                <td>
                                    <span style="font-size: 0.8rem; font-weight: 600; color: #475569;">
                                        <?= e($r['remarks']) ?>
                                    </span>
                                </td>

                                <!-- Individual Report Card Link -->
                                <td class="no-print">
                                    <a href="student_report.php?exam_id=<?= $selectedExamId ?>&student_id=<?= $stuId ?>" 
                                       class="btn btn-secondary btn-sm" title="View Individual Report Card" target="_blank">
                                        Card
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <!-- Subject Class Statistics Footer Rows -->
                        <tr style="background: #f1f5f9; font-weight: 700; border-top: 2px solid #0f172a;">
                            <td colspan="4" style="text-align: right;" class="sticky-col-name">Class Subject Average:</td>
                            <?php foreach ($subjects as $sub): 
                                $avgVal = $classStats['subject_stats'][$sub['id']]['avg'] ?? 0;
                            ?>
                                <td style="color: #1e3a8a;"><?= number_format($avgVal, 1) ?></td>
                            <?php endforeach; ?>
                            <td colspan="6"></td>
                        </tr>

                        <tr style="background: #f8fafc; font-weight: 600;">
                            <td colspan="4" style="text-align: right;" class="sticky-col-name">Highest Subject Mark:</td>
                            <?php foreach ($subjects as $sub): 
                                $maxVal = $classStats['subject_stats'][$sub['id']]['max'] ?? 0;
                            ?>
                                <td style="color: #059669;"><?= number_format($maxVal, 1) ?></td>
                            <?php endforeach; ?>
                            <td colspan="6"></td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Class Performance Summary Statistics -->
        <?php if (!empty($results)): ?>
        <div class="sheet-stats-summary">
            <div class="sheet-stat-box">
                <div class="val"><?= (int)$classStats['appeared'] ?></div>
                <div class="lbl">Students Evaluated</div>
            </div>
            <div class="sheet-stat-box">
                <div class="val" style="color: #059669;"><?= (int)$classStats['passed'] ?></div>
                <div class="lbl">Total Passed</div>
            </div>
            <div class="sheet-stat-box">
                <div class="val" style="color: #dc2626;"><?= (int)$classStats['failed'] ?></div>
                <div class="lbl">Total Failed</div>
            </div>
            <div class="sheet-stat-box">
                <div class="val" style="color: #1e3a8a;"><?= $classStats['pass_rate'] ?>%</div>
                <div class="lbl">Class Pass Rate</div>
            </div>
            <div class="sheet-stat-box">
                <div class="val"><?= $classStats['class_avg'] ?>%</div>
                <div class="lbl">Average Percentage</div>
            </div>
            <div class="sheet-stat-box">
                <div class="val" style="color: #d97706;"><?= number_format($classStats['highest_score'], 1) ?></div>
                <div class="lbl">Highest Total Score</div>
            </div>
        </div>

        <!-- Official Signatures Block (Formally printed on A4 Landscape) -->
        <div class="sheet-signatures">
            <div>
                <div style="height: 40px;"></div>
                <div class="signature-line">
                    Class Teacher / Administrator Signature
                </div>
            </div>
            <div>
                <div style="height: 40px;"></div>
                <div class="signature-line">
                    Headmaster / Principal Signature
                </div>
            </div>
            <div>
                <div style="height: 40px; display: flex; align-items: center; justify-content: center; color: #94a3b8; font-size: 0.75rem;">
                    [ OFFICIAL SCHOOL STAMP ]
                </div>
                <div class="signature-line">
                    Official Stamp & Seal
                </div>
            </div>
        </div>
        <?php endif; ?>

    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
