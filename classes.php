<?php
/**
 * Orshe Primary School Examination Results Management System
 * Class & Stream Management (Admin Only)
 */

require_once __DIR__ . '/config.php';
requireAdminAuth();

$pdo = getDBConnection();
$pageTitle = 'Class Management';

// Handle POST actions: Add, Edit, Delete
$action = $_POST['action'] ?? '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && !empty($action)) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlash('error', 'Security token expired. Please try again.');
        header('Location: classes.php');
        exit;
    }

    if ($action === 'add') {
        $className = trim($_POST['class_name'] ?? '');
        $section = trim($_POST['section'] ?? 'A');
        $orderNum = (int)($_POST['order_num'] ?? 0);

        if (empty($className)) {
            setFlash('error', 'Class name is required.');
        } else {
            // Check duplicate
            $chk = $pdo->prepare("SELECT COUNT(*) FROM classes WHERE class_name = ? AND section = ?");
            $chk->execute([$className, $section]);
            if ($chk->fetchColumn() > 0) {
                setFlash('error', "Class '{$className} ({$section})' already exists.");
            } else {
                $stmt = $pdo->prepare("INSERT INTO classes (class_name, section, order_num) VALUES (?, ?, ?)");
                $stmt->execute([$className, $section, $orderNum]);
                $newClassId = $pdo->lastInsertId();

                // Automatically link all standard curriculum subjects to this new class
                $allSubs = $pdo->query("SELECT id FROM subjects")->fetchAll(PDO::FETCH_COLUMN);
                $linkStmt = $pdo->prepare("INSERT IGNORE INTO class_subjects (class_id, subject_id) VALUES (?, ?)");
                foreach ($allSubs as $sId) {
                    $linkStmt->execute([$newClassId, $sId]);
                }

                setFlash('success', "Class '{$className} ({$section})' created successfully with standard subjects linked.");
            }
        }
        header('Location: classes.php');
        exit;
    } elseif ($action === 'edit') {
        $id = (int)($_POST['class_id'] ?? 0);
        $className = trim($_POST['class_name'] ?? '');
        $section = trim($_POST['section'] ?? 'A');
        $orderNum = (int)($_POST['order_num'] ?? 0);

        if ($id <= 0 || empty($className)) {
            setFlash('error', 'Valid class details are required.');
        } else {
            $stmt = $pdo->prepare("UPDATE classes SET class_name = ?, section = ?, order_num = ? WHERE id = ?");
            $stmt->execute([$className, $section, $orderNum, $id]);
            setFlash('success', 'Class updated successfully.');
        }
        header('Location: classes.php');
        exit;
    } elseif ($action === 'delete') {
        $id = (int)($_POST['class_id'] ?? 0);
        if ($id > 0) {
            // Check if students enrolled
            $countStu = (int)$pdo->query("SELECT COUNT(*) FROM students WHERE class_id = {$id}")->fetchColumn();
            if ($countStu > 0) {
                setFlash('error', "Cannot delete class: {$countStu} active students are currently enrolled.");
            } else {
                $del = $pdo->prepare("DELETE FROM classes WHERE id = ?");
                $del->execute([$id]);
                setFlash('success', 'Class deleted successfully.');
            }
        }
        header('Location: classes.php');
        exit;
    }
}

