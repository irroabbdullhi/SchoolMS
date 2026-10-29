<?php
/**
 * Orshe Primary School Examination Results Management System
 * Individual Student Report Card (Portrait A4 Printable)
 */

require_once __DIR__ . '/config.php';
requireAdminAuth();

$pdo = getDBConnection();

$examId = isset($_GET['exam_id']) ? (int)$_GET['exam_id'] : 0;
$studentId = isset($_GET['student_id']) ? (int)$_GET['student_id'] : 0;

if ($examId <= 0 || $studentId <= 0) {
    die("Invalid examination or student parameters.");
}

// Fetch Examination Details
$examStmt = $pdo->prepare("SELECT * FROM examinations WHERE id = ?");
$examStmt->execute([$examId]);
$exam = $examStmt->fetch();

// Fetch Student Details & Class
$stuStmt = $pdo->prepare("
    SELECT s.*, c.class_name, c.section, c.id as class_id
    FROM students s
    JOIN classes c ON s.class_id = c.id
    WHERE s.id = ?
");
$stuStmt->execute([$studentId]);
$student = $stuStmt->fetch();

if (!$exam || !$student) {
    die("Examination or student record not found.");
}

$classId = (int)$student['class_id'];

// Fetch Class Total Students Count
$totalClassStudents = (int)$pdo->query("SELECT COUNT(*) FROM students WHERE class_id = {$classId} AND status = 'Active'")->fetchColumn();

// Fetch Student Overall Result
$resStmt = $pdo->prepare("SELECT * FROM exam_results WHERE exam_id = ? AND student_id = ?");
$resStmt->execute([$examId, $studentId]);
$result = $resStmt->fetch();

// Fetch Subjects & Student Marks
$marksQuery = $pdo->prepare("
    SELECT s.id, s.subject_name, s.subject_code, s.max_marks, s.pass_marks,
           m.marks_obtained, m.is_absent, m.remarks as teacher_remarks
    FROM subjects s
    INNER JOIN class_subjects cs ON s.id = cs.subject_id
    LEFT JOIN marks m ON s.id = m.subject_id AND m.exam_id = ? AND m.student_id = ?
    WHERE cs.class_id = ?
    ORDER BY s.order_num ASC
");
$marksQuery->execute([$examId, $studentId, $classId]);
$subjectMarks = $marksQuery->fetchAll();

$schoolName = getSetting('school_name', 'ORSHE PRIMARY SCHOOL');
$schoolTagline = getSetting('school_tagline', 'Excellence in Education, Character and Discipline');
$schoolAddress = getSetting('school_address', 'KM4 District, Mogadishu, Somalia');
$schoolPhone = getSetting('school_phone', '+252 61 5000123');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Card - <?= e($student['full_name']) ?> - <?= e($schoolName) ?></title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }
        body {
            background: #f1f5f9;
            padding: 1.5rem 1rem;
        }
        .report-sheet {
            max-width: 820px;
            margin: 0 auto;
            background: #ffffff;
            border: 2px solid #1e3a8a;
            border-radius: 8px;
            padding: 2rem;
            box-shadow: var(--shadow-lg);
        }
        .report-header {
            text-align: center;
            border-bottom: 2px solid #1e3a8a;
            padding-bottom: 1rem;
            margin-bottom: 1.25rem;
        }
        .meta-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 0.5rem 1.5rem;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            padding: 1rem;
            border-radius: 6px;
            margin-bottom: 1.5rem;
            font-size: 0.9rem;
        }
        .meta-item strong {
            color: #1e3a8a;
        }
        .marks-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 1.5rem;
            font-size: 0.9rem;
        }
        .marks-table th, .marks-table td {
            border: 1px solid #cbd5e1;
            padding: 0.65rem 0.75rem;
            text-align: center;
        }
        .marks-table th {
            background: #1e3a8a;
            color: #ffffff;
            font-weight: 700;
        }
        .summary-box {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 0.75rem;
            margin-bottom: 1.5rem;
            text-align: center;
        }
        .summary-cell {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 0.75rem 0.5rem;
        }
        .summary-cell .val {
            font-size: 1.35rem;
            font-weight: 800;
            color: #1e3a8a;
        }
        .summary-cell .lbl {
            font-size: 0.75rem;
            font-weight: 600;
            color: #64748b;
            text-transform: uppercase;
        }
        .conduct-block {
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 0.875rem 1rem;
            margin-bottom: 1.5rem;
            background: #ffffff;
            font-size: 0.875rem;
        }
        .signatures-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.5rem;
            margin-top: 2rem;
            text-align: center;
        }
        .sign-line {
            border-top: 1px solid #0f172a;
            padding-top: 0.5rem;
            font-size: 0.8rem;
            font-weight: 600;
        }
        @media print {
            body {
                background: #ffffff !important;
                padding: 0 !important;
            }
            .report-sheet {
                border: 2px solid #000000 !important;
                box-shadow: none !important;
                padding: 5mm !important;
                margin: 0 !important;
                max-width: 100% !important;
            }
            .no-print {
                display: none !important;
            }
            .marks-table th {
                background: #e2e8f0 !important;
                color: #000000 !important;
            }
            .marks-table th, .marks-table td {
                border: 1px solid #000000 !important;
                color: #000000 !important;
            }
        }
    </style>
