<?php
/**
 * Orshe Primary School Examination Results Management System
 * Administrator Dashboard
 */

require_once __DIR__ . '/config.php';
requireAdminAuth();

$pdo = getDBConnection();
$pageTitle = 'Administrator Dashboard';

// Fetch Summary Metrics
$totalStudents = (int)$pdo->query("SELECT COUNT(*) FROM students WHERE status = 'Active'")->fetchColumn();
$totalClasses = (int)$pdo->query("SELECT COUNT(*) FROM classes")->fetchColumn();
$totalSubjects = (int)$pdo->query("SELECT COUNT(*) FROM subjects")->fetchColumn();

// Fetch Active or Most Recent Examination
$examStmt = $pdo->query("SELECT * FROM examinations ORDER BY CASE WHEN status = 'Active' THEN 1 WHEN status = 'Published' THEN 2 ELSE 3 END, id DESC LIMIT 1");
$activeExam = $examStmt->fetch();

$examStats = [
    'appeared' => 0,
    'passed' => 0,
    'failed' => 0,
    'pass_rate' => 0.0
];

$topStudents = [];
$classPerformance = [];

if ($activeExam) {
    $examId = (int)$activeExam['id'];

    // Overall exam results stats
    $statsStmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_results,
            SUM(CASE WHEN status = 'Pass' THEN 1 ELSE 0 END) as passed_count,
            SUM(CASE WHEN status = 'Fail' THEN 1 ELSE 0 END) as failed_count
        FROM exam_results 
        WHERE exam_id = ?
    ");
    $statsStmt->execute([$examId]);
    $resRow = $statsStmt->fetch();

    if ($resRow && $resRow['total_results'] > 0) {
        $examStats['appeared'] = (int)$resRow['total_results'];
        $examStats['passed'] = (int)$resRow['passed_count'];
        $examStats['failed'] = (int)$resRow['failed_count'];
        $examStats['pass_rate'] = round(($examStats['passed'] / $examStats['appeared']) * 100, 1);
    }

    // Top 5 High Achievers Across School
    $topStmt = $pdo->prepare("
        SELECT r.rank_position, r.total_marks, r.average_percentage, r.grade,
               s.full_name, s.admission_number, c.class_name, c.section
        FROM exam_results r
        JOIN students s ON r.student_id = s.id
        JOIN classes c ON r.class_id = c.id
        WHERE r.exam_id = ? AND r.rank_position > 0
        ORDER BY r.average_percentage DESC, r.total_marks DESC
        LIMIT 5
    ");
    $topStmt->execute([$examId]);
    $topStudents = $topStmt->fetchAll();

    // Performance by class
    $classPerfStmt = $pdo->prepare("
        SELECT c.id as class_id, c.class_name, c.section,
               COUNT(DISTINCT s.id) as enrolled_count,
               COUNT(DISTINCT r.student_id) as evaluated_count,
               AVG(r.average_percentage) as class_avg,
               SUM(CASE WHEN r.status = 'Pass' THEN 1 ELSE 0 END) as pass_count
        FROM classes c
        LEFT JOIN students s ON c.id = s.class_id AND s.status = 'Active'
        LEFT JOIN exam_results r ON c.id = r.class_id AND r.exam_id = ?
        GROUP BY c.id, c.class_name, c.section
        ORDER BY c.order_num ASC
    ");
    $classPerfStmt->execute([$examId]);
    $classPerformance = $classPerfStmt->fetchAll();
}

include __DIR__ . '/includes/header.php';
?>

<!-- Page Heading -->
<div class="page-header">
    <div>
        <h1 class="page-title">
            <span>School Administration Dashboard</span>
        </h1>
        <div class="page-subtitle">
            Orshe Primary School Examination & Results Management Portal &bull; <?= date('l, d F Y') ?>
        </div>
    </div>
    <div class="header-buttons">
        <a href="marks_entry.php" class="btn btn-primary">
            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
            </svg>
            Enter Marks
        </a>
        <a href="result_sheet.php" class="btn btn-secondary">
            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
            Result Sheets
        </a>
    </div>
</div>

<!-- Key Performance Stats Grid -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon blue">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
            </svg>
        </div>
        <div class="stat-info">
            <div class="stat-value"><?= number_format($totalStudents) ?></div>
            <div class="stat-label">Enrolled Students</div>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon green">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
            </svg>
        </div>
        <div class="stat-info">
            <div class="stat-value"><?= number_format($totalClasses) ?></div>
            <div class="stat-label">Active Classes</div>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon amber">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
            </svg>
        </div>
        <div class="stat-info">
            <div class="stat-value"><?= number_format($totalSubjects) ?></div>
            <div class="stat-label">Curriculum Subjects</div>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon purple">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/>
            </svg>
        </div>
        <div class="stat-info">
            <div class="stat-value"><?= $examStats['pass_rate'] ?>%</div>
            <div class="stat-label">Overall Pass Rate</div>
        </div>
    </div>
</div>

<!-- Active Examination Info Banner -->
<?php if ($activeExam): ?>
<div class="card" style="border-left: 4px solid var(--primary); background: #ffffff;">
    <div class="card-body" style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem;">
        <div>
            <div style="display: flex; align-items: center; gap: 0.5rem;">
                <span class="badge badge-<?= strtolower($activeExam['status']) ?>"><?= e($activeExam['status']) ?></span>
                <strong style="font-size: 1.15rem; color: #1e3a8a;"><?= e($activeExam['exam_name']) ?></strong>
            </div>
            <div style="font-size: 0.85rem; color: #64748b; margin-top: 0.25rem;">
                Academic Year: <strong><?= e($activeExam['academic_year']) ?></strong> &bull; Term: <strong><?= e($activeExam['term']) ?></strong>
            </div>
        </div>
        <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
            <a href="result_sheet.php?exam_id=<?= $activeExam['id'] ?>" class="btn btn-primary btn-sm">
                View Full Tabulation Sheet &rarr;
            </a>
            <a href="calculate_results.php?exam_id=<?= $activeExam['id'] ?>" class="btn btn-secondary btn-sm" onclick="return confirm('Recalculate rankings for all classes in this exam?');">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                Recalculate Rankings
            </a>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- 2-Column Responsive Layout for Laptops & Mobile Stack -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 1.5rem;">

    <!-- Left Column: Class Performance List -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">
                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                </svg>
                Class Examination Status
            </h2>
            <span style="font-size: 0.8rem; color: #64748b;">Current Term</span>
        </div>
        <div class="card-body" style="padding: 0;">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Class</th>
                            <th>Enrolled</th>
                            <th>Evaluated</th>
                            <th>Class Avg</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($classPerformance)): ?>
                            <tr>
                                <td colspan="5" style="text-align: center; color: #94a3b8; padding: 1.5rem;">
                                    No class data available.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($classPerformance as $cp): ?>
                                <tr>
                                    <td>
                                        <strong><?= e($cp['class_name']) ?></strong> (<?= e($cp['section']) ?>)
                                    </td>
                                    <td><?= (int)$cp['enrolled_count'] ?></td>
                                    <td>
                                        <?php if ((int)$cp['evaluated_count'] > 0): ?>
                                            <span class="badge badge-published"><?= (int)$cp['evaluated_count'] ?> completed</span>
                                        <?php else: ?>
                                            <span class="badge badge-draft">Pending</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?= $cp['class_avg'] ? number_format((float)$cp['class_avg'], 1) . '%' : '-' ?>
                                    </td>
                                    <td>
                                        <div style="display: flex; gap: 0.35rem;">
                                            <a href="marks_entry.php?class_id=<?= $cp['class_id'] ?><?= $activeExam ? '&exam_id=' . $activeExam['id'] : '' ?>" 
                                               class="btn btn-secondary btn-sm" title="Enter Marks">
                                                Marks
                                            </a>
                                            <a href="result_sheet.php?class_id=<?= $cp['class_id'] ?><?= $activeExam ? '&exam_id=' . $activeExam['id'] : '' ?>" 
                                               class="btn btn-primary btn-sm" title="View Results">
                                                Sheet
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Right Column: Top High Achievers (Honor Roll) -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">
                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="color: #f59e0b;">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/>
                </svg>
                Top Academic Achievers
            </h2>
            <span class="badge badge-published">School Honor Roll</span>
        </div>
        <div class="card-body" style="padding: 0;">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Rank</th>
                            <th>Student</th>
                            <th>Class</th>
                            <th>Total</th>
                            <th>Average</th>
                            <th>Grade</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($topStudents)): ?>
                            <tr>
                                <td colspan="6" style="text-align: center; color: #94a3b8; padding: 1.5rem;">
                                    No examination results calculated yet. Enter marks to view top achievers.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($topStudents as $idx => $stu): ?>
                                <tr>
                                    <td>
                                        <strong style="color: #1e3a8a; font-size: 1.05rem;">
                                            <?= formatOrdinal((int)$stu['rank_position']) ?>
                                        </strong>
                                    </td>
                                    <td>
                                        <div style="font-weight: 600; color: #0f172a;"><?= e($stu['full_name']) ?></div>
                                        <small style="color: #64748b;"><?= e($stu['admission_number']) ?></small>
                                    </td>
                                    <td><?= e($stu['class_name']) ?></td>
                                    <td><strong><?= number_format((float)$stu['total_marks'], 1) ?></strong></td>
                                    <td><strong><?= number_format((float)$stu['average_percentage'], 1) ?>%</strong></td>
                                    <td>
                                        <span class="badge badge-grade-<?= strtolower($stu['grade']) ?>">
                                            Grade <?= e($stu['grade']) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer">
            <a href="result_sheet.php<?= $activeExam ? '?exam_id=' . $activeExam['id'] : '' ?>" class="btn btn-secondary btn-sm btn-block">
                View Comprehensive Master Result Sheet &rarr;
            </a>
        </div>
    </div>

</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
