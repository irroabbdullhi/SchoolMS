<?php
/**
 * Orshe Primary School Examination Results Management System
 * Examination Terms & Cycles Management (Admin Only)
 */

require_once __DIR__ . '/config.php';
requireAdminAuth();

$pdo = getDBConnection();
$pageTitle = 'Examination Cycles';

// Handle POST actions: Add, Edit, Delete, Status Toggle
$action = $_POST['action'] ?? '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && !empty($action)) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlash('error', 'Security token expired. Please try again.');
        header('Location: examinations.php');
        exit;
    }

    if ($action === 'add') {
        $examName = trim($_POST['exam_name'] ?? '');
        $academicYear = trim($_POST['academic_year'] ?? '');
        $term = trim($_POST['term'] ?? '');
        $startDate = !empty($_POST['start_date']) ? $_POST['start_date'] : null;
        $endDate = !empty($_POST['end_date']) ? $_POST['end_date'] : null;
        $status = $_POST['status'] ?? 'Draft';

        if (empty($examName) || empty($academicYear) || empty($term)) {
            setFlash('error', 'Examination name, academic year, and term are required.');
        } else {
            // If new status is Active, set all other active exams to Published/Archived
            if ($status === 'Active') {
                $pdo->exec("UPDATE examinations SET status = 'Published' WHERE status = 'Active'");
            }
            $stmt = $pdo->prepare("INSERT INTO examinations (exam_name, academic_year, term, start_date, end_date, status) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$examName, $academicYear, $term, $startDate, $endDate, $status]);
            setFlash('success', "Examination '{$examName}' created successfully.");
        }
        header('Location: examinations.php');
        exit;
    } elseif ($action === 'edit') {
        $id = (int)($_POST['exam_id'] ?? 0);
        $examName = trim($_POST['exam_name'] ?? '');
        $academicYear = trim($_POST['academic_year'] ?? '');
        $term = trim($_POST['term'] ?? '');
        $startDate = !empty($_POST['start_date']) ? $_POST['start_date'] : null;
        $endDate = !empty($_POST['end_date']) ? $_POST['end_date'] : null;
        $status = $_POST['status'] ?? 'Draft';

        if ($id <= 0 || empty($examName)) {
            setFlash('error', 'Valid examination details are required.');
        } else {
            if ($status === 'Active') {
                $pdo->exec("UPDATE examinations SET status = 'Published' WHERE status = 'Active' AND id != {$id}");
            }
            $stmt = $pdo->prepare("UPDATE examinations SET exam_name = ?, academic_year = ?, term = ?, start_date = ?, end_date = ?, status = ? WHERE id = ?");
            $stmt->execute([$examName, $academicYear, $term, $startDate, $endDate, $status, $id]);
            setFlash('success', 'Examination details updated successfully.');
        }
        header('Location: examinations.php');
        exit;
    } elseif ($action === 'delete') {
        $id = (int)($_POST['exam_id'] ?? 0);
        if ($id > 0) {
            $del = $pdo->prepare("DELETE FROM examinations WHERE id = ?");
            $del->execute([$id]);
            setFlash('success', 'Examination record deleted.');
        }
        header('Location: examinations.php');
        exit;
    }
}