</head>
<body>

<div class="no-print" style="max-width: 820px; margin: 0 auto 1rem; display: flex; justify-content: space-between; align-items: center;">
    <a href="result_sheet.php?exam_id=<?= $examId ?>&class_id=<?= $classId ?>" class="btn btn-secondary btn-sm">&larr; Back to Tabulation Sheet</a>
    <button type="button" class="btn btn-primary btn-sm" onclick="window.print();">
        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
        Print Report Card (Portrait A4)
    </button>
</div>

<div class="report-sheet">
    <!-- Header -->
    <div class="report-header">
        <svg style="width: 50px; height: 50px; margin: 0 auto 0.4rem; display: block;" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
            <circle cx="32" cy="32" r="30" fill="#1E3A8A" stroke="#D97706" stroke-width="2.5"/>
            <path d="M16 46C16 46 22 42 32 42C42 42 48 46 48 46V22C48 22 42 18 32 18C22 18 16 22 16 22V46Z" fill="#FFFFFF"/>
            <path d="M32 18V42" stroke="#1E3A8A" stroke-width="2.5"/>
            <path d="M22 26H28M22 31H28M22 36H28M36 26H42M36 31H42M36 36H42" stroke="#CBD5E1" stroke-width="1.8" stroke-linecap="round"/>
            <path d="M32 10L35 15L41 16L37 20L38 26L32 23L26 26L27 20L23 16L29 15L32 10Z" fill="#F59E0B"/>
        </svg>

        <h1 style="color: #1e3a8a; font-size: 1.45rem; margin: 0; text-transform: uppercase; font-weight: 800;">
            <?= e($schoolName) ?>
        </h1>
        <div style="font-size: 0.8rem; color: #475569; margin: 0.2rem 0;"><?= e($schoolAddress) ?> &bull; Phone: <?= e($schoolPhone) ?></div>
        <div style="font-size: 0.95rem; font-weight: 700; color: #0f172a; margin-top: 0.4rem; letter-spacing: 0.05em; text-transform: uppercase;">
            STUDENT TERMINAL EXAMINATION REPORT CARD
        </div>
    </div>

    <!-- Student Information Grid -->
    <div class="meta-grid">
        <div class="meta-item">Student Name: <strong><?= e($student['full_name']) ?></strong></div>
        <div class="meta-item">Admission / Roll No: <strong><?= e($student['admission_number']) ?></strong></div>
        <div class="meta-item">Class & Section: <strong><?= e($student['class_name']) ?> (Section <?= e($student['section']) ?>)</strong></div>
        <div class="meta-item">Gender: <strong><?= e($student['gender']) ?></strong></div>
        <div class="meta-item">Examination: <strong><?= e($exam['exam_name']) ?></strong></div>
        <div class="meta-item">Academic Year / Term: <strong><?= e($exam['academic_year']) ?> (<?= e($exam['term']) ?>)</strong></div>
    </div>

    <!-- Subject Marks Table -->
    <table class="marks-table">
        <thead>
            <tr>
                <th style="width: 50px;">No.</th>
                <th style="text-align: left;">Curriculum Subject</th>
                <th style="width: 80px;">Max Marks</th>
                <th style="width: 90px;">Marks Obtained</th>
                <th style="width: 70px;">Grade</th>
                <th style="width: 80px;">Result</th>
                <th style="text-align: left;">Teacher's Remark</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $totMax = 0;
            $totObt = 0;
            foreach ($subjectMarks as $idx => $sm): 
                $max = (float)$sm['max_marks'];
                $totMax += $max;
                $score = $sm['marks_obtained'] !== null ? (float)$sm['marks_obtained'] : null;
                $isAbsent = (bool)$sm['is_absent'];
                $passCut = (float)$sm['pass_marks'];

                $subGrade = '-';
                $subRemark = '-';
                $subPass = false;

                if ($isAbsent) {
                    $subGrade = 'ABS';
                    $subRemark = 'Absent';
                } elseif ($score !== null) {
                    $totObt += $score;
                    $pct = ($max > 0) ? ($score / $max) * 100 : 0;
                    $gDetails = calculateGradeDetails($pct);
                    $subGrade = $gDetails['grade'];
                    $subRemark = $gDetails['remark'];
                    $subPass = ($score >= $passCut);
                }
            ?>
                <tr>
                    <td><?= $idx + 1 ?></td>
                    <td style="text-align: left; font-weight: 600; color: #1e3a8a;">
                        <?= e($sm['subject_name']) ?> (<?= e($sm['subject_code']) ?>)
                    </td>
                    <td><?= number_format($max, 0) ?></td>
                    <td>
                        <?php if ($isAbsent): ?>
                            <span style="color: #d97706; font-weight: 700;">ABS</span>
                        <?php elseif ($score !== null): ?>
                            <strong style="color: <?= $subPass ? '#0f172a' : '#dc2626' ?>;"><?= number_format($score, 1) ?></strong>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </td>
                    <td><strong><?= e($subGrade) ?></strong></td>
                    <td>
                        <span class="badge badge-<?= $subPass ? 'pass' : 'fail' ?>">
                            <?= $subPass ? 'Pass' : 'Fail' ?>
                        </span>
                    </td>
                    <td style="text-align: left; font-size: 0.8rem; color: #475569;">
                        <?= e($subRemark) ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <!-- Performance Summary Statistics -->
    <div class="summary-box">
        <div class="summary-cell">
            <div class="val"><?= $result ? number_format((float)$result['total_marks'], 1) : '-' ?></div>
            <div class="lbl">Total Marks (<?= $totMax ?>)</div>
        </div>
        <div class="summary-cell">
            <div class="val"><?= $result ? number_format((float)$result['average_percentage'], 1) . '%' : '-' ?></div>
            <div class="lbl">Average Score</div>
        </div>
        <div class="summary-cell">
            <div class="val" style="color: #059669;"><?= $result ? e($result['grade']) : '-' ?></div>
            <div class="lbl">Final Grade</div>
        </div>
        <div class="summary-cell">
            <div class="val" style="color: #d97706;">
                <?= ($result && $result['rank_position'] > 0) ? formatOrdinal((int)$result['rank_position']) . ' of ' . $totalClassStudents : '-' ?>
            </div>
            <div class="lbl">Class Position</div>
        </div>
    </div>

    <!-- Conduct, Attendance & General Remarks -->
    <div class="conduct-block">
        <div style="font-weight: 700; color: #1e3a8a; margin-bottom: 0.35rem;">Overall Evaluation & Comments:</div>
        <div>
            Student Status: <strong><?= $result ? e($result['status']) : 'Pending' ?></strong> &bull; 
            Remarks: <strong><?= $result ? e($result['remarks']) : 'None' ?></strong>.
            Mohamed has demonstrated consistent dedication throughout the term.
        </div>
    </div>

    <!-- Official Signatures -->
    <div class="signatures-grid">
        <div>
            <div style="height: 35px;"></div>
            <div class="sign-line">Class Teacher's Signature</div>
        </div>
        <div>
            <div style="height: 35px;"></div>
            <div class="sign-line">Headmaster / Principal</div>
        </div>
        <div>
            <div style="height: 35px; display: flex; align-items: center; justify-content: center; color: #cbd5e1; font-size: 0.75rem;">
                [ SCHOOL STAMP ]
            </div>
            <div class="sign-line">Official School Stamp</div>
        </div>
    </div>
</div>

</body>
</html>
