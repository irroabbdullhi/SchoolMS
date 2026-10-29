<?php
/**
 * Orshe Primary School Examination Results Management System
 * Curriculum Subjects Management (Admin Only)
 */

require_once __DIR__ . '/config.php';
requireAdminAuth();

$pdo = getDBConnection();
$pageTitle = 'Curriculum Subjects';

// Handle POST actions: Add, Edit, Delete
$action = $_POST['action'] ?? '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && !empty($action)) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlash('error', 'Security token expired. Please try again.');
        header('Location: subjects.php');
        exit;
    }

    if ($action === 'add') {
        $name = trim($_POST['subject_name'] ?? '');
        $code = strtoupper(trim($_POST['subject_code'] ?? ''));
        $max = (float)($_POST['max_marks'] ?? 100);
        $pass = (float)($_POST['pass_marks'] ?? 50);
        $order = (int)($_POST['order_num'] ?? 0);

        if (empty($name) || empty($code)) {
            setFlash('error', 'Subject name and code are required.');
        } else {
            // Check duplicate code
            $chk = $pdo->prepare("SELECT COUNT(*) FROM subjects WHERE subject_code = ?");
            $chk->execute([$code]);
            if ($chk->fetchColumn() > 0) {
                setFlash('error', "Subject code '{$code}' already exists.");
            } else {
                $stmt = $pdo->prepare("INSERT INTO subjects (subject_name, subject_code, max_marks, pass_marks, order_num) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$name, $code, $max, $pass, $order]);
                $newSubId = $pdo->lastInsertId();

                // Auto link to all active classes
                $classes = $pdo->query("SELECT id FROM classes")->fetchAll(PDO::FETCH_COLUMN);
                $linkStmt = $pdo->prepare("INSERT IGNORE INTO class_subjects (class_id, subject_id) VALUES (?, ?)");
                foreach ($classes as $cId) {
                    $linkStmt->execute([$cId, $newSubId]);
                }

                setFlash('success', "Subject '{$name} ({$code})' added successfully.");
            }
        }
        header('Location: subjects.php');
        exit;
    } elseif ($action === 'edit') {
        $id = (int)($_POST['subject_id'] ?? 0);
        $name = trim($_POST['subject_name'] ?? '');
        $code = strtoupper(trim($_POST['subject_code'] ?? ''));
        $max = (float)($_POST['max_marks'] ?? 100);
        $pass = (float)($_POST['pass_marks'] ?? 50);
        $order = (int)($_POST['order_num'] ?? 0);

        if ($id <= 0 || empty($name) || empty($code)) {
            setFlash('error', 'Valid subject details are required.');
        } else {
            $stmt = $pdo->prepare("UPDATE subjects SET subject_name = ?, subject_code = ?, max_marks = ?, pass_marks = ?, order_num = ? WHERE id = ?");
            $stmt->execute([$name, $code, $max, $pass, $order, $id]);
            setFlash('success', 'Subject updated successfully.');
        }
        header('Location: subjects.php');
        exit;
    } elseif ($action === 'delete') {
        $id = (int)($_POST['subject_id'] ?? 0);
        if ($id > 0) {
            $del = $pdo->prepare("DELETE FROM subjects WHERE id = ?");
            $del->execute([$id]);
            setFlash('success', 'Subject deleted successfully.');
        }
        header('Location: subjects.php');
        exit;
    }
}

// Fetch subjects
$subjects = $pdo->query("SELECT * FROM subjects ORDER BY order_num ASC, id ASC")->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">
            <svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
            </svg>
            Curriculum Subjects
        </h1>
        <div class="page-subtitle">Configure examination subjects, codes, and maximum/passing marks</div>
    </div>
    <div class="header-buttons">
        <button type="button" class="btn btn-primary" data-modal-target="addSubjectModal">
            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
            </svg>
            Add Subject
        </button>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Subject Registry</h2>
        <span class="badge badge-published"><?= count($subjects) ?> Subjects</span>
    </div>
    <div class="card-body" style="padding: 0;">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th style="width: 70px;">Order</th>
                        <th>Subject Code</th>
                        <th>Subject Title</th>
                        <th>Max Marks</th>
                        <th>Pass Cutoff</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($subjects)): ?>
                        <tr>
                            <td colspan="6" style="text-align: center; color: #94a3b8; padding: 2rem;">
                                No curriculum subjects configured yet. Click "Add Subject" to create one.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($subjects as $s): ?>
                            <tr>
                                <td><code>#<?= (int)$s['order_num'] ?></code></td>
                                <td>
                                    <span class="badge badge-active" style="font-size: 0.85rem; font-family: monospace;">
                                        <?= e($s['subject_code']) ?>
                                    </span>
                                </td>
                                <td>
                                    <strong style="color: #1e3a8a;"><?= e($s['subject_name']) ?></strong>
                                </td>
                                <td><strong><?= number_format((float)$s['max_marks'], 0) ?></strong> pts</td>
                                <td><?= number_format((float)$s['pass_marks'], 0) ?> pts</td>
                                <td style="text-align: right;">
                                    <div style="display: flex; gap: 0.35rem; justify-content: flex-end;">
                                        <button type="button" class="btn btn-secondary btn-sm" 
                                                onclick="openEditSubModal(<?= htmlspecialchars(json_encode($s), ENT_QUOTES, 'UTF-8') ?>)">
                                            Edit
                                        </button>
                                        <form method="POST" action="subjects.php" style="display: inline;" 
                                              onsubmit="return confirm('Delete this subject? This may affect student mark records.');">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="subject_id" value="<?= $s['id'] ?>">
                                            <button type="submit" class="btn btn-danger btn-sm" title="Delete Subject">&times;</button>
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