// Fetch all classes with student counts
$classes = $pdo->query("
    SELECT c.*, COUNT(s.id) as student_count 
    FROM classes c
    LEFT JOIN students s ON c.id = s.class_id
    GROUP BY c.id
    ORDER BY c.order_num ASC, c.id ASC
")->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">
            <svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
            </svg>
            Class & Stream Management
        </h1>
        <div class="page-subtitle">Configure primary school grade levels and sections</div>
    </div>
    <div class="header-buttons">
        <button type="button" class="btn btn-primary" data-modal-target="addClassModal">
            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
            </svg>
            Add New Class
        </button>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Configured Classes</h2>
        <span class="badge badge-published"><?= count($classes) ?> Classes Active</span>
    </div>
    <div class="card-body" style="padding: 0;">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th style="width: 80px;">Order</th>
                        <th>Class Name</th>
                        <th>Section / Stream</th>
                        <th>Enrolled Students</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($classes)): ?>
                        <tr>
                            <td colspan="5" style="text-align: center; color: #94a3b8; padding: 2rem;">
                                No classes configured. Click "Add New Class" to create one.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($classes as $c): ?>
                            <tr>
                                <td><code>#<?= (int)$c['order_num'] ?></code></td>
                                <td>
                                    <strong style="color: #1e3a8a; font-size: 1rem;"><?= e($c['class_name']) ?></strong>
                                </td>
                                <td>
                                    <span class="badge badge-active">Section <?= e($c['section']) ?></span>
                                </td>
                                <td>
                                    <a href="students.php?class_id=<?= $c['id'] ?>" style="font-weight: 600;">
                                        <?= (int)$c['student_count'] ?> Students &rarr;
                                    </a>
                                </td>
                                <td style="text-align: right;">
                                    <div style="display: flex; gap: 0.35rem; justify-content: flex-end;">
                                        <a href="marks_entry.php?class_id=<?= $c['id'] ?>" class="btn btn-secondary btn-sm" title="Enter Marks">Marks</a>
                                        <a href="result_sheet.php?class_id=<?= $c['id'] ?>" class="btn btn-primary btn-sm" title="View Result Sheet">Results</a>
                                        <button type="button" class="btn btn-secondary btn-sm" 
                                                onclick="openEditClassModal(<?= htmlspecialchars(json_encode($c), ENT_QUOTES, 'UTF-8') ?>)">
                                            Edit
                                        </button>
                                        <form method="POST" action="classes.php" style="display: inline;" 
                                              onsubmit="return confirm('Are you sure you want to delete this class?');">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="class_id" value="<?= $c['id'] ?>">
                                            <button type="submit" class="btn btn-danger btn-sm" <?= $c['student_count'] > 0 ? 'disabled title="Cannot delete class with enrolled students"' : 'title="Delete Class"' ?>>&times;</button>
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

<!-- Modal: Add Class -->
<div class="modal" id="addClassModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 style="margin: 0; font-size: 1.15rem;">Add New Class</h3>
            <button class="sidebar-close-btn" data-modal-close style="background:none; border:none; font-size:1.5rem; cursor:pointer;">&times;</button>
        </div>
        <form method="POST" action="classes.php">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="add">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label" for="add_class_name">Class Name *</label>
                    <input type="text" id="add_class_name" name="class_name" class="form-control" 
                           placeholder="e.g. Grade 1 or Class 8" required>
                </div>
                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label" for="add_section">Section / Stream *</label>
                        <input type="text" id="add_section" name="section" class="form-control" value="A" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="add_order_num">Display Order</label>
                        <input type="number" id="add_order_num" name="order_num" class="form-control" value="<?= count($classes) + 1 ?>">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close>Cancel</button>
                <button type="submit" class="btn btn-primary">Create Class</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Edit Class -->
<div class="modal" id="editClassModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 style="margin: 0; font-size: 1.15rem;">Edit Class</h3>
            <button class="sidebar-close-btn" data-modal-close style="background:none; border:none; font-size:1.5rem; cursor:pointer;">&times;</button>
        </div>
        <form method="POST" action="classes.php">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="edit">
            <input type="hidden" id="edit_class_id" name="class_id" value="">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label" for="edit_class_name">Class Name *</label>
                    <input type="text" id="edit_class_name" name="class_name" class="form-control" required>
                </div>
                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label" for="edit_section">Section / Stream *</label>
                        <input type="text" id="edit_section" name="section" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="edit_order_num">Display Order</label>
                        <input type="number" id="edit_order_num" name="order_num" class="form-control">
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
function openEditClassModal(c) {
    document.getElementById('edit_class_id').value = c.id;
    document.getElementById('edit_class_name').value = c.class_name;
    document.getElementById('edit_section').value = c.section;
    document.getElementById('edit_order_num').value = c.order_num;

    const modal = document.getElementById('editClassModal');
    modal.classList.add('active');
    document.body.style.overflow = 'hidden';
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