// Fetch all examinations with mark entry counts
$exams = $pdo->query("
    SELECT e.*, 
           COUNT(DISTINCT m.student_id) as students_marked,
           COUNT(DISTINCT r.student_id) as students_calculated
    FROM examinations e
    LEFT JOIN marks m ON e.id = m.exam_id
    LEFT JOIN exam_results r ON e.id = r.exam_id
    GROUP BY e.id
    ORDER BY e.id DESC
")->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">
            <svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
            </svg>
            Examination Cycles
        </h1>
        <div class="page-subtitle">Schedule terms, publish results, and trigger ranking calculations</div>
    </div>
    <div class="header-buttons">
        <button type="button" class="btn btn-primary" data-modal-target="addExamModal">
            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
            </svg>
            Create Examination
        </button>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">All Examinations</h2>
        <span class="badge badge-published"><?= count($exams) ?> Total Cycles</span>
    </div>
    <div class="card-body" style="padding: 0;">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Examination Title</th>
                        <th>Year & Term</th>
                        <th>Schedule</th>
                        <th>Status</th>
                        <th>Progress</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($exams)): ?>
                        <tr>
                            <td colspan="6" style="text-align: center; color: #94a3b8; padding: 2rem;">
                                No examinations found. Click "Create Examination" to start a new examination cycle.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($exams as $ex): ?>
                            <tr>
                                <td>
                                    <strong style="color: #1e3a8a; font-size: 1.05rem; display: block;"><?= e($ex['exam_name']) ?></strong>
                                    <small style="color: #64748b;">Created on <?= date('d M Y', strtotime($ex['created_at'])) ?></small>
                                </td>
                                <td>
                                    <div>Academic Year: <strong><?= e($ex['academic_year']) ?></strong></div>
                                    <small style="color: #475569;"><?= e($ex['term']) ?></small>
                                </td>
                                <td>
                                    <?= $ex['start_date'] ? date('d M Y', strtotime($ex['start_date'])) : 'TBD' ?> &ndash; 
                                    <?= $ex['end_date'] ? date('d M Y', strtotime($ex['end_date'])) : 'TBD' ?>
                                </td>
                                <td>
                                    <span class="badge badge-<?= strtolower($ex['status']) ?>">
                                        <?= e($ex['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div><strong><?= (int)$ex['students_marked'] ?></strong> with marks</div>
                                    <small style="color: #059669;"><?= (int)$ex['students_calculated'] ?> ranked</small>
                                </td>
                                <td style="text-align: right;">
                                    <div style="display: flex; gap: 0.35rem; justify-content: flex-end; flex-wrap: wrap;">
                                        <a href="result_sheet.php?exam_id=<?= $ex['id'] ?>" class="btn btn-primary btn-sm">
                                            Sheet
                                        </a>
                                        <a href="calculate_results.php?exam_id=<?= $ex['id'] ?>" class="btn btn-secondary btn-sm" 
                                           title="Recalculate rankings" onclick="return confirm('Recalculate rankings for all classes?');">
                                            Rank
                                        </a>
                                        <button type="button" class="btn btn-secondary btn-sm" 
                                                onclick="openEditExamModal(<?= htmlspecialchars(json_encode($ex), ENT_QUOTES, 'UTF-8') ?>)">
                                            Edit
                                        </button>
                                        <form method="POST" action="examinations.php" style="display: inline;" 
                                              onsubmit="return confirm('Are you sure you want to delete this examination and all its marks?');">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="exam_id" value="<?= $ex['id'] ?>">
                                            <button type="submit" class="btn btn-danger btn-sm" title="Delete Exam">&times;</button>
                                        </form>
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

<!-- Modal: Add Examination -->
<div class="modal" id="addExamModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 style="margin: 0; font-size: 1.15rem;">Create New Examination Cycle</h3>
            <button class="sidebar-close-btn" data-modal-close style="background:none; border:none; font-size:1.5rem; cursor:pointer;">&times;</button>
        </div>
        <form method="POST" action="examinations.php">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="add">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label" for="add_exam_name">Examination Name *</label>
                    <input type="text" id="add_exam_name" name="exam_name" class="form-control" 
                           placeholder="e.g. Mid-Term Examination 2026-2027" required>
                </div>

                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label" for="add_academic_year">Academic Year *</label>
                        <input type="text" id="add_academic_year" name="academic_year" class="form-control" 
                               value="2026-2027" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="add_term">Term / Semester *</label>
                        <select id="add_term" name="term" class="form-select" required>
                            <option value="Term 1">Term 1</option>
                            <option value="Term 2">Term 2</option>
                            <option value="Term 3">Term 3</option>
                            <option value="Mid-Term">Mid-Term</option>
                            <option value="Final Examination">Final Examination</option>
                        </select>
                    </div>
                </div>

                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label" for="add_start_date">Start Date</label>
                        <input type="date" id="add_start_date" name="start_date" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="add_end_date">End Date</label>
                        <input type="date" id="add_end_date" name="end_date" class="form-control">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="add_status">Initial Status</label>
                    <select id="add_status" name="status" class="form-select">
                        <option value="Active">Active (Current Examination)</option>
                        <option value="Draft">Draft</option>
                        <option value="Published">Published</option>
                        <option value="Archived">Archived</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close>Cancel</button>
                <button type="submit" class="btn btn-primary">Save Examination</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Edit Examination -->
<div class="modal" id="editExamModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 style="margin: 0; font-size: 1.15rem;">Edit Examination Cycle</h3>
            <button class="sidebar-close-btn" data-modal-close style="background:none; border:none; font-size:1.5rem; cursor:pointer;">&times;</button>
        </div>
        <form method="POST" action="examinations.php">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="edit">
            <input type="hidden" id="edit_exam_id" name="exam_id" value="">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label" for="edit_exam_name">Examination Name *</label>
                    <input type="text" id="edit_exam_name" name="exam_name" class="form-control" required>
                </div>

                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label" for="edit_academic_year">Academic Year *</label>
                        <input type="text" id="edit_academic_year" name="academic_year" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="edit_term">Term *</label>
                        <input type="text" id="edit_term" name="term" class="form-control" required>
                    </div>
                </div>

                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label" for="edit_start_date">Start Date</label>
                        <input type="date" id="edit_start_date" name="start_date" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="edit_end_date">End Date</label>
                        <input type="date" id="edit_end_date" name="end_date" class="form-control">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="edit_status">Examination Status</label>
                    <select id="edit_status" name="status" class="form-select">
                        <option value="Active">Active</option>
                        <option value="Draft">Draft</option>
                        <option value="Published">Published</option>
                        <option value="Archived">Archived</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close>Cancel</button>
                <button type="submit" class="btn btn-primary">Update Examination</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditExamModal(ex) {
    document.getElementById('edit_exam_id').value = ex.id;
    document.getElementById('edit_exam_name').value = ex.exam_name;
    document.getElementById('edit_academic_year').value = ex.academic_year;
    document.getElementById('edit_term').value = ex.term;
    document.getElementById('edit_start_date').value = ex.start_date || '';
    document.getElementById('edit_end_date').value = ex.end_date || '';
    document.getElementById('edit_status').value = ex.status;

    const modal = document.getElementById('editExamModal');
    modal.classList.add('active');
    document.body.style.overflow = 'hidden';
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