<!-- Modal: Add Subject -->
<div class="modal" id="addSubjectModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 style="margin: 0; font-size: 1.15rem;">Add New Subject</h3>
            <button class="sidebar-close-btn" data-modal-close style="background:none; border:none; font-size:1.5rem; cursor:pointer;">&times;</button>
        </div>
        <form method="POST" action="subjects.php">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="add">
            <div class="modal-body">
                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label" for="add_subject_name">Subject Name *</label>
                        <input type="text" id="add_subject_name" name="subject_name" class="form-control" 
                               placeholder="e.g. Mathematics" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="add_subject_code">Subject Code *</label>
                        <input type="text" id="add_subject_code" name="subject_code" class="form-control" 
                               placeholder="e.g. MATH" required style="text-transform: uppercase;">
                    </div>
                </div>

                <div class="form-row cols-3">
                    <div class="form-group">
                        <label class="form-label" for="add_max_marks">Max Marks *</label>
                        <input type="number" id="add_max_marks" name="max_marks" class="form-control" value="100" step="any" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="add_pass_marks">Pass Cutoff *</label>
                        <input type="number" id="add_pass_marks" name="pass_marks" class="form-control" value="50" step="any" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="add_order_num_sub">Display Order</label>
                        <input type="number" id="add_order_num_sub" name="order_num" class="form-control" value="<?= count($subjects) + 1 ?>">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close>Cancel</button>
                <button type="submit" class="btn btn-primary">Create Subject</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Edit Subject -->
<div class="modal" id="editSubjectModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 style="margin: 0; font-size: 1.15rem;">Edit Subject</h3>
            <button class="sidebar-close-btn" data-modal-close style="background:none; border:none; font-size:1.5rem; cursor:pointer;">&times;</button>
        </div>
        <form method="POST" action="subjects.php">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="edit">
            <input type="hidden" id="edit_subject_id" name="subject_id" value="">
            <div class="modal-body">
                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label" for="edit_subject_name">Subject Name *</label>
                        <input type="text" id="edit_subject_name" name="subject_name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="edit_subject_code">Subject Code *</label>
                        <input type="text" id="edit_subject_code" name="subject_code" class="form-control" required style="text-transform: uppercase;">
                    </div>
                </div>

                <div class="form-row cols-3">
                    <div class="form-group">
                        <label class="form-label" for="edit_max_marks">Max Marks *</label>
                        <input type="number" id="edit_max_marks" name="max_marks" class="form-control" step="any" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="edit_pass_marks">Pass Cutoff *</label>
                        <input type="number" id="edit_pass_marks" name="pass_marks" class="form-control" step="any" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="edit_order_num_sub">Display Order</label>
                        <input type="number" id="edit_order_num_sub" name="order_num" class="form-control">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close>Cancel</button>
                <button type="submit" class="btn btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditSubModal(s) {
    document.getElementById('edit_subject_id').value = s.id;
    document.getElementById('edit_subject_name').value = s.subject_name;
    document.getElementById('edit_subject_code').value = s.subject_code;
    document.getElementById('edit_max_marks').value = s.max_marks;
    document.getElementById('edit_pass_marks').value = s.pass_marks;
    document.getElementById('edit_order_num_sub').value = s.order_num;

    const modal = document.getElementById('editSubjectModal');
    modal.classList.add('active');
    document.body.style.overflow = 'hidden';
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
