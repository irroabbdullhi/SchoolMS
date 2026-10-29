<?php
/**
 * Orshe Primary School Examination Results Management System
 * Student Registry Management (Admin Only)
 */

require_once __DIR__ . '/config.php';
requireAdminAuth();

$pdo = getDBConnection();
$pageTitle = 'Student Registry';

// Handle POST actions: Add, Edit, Delete
$action = $_POST['action'] ?? '';
$error = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && !empty($action)) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlash('error', 'Security token expired. Please try again.');
        header('Location: students.php');
        exit;
    }

    if ($action === 'add') {
        $admNo = trim($_POST['admission_number'] ?? '');
        $name = trim($_POST['full_name'] ?? '');
        $gender = $_POST['gender'] ?? 'Male';
        $dob = !empty($_POST['dob']) ? $_POST['dob'] : null;
        $classId = (int)($_POST['class_id'] ?? 0);
        $parentName = trim($_POST['parent_name'] ?? '');
        $parentPhone = trim($_POST['parent_phone'] ?? '');
        $address = trim($_POST['address'] ?? '');

        if (empty($admNo) || empty($name) || $classId <= 0) {
            setFlash('error', 'Admission number, full name, and class are required.');
        } else {
            // Check for duplicate admission number
            $chk = $pdo->prepare("SELECT COUNT(*) FROM students WHERE admission_number = ?");
            $chk->execute([$admNo]);
            if ($chk->fetchColumn() > 0) {
                setFlash('error', "Admission number '{$admNo}' is already registered.");
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO students (admission_number, full_name, gender, dob, class_id, parent_name, parent_phone, address, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Active')
                ");
                $stmt->execute([$admNo, $name, $gender, $dob, $classId, $parentName, $parentPhone, $address]);
                setFlash('success', "Student '{$name}' registered successfully.");
            }
        }
        header('Location: students.php' . ($classId > 0 ? '?class_id=' . $classId : ''));
        exit;
    } elseif ($action === 'edit') {
        $id = (int)($_POST['student_id'] ?? 0);
        $name = trim($_POST['full_name'] ?? '');
        $gender = $_POST['gender'] ?? 'Male';
        $dob = !empty($_POST['dob']) ? $_POST['dob'] : null;
        $classId = (int)($_POST['class_id'] ?? 0);
        $parentName = trim($_POST['parent_name'] ?? '');
        $parentPhone = trim($_POST['parent_phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $status = $_POST['status'] ?? 'Active';

        if ($id <= 0 || empty($name) || $classId <= 0) {
            setFlash('error', 'Invalid student details provided.');
        } else {
            $stmt = $pdo->prepare("
                UPDATE students 
                SET full_name = ?, gender = ?, dob = ?, class_id = ?, parent_name = ?, parent_phone = ?, address = ?, status = ?
                WHERE id = ?
            ");
            $stmt->execute([$name, $gender, $dob, $classId, $parentName, $parentPhone, $address, $status, $id]);
            setFlash('success', "Student details updated successfully.");
        }
        header('Location: students.php' . ($classId > 0 ? '?class_id=' . $classId : ''));
        exit;
    } elseif ($action === 'delete') {
        $id = (int)($_POST['student_id'] ?? 0);
        if ($id > 0) {
            $del = $pdo->prepare("DELETE FROM students WHERE id = ?");
            $del->execute([$id]);
            setFlash('success', 'Student record removed successfully.');
        }
        header('Location: students.php');
        exit;
    }
}

// Fetch Classes for dropdown
$classes = $pdo->query("SELECT id, class_name, section FROM classes ORDER BY order_num ASC, id ASC")->fetchAll();

// Class filter
$filterClassId = isset($_GET['class_id']) ? (int)$_GET['class_id'] : 0;

$whereClause = "WHERE 1=1";
$params = [];
if ($filterClassId > 0) {
    $whereClause .= " AND s.class_id = ?";
    $params[] = $filterClassId;
}

$studentsQuery = $pdo->prepare("
    SELECT s.*, c.class_name, c.section
    FROM students s
    JOIN classes c ON s.class_id = c.id
    {$whereClause}
    ORDER BY c.order_num ASC, s.admission_number ASC
");
$studentsQuery->execute($params);
$students = $studentsQuery->fetchAll();

// Auto generate next admission number suggestion
$year = date('Y');
$countAll = (int)$pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
$nextAdmSug = sprintf("OPS-%s-%04d", $year, $countAll + 1);

include __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">
            <svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
            </svg>
            Student Roster
        </h1>
        <div class="page-subtitle">Manage enrolled students across all classes (Sole Administrator Access)</div>
    </div>
    <div class="header-buttons">
        <button type="button" class="btn btn-primary" data-modal-target="addStudentModal">
            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
            </svg>
            Register Student
        </button>
    </div>
</div>

<!-- Class Filter Bar -->
<div class="filter-bar">
    <div class="form-group" style="margin-bottom: 0;">
        <label class="form-label" for="classFilter">Filter by Class:</label>
        <select id="classFilter" class="form-select" onchange="location.href='students.php?class_id=' + this.value;">
            <option value="0">All Classes (<?= count($students) ?> Students)</option>
            <?php foreach ($classes as $c): ?>
                <option value="<?= $c['id'] ?>" <?= $filterClassId == $c['id'] ? 'selected' : '' ?>>
                    <?= e($c['class_name']) ?> (Section <?= e($c['section']) ?>)
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-group" style="margin-bottom: 0;">
        <label class="form-label" for="tableSearchInput">Quick Search:</label>
        <input type="text" id="tableSearchInput" class="form-control" placeholder="Search by student name or roll number...">
    </div>
</div>

<!-- Students Listing Table -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">
            Enrolled Students
        </h2>
        <span class="badge badge-published"><?= count($students) ?> Registered</span>
    </div>
    <div class="card-body" style="padding: 0;">
        <div class="table-responsive">
            <table class="table searchable-table">
                <thead>
                    <tr>
                        <th>Admission No</th>
                        <th>Student Full Name</th>
                        <th>Class</th>
                        <th>Gender</th>
                        <th>Parent / Contact</th>
                        <th>Status</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($students)): ?>
                        <tr>
                            <td colspan="7" style="text-align: center; color: #94a3b8; padding: 2rem;">
                                No students found. Click "Register Student" to add a new student.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($students as $stu): ?>
                            <tr>
                                <td>
                                    <code><?= e($stu['admission_number']) ?></code>
                                </td>
                                <td>
                                    <strong><?= e($stu['full_name']) ?></strong>
                                    <?php if (!empty($stu['dob'])): ?>
                                        <div style="font-size: 0.75rem; color: #64748b;">DOB: <?= e($stu['dob']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge badge-active"><?= e($stu['class_name']) ?> (<?= e($stu['section']) ?>)</span>
                                </td>
                                <td><?= e($stu['gender']) ?></td>
                                <td>
                                    <div><?= e($stu['parent_name'] ?: '-') ?></div>
                                    <small style="color: #64748b;"><?= e($stu['parent_phone'] ?: '') ?></small>
                                </td>
                                <td>
                                    <span class="badge badge-<?= $stu['status'] === 'Active' ? 'pass' : 'draft' ?>">
                                        <?= e($stu['status']) ?>
                                    </span>
                                </td>
                                <td style="text-align: right;">
                                    <div style="display: flex; gap: 0.35rem; justify-content: flex-end;">
                                        <button type="button" class="btn btn-secondary btn-sm" 
                                                onclick="openEditModal(<?= htmlspecialchars(json_encode($stu), ENT_QUOTES, 'UTF-8') ?>)">
                                            Edit
                                        </button>
                                        <form method="POST" action="students.php" style="display: inline;" 
                                              onsubmit="return confirm('Are you sure you want to remove this student? This will delete associated examination marks.');">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="student_id" value="<?= $stu['id'] ?>">
                                            <button type="submit" class="btn btn-danger btn-sm" title="Delete Student">&times;</button>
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

<!-- Modal: Add Student -->
<div class="modal" id="addStudentModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 style="margin: 0; font-size: 1.15rem;">Register New Student</h3>
            <button class="sidebar-close-btn" data-modal-close style="background:none; border:none; font-size:1.5rem; cursor:pointer;">&times;</button>
        </div>
        <form method="POST" action="students.php">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="add">
            <div class="modal-body">
                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label" for="add_admission_number">Admission Number *</label>
                        <input type="text" id="add_admission_number" name="admission_number" class="form-control" 
                               value="<?= e($nextAdmSug) ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="add_class_id">Assigned Class *</label>
                        <select id="add_class_id" name="class_id" class="form-select" required>
                            <option value="">-- Select Class --</option>
                            <?php foreach ($classes as $c): ?>
                                <option value="<?= $c['id'] ?>" <?= $filterClassId == $c['id'] ? 'selected' : '' ?>>
                                    <?= e($c['class_name']) ?> (Section <?= e($c['section']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="add_full_name">Student Full Name *</label>
                    <input type="text" id="add_full_name" name="full_name" class="form-control" 
                           placeholder="First Middle Last" required>
                </div>

                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label" for="add_gender">Gender *</label>
                        <select id="add_gender" name="gender" class="form-select" required>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="add_dob">Date of Birth</label>
                        <input type="date" id="add_dob" name="dob" class="form-control">
                    </div>
                </div>

                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label" for="add_parent_name">Parent / Guardian Name</label>
                        <input type="text" id="add_parent_name" name="parent_name" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="add_parent_phone">Parent Phone</label>
                        <input type="text" id="add_parent_phone" name="parent_phone" class="form-control" placeholder="+252...">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="add_address">Residential Address</label>
                    <input type="text" id="add_address" name="address" class="form-control" placeholder="District, City">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close>Cancel</button>
                <button type="submit" class="btn btn-primary">Save Student</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Edit Student -->
<div class="modal" id="editStudentModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 style="margin: 0; font-size: 1.15rem;">Edit Student Particulars</h3>
            <button class="sidebar-close-btn" data-modal-close style="background:none; border:none; font-size:1.5rem; cursor:pointer;">&times;</button>
        </div>
        <form method="POST" action="students.php">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="edit">
            <input type="hidden" id="edit_student_id" name="student_id" value="">
            <div class="modal-body">
                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label">Admission Number</label>
                        <input type="text" id="edit_admission_number" class="form-control" disabled>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="edit_class_id">Class *</label>
                        <select id="edit_class_id" name="class_id" class="form-select" required>
                            <?php foreach ($classes as $c): ?>
                                <option value="<?= $c['id'] ?>">
                                    <?= e($c['class_name']) ?> (Section <?= e($c['section']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="edit_full_name">Student Full Name *</label>
                    <input type="text" id="edit_full_name" name="full_name" class="form-control" required>
                </div>

                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label" for="edit_gender">Gender *</label>
                        <select id="edit_gender" name="gender" class="form-select" required>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="edit_dob">Date of Birth</label>
                        <input type="date" id="edit_dob" name="dob" class="form-control">
                    </div>
                </div>

                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label" for="edit_parent_name">Parent / Guardian Name</label>
                        <input type="text" id="edit_parent_name" name="parent_name" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="edit_parent_phone">Parent Phone</label>
                        <input type="text" id="edit_parent_phone" name="parent_phone" class="form-control">
                    </div>
                </div>

                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label" for="edit_status">Enrollment Status</label>
                        <select id="edit_status" name="status" class="form-select">
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
                            <option value="Transferred">Transferred</option>
                            <option value="Graduated">Graduated</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="edit_address">Address</label>
                        <input type="text" id="edit_address" name="address" class="form-control">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close>Cancel</button>
                <button type="submit" class="btn btn-primary">Update Student</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditModal(student) {
    document.getElementById('edit_student_id').value = student.id;
    document.getElementById('edit_admission_number').value = student.admission_number;
    document.getElementById('edit_full_name').value = student.full_name;
    document.getElementById('edit_class_id').value = student.class_id;
    document.getElementById('edit_gender').value = student.gender;
    document.getElementById('edit_dob').value = student.dob || '';
    document.getElementById('edit_parent_name').value = student.parent_name || '';
    document.getElementById('edit_parent_phone').value = student.parent_phone || '';
    document.getElementById('edit_status').value = student.status;
    document.getElementById('edit_address').value = student.address || '';

    const modal = document.getElementById('editStudentModal');
    modal.classList.add('active');
    document.body.style.overflow = 'hidden';
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
