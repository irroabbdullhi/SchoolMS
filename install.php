<?php
/**
 * Orshe Primary School Examination Results Management System
 * Database Installer & Initial Seeder
 */

require_once __DIR__ . '/config.php';

$pdo = getDBConnection();
$messages = [];
$errors = [];

try {
    // 1. Create Admins Table (Strict Single-Admin Architecture)
    $pdo->exec("CREATE TABLE IF NOT EXISTS `admins` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `username` VARCHAR(50) NOT NULL UNIQUE,
        `password_hash` VARCHAR(255) NOT NULL,
        `full_name` VARCHAR(100) NOT NULL,
        `email` VARCHAR(100) NOT NULL,
        `phone` VARCHAR(30) NULL,
        `last_login` DATETIME NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $messages[] = "Admins table initialized.";

    // 2. Create Classes Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `classes` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `class_name` VARCHAR(50) NOT NULL,
        `section` VARCHAR(30) NOT NULL DEFAULT 'A',
        `order_num` INT NOT NULL DEFAULT 0,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY `uk_class_section` (`class_name`, `section`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $messages[] = "Classes table initialized.";

    // 3. Create Subjects Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `subjects` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `subject_name` VARCHAR(100) NOT NULL,
        `subject_code` VARCHAR(20) NOT NULL UNIQUE,
        `max_marks` DECIMAL(5,2) NOT NULL DEFAULT 100.00,
        `pass_marks` DECIMAL(5,2) NOT NULL DEFAULT 50.00,
        `order_num` INT NOT NULL DEFAULT 0,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $messages[] = "Subjects table initialized.";

    // 4. Create Class-Subjects Association Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `class_subjects` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `class_id` INT NOT NULL,
        `subject_id` INT NOT NULL,
        UNIQUE KEY `uk_class_subject` (`class_id`, `subject_id`),
        FOREIGN KEY (`class_id`) REFERENCES `classes`(`id`) ON DELETE CASCADE,
        FOREIGN KEY (`subject_id`) REFERENCES `subjects`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $messages[] = "Class subjects association table initialized.";

    // 5. Create Students Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `students` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `admission_number` VARCHAR(30) NOT NULL UNIQUE,
        `full_name` VARCHAR(120) NOT NULL,
        `gender` ENUM('Male', 'Female') NOT NULL,
        `dob` DATE NULL,
        `class_id` INT NOT NULL,
        `parent_name` VARCHAR(100) NULL,
        `parent_phone` VARCHAR(30) NULL,
        `address` VARCHAR(255) NULL,
        `status` ENUM('Active', 'Inactive', 'Transferred', 'Graduated') NOT NULL DEFAULT 'Active',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`class_id`) REFERENCES `classes`(`id`) ON DELETE RESTRICT
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $messages[] = "Students table initialized.";

    // 6. Create Examinations Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `examinations` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `exam_name` VARCHAR(100) NOT NULL,
        `academic_year` VARCHAR(20) NOT NULL,
        `term` VARCHAR(30) NOT NULL,
        `start_date` DATE NULL,
        `end_date` DATE NULL,
        `status` ENUM('Draft', 'Active', 'Published', 'Archived') NOT NULL DEFAULT 'Draft',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $messages[] = "Examinations table initialized.";

    // 7. Create Marks Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `marks` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `exam_id` INT NOT NULL,
        `class_id` INT NOT NULL,
        `student_id` INT NOT NULL,
        `subject_id` INT NOT NULL,
        `marks_obtained` DECIMAL(5,2) NULL,
        `is_absent` TINYINT(1) NOT NULL DEFAULT 0,
        `remarks` VARCHAR(100) NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY `uk_exam_student_subject` (`exam_id`, `student_id`, `subject_id`),
        FOREIGN KEY (`exam_id`) REFERENCES `examinations`(`id`) ON DELETE CASCADE,
        FOREIGN KEY (`class_id`) REFERENCES `classes`(`id`) ON DELETE CASCADE,
        FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
        FOREIGN KEY (`subject_id`) REFERENCES `subjects`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $messages[] = "Marks table initialized.";

    // 8. Create Calculated Exam Results Summary Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `exam_results` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `exam_id` INT NOT NULL,
        `class_id` INT NOT NULL,
        `student_id` INT NOT NULL,
        `subjects_count` INT NOT NULL DEFAULT 0,
        `total_marks` DECIMAL(7,2) NOT NULL DEFAULT 0.00,
        `max_possible_marks` DECIMAL(7,2) NOT NULL DEFAULT 0.00,
        `average_percentage` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
        `grade` VARCHAR(5) NOT NULL DEFAULT 'E',
        `grade_points` DECIMAL(4,2) NOT NULL DEFAULT 0.00,
        `rank_position` INT NOT NULL DEFAULT 0,
        `status` ENUM('Pass', 'Fail', 'Incomplete') NOT NULL DEFAULT 'Fail',
        `remarks` VARCHAR(255) NULL,
        `calculated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY `uk_exam_student_result` (`exam_id`, `student_id`),
        FOREIGN KEY (`exam_id`) REFERENCES `examinations`(`id`) ON DELETE CASCADE,
        FOREIGN KEY (`class_id`) REFERENCES `classes`(`id`) ON DELETE CASCADE,
        FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $messages[] = "Exam results table initialized.";

    // 9. Create Settings Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `settings` (
        `setting_key` VARCHAR(50) PRIMARY KEY,
        `setting_value` TEXT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $messages[] = "Settings table initialized.";

    // Default Settings Seed
    $defaultSettings = [
        'school_name' => 'ORSHE PRIMARY SCHOOL',
        'school_tagline' => 'Excellence in Education, Character and Discipline',
        'school_address' => 'KM4 District, Mogadishu, Somalia',
        'school_phone' => '+252 61 5000123 / +252 61 5000456',
        'school_email' => 'info@orsheprimary.edu.so',
        'academic_year' => '2026-2027',
        'current_term' => 'Term 1',
        'pass_percentage' => '50.0',
        'distinction_percentage' => '80.0',
        'credit_percentage' => '65.0'
    ];
    $stmtSetting = $pdo->prepare("INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `setting_key` = `setting_key`");
    foreach ($defaultSettings as $k => $v) {
        $stmtSetting->execute([$k, $v]);
    }

    // 10. Seed Single Administrator Account if none exists
    $adminCount = $pdo->query("SELECT COUNT(*) FROM `admins`")->fetchColumn();
    if ($adminCount == 0) {
        // Create the sole school administrator
        $defaultUser = 'admin';
        // Securely hash default initial password
        $defaultPassHash = password_hash('Admin@Orshe2026!', PASSWORD_DEFAULT);
        $adminStmt = $pdo->prepare("INSERT INTO `admins` (`username`, `password_hash`, `full_name`, `email`, `phone`) VALUES (?, ?, ?, ?, ?)");
        $adminStmt->execute([
            $defaultUser,
            $defaultPassHash,
            'Chief Administrator',
            'admin@orsheprimary.edu.so',
            '+252 61 5000123'
        ]);
        $messages[] = "Default single administrator account created (Username: <strong>admin</strong> / Initial Password: <strong>Admin@Orshe2026!</strong>).";
    }

    // 11. Seed Standard Primary Classes (Grade 1 to Grade 8)
    $classesCount = $pdo->query("SELECT COUNT(*) FROM `classes`")->fetchColumn();
    if ($classesCount == 0) {
        $classesSeed = [
            ['Grade 1', 'A', 1],
            ['Grade 2', 'A', 2],
            ['Grade 3', 'A', 3],
            ['Grade 4', 'A', 4],
            ['Grade 5', 'A', 5],
            ['Grade 6', 'A', 6],
            ['Grade 7', 'A', 7],
            ['Grade 8', 'A', 8],
        ];
        $classStmt = $pdo->prepare("INSERT INTO `classes` (`class_name`, `section`, `order_num`) VALUES (?, ?, ?)");
        foreach ($classesSeed as $c) {
            $classStmt->execute($c);
        }
        $messages[] = "Standard primary school classes (Grade 1 - 8) seeded.";
    }

    // 12. Seed Standard Primary Curriculum Subjects
    $subjectsCount = $pdo->query("SELECT COUNT(*) FROM `subjects`")->fetchColumn();
    if ($subjectsCount == 0) {
        $subjectsSeed = [
            ['Somali Language', 'SOM', 100.00, 50.00, 1],
            ['Arabic Language', 'ARB', 100.00, 50.00, 2],
            ['Islamic Studies', 'ISL', 100.00, 50.00, 3],
            ['Mathematics', 'MATH', 100.00, 50.00, 4],
            ['English Language', 'ENG', 100.00, 50.00, 5],
            ['Science & Tech', 'SCI', 100.00, 50.00, 6],
            ['Social Studies', 'SOC', 100.00, 50.00, 7],
        ];
        $subStmt = $pdo->prepare("INSERT INTO `subjects` (`subject_name`, `subject_code`, `max_marks`, `pass_marks`, `order_num`) VALUES (?, ?, ?, ?, ?)");
        foreach ($subjectsSeed as $s) {
            $subStmt->execute($s);
        }
        $messages[] = "Standard curriculum subjects seeded.";
    }

    // 13. Map All Subjects to All Classes
    $classSubCount = $pdo->query("SELECT COUNT(*) FROM `class_subjects`")->fetchColumn();
    if ($classSubCount == 0) {
        $classes = $pdo->query("SELECT id FROM `classes`")->fetchAll(PDO::FETCH_COLUMN);
        $subjects = $pdo->query("SELECT id FROM `subjects`")->fetchAll(PDO::FETCH_COLUMN);
        $mapStmt = $pdo->prepare("INSERT IGNORE INTO `class_subjects` (`class_id`, `subject_id`) VALUES (?, ?)");
        foreach ($classes as $cId) {
            foreach ($subjects as $sId) {
                $mapStmt->execute([$cId, $sId]);
            }
        }
        $messages[] = "Subjects linked to all classes.";
    }

    // 14. Seed Active Examination
    $examCount = $pdo->query("SELECT COUNT(*) FROM `examinations`")->fetchColumn();
    if ($examCount == 0) {
        $examStmt = $pdo->prepare("INSERT INTO `examinations` (`exam_name`, `academic_year`, `term`, `start_date`, `end_date`, `status`) VALUES (?, ?, ?, ?, ?, ?)");
        $examStmt->execute([
            'Term 1 Examination 2026-2027',
            '2026-2027',
            'Term 1',
            '2026-10-15',
            '2026-10-25',
            'Active'
        ]);
        $messages[] = "Term 1 Examination 2026-2027 created as Active examination.";
    }

    // 15. Seed Realistic Students for Grade 8A and Grade 6A if none exist
    $studentCount = $pdo->query("SELECT COUNT(*) FROM `students`")->fetchColumn();
    if ($studentCount == 0) {
        $grade8Id = $pdo->query("SELECT id FROM `classes` WHERE `class_name` = 'Grade 8' LIMIT 1")->fetchColumn();
        $grade6Id = $pdo->query("SELECT id FROM `classes` WHERE `class_name` = 'Grade 6' LIMIT 1")->fetchColumn();

        $studentsData = [
            // Grade 8A Students
            ['OPS-2026-0801', 'Mohamed Abdullahi Hassan', 'Male', '2012-03-14', $grade8Id, 'Abdullahi Hassan', '+252 61 5111001'],
            ['OPS-2026-0802', 'Amina Omar Shire', 'Female', '2012-07-22', $grade8Id, 'Omar Shire', '+252 61 5111002'],
            ['OPS-2026-0803', 'Hassan Ali Warsame', 'Male', '2011-11-05', $grade8Id, 'Ali Warsame', '+252 61 5111003'],
            ['OPS-2026-0804', 'Faduma Jama Guled', 'Female', '2012-01-18', $grade8Id, 'Jama Guled', '+252 61 5111004'],
            ['OPS-2026-0805', 'Abdirahman Farah Nur', 'Male', '2012-05-30', $grade8Id, 'Farah Nur', '+252 61 5111005'],
            ['OPS-2026-0806', 'Halima Yusuf Ahmed', 'Female', '2012-09-12', $grade8Id, 'Yusuf Ahmed', '+252 61 5111006'],
            ['OPS-2026-0807', 'Zakaria Muse Duale', 'Male', '2011-08-25', $grade8Id, 'Muse Duale', '+252 61 5111007'],
            ['OPS-2026-0808', 'Sumaya Mohamed Rage', 'Female', '2012-04-10', $grade8Id, 'Mohamed Rage', '+252 61 5111008'],
            ['OPS-2026-0809', 'Khadar Said Osman', 'Male', '2012-02-14', $grade8Id, 'Said Osman', '+252 61 5111009'],
            ['OPS-2026-0810', 'Safia Ibrahim Adan', 'Female', '2012-06-29', $grade8Id, 'Ibrahim Adan', '+252 61 5111010'],

            // Grade 6A Students
            ['OPS-2026-0601', 'Bilal Ahmed Mire', 'Male', '2014-02-11', $grade6Id, 'Ahmed Mire', '+252 61 5222001'],
            ['OPS-2026-0602', 'Naima Dahir Gelle', 'Female', '2014-05-19', $grade6Id, 'Dahir Gelle', '+252 61 5222002'],
            ['OPS-2026-0603', 'Abshir Roble Ali', 'Male', '2014-08-03', $grade6Id, 'Roble Ali', '+252 61 5222003'],
            ['OPS-2026-0604', 'Maryan Ismail Jama', 'Female', '2014-10-15', $grade6Id, 'Ismail Jama', '+252 61 5222004'],
            ['OPS-2026-0605', 'Yahye Hassan Shire', 'Male', '2014-01-28', $grade6Id, 'Hassan Shire', '+252 61 5222005'],
        ];

        $stuStmt = $pdo->prepare("INSERT INTO `students` (`admission_number`, `full_name`, `gender`, `dob`, `class_id`, `parent_name`, `parent_phone`) VALUES (?, ?, ?, ?, ?, ?, ?)");
        foreach ($studentsData as $st) {
            $stuStmt->execute($st);
        }
        $messages[] = "Sample student roster (Grade 8A & Grade 6A) registered.";
    }

    // 16. Seed Sample Marks for Grade 8A students to demonstrate full results tabulation & ranking
    $marksCount = $pdo->query("SELECT COUNT(*) FROM `marks`")->fetchColumn();
    if ($marksCount == 0) {
        $examId = $pdo->query("SELECT id FROM `examinations` LIMIT 1")->fetchColumn();
        $grade8Id = $pdo->query("SELECT id FROM `classes` WHERE `class_name` = 'Grade 8' LIMIT 1")->fetchColumn();
        $g8Students = $pdo->query("SELECT id FROM `students` WHERE `class_id` = $grade8Id ORDER BY id ASC")->fetchAll(PDO::FETCH_COLUMN);
        $allSubjects = $pdo->query("SELECT id FROM `subjects` ORDER BY order_num ASC")->fetchAll(PDO::FETCH_COLUMN);

        // Predefined realistic mark distribution per student across 7 subjects: SOM, ARB, ISL, MATH, ENG, SCI, SOC
        $scoreSets = [
            [94, 91, 98, 95, 89, 93, 90], // Student 1 (Top performer)
            [88, 86, 92, 85, 91, 87, 89], // Student 2 (High performer)
            [82, 79, 85, 76, 80, 84, 81], // Student 3
            [75, 78, 80, 72, 74, 77, 76], // Student 4
            [70, 72, 75, 68, 71, 69, 73], // Student 5
            [65, 68, 70, 62, 66, 64, 67], // Student 6
            [58, 62, 65, 55, 60, 57, 59], // Student 7
            [52, 55, 58, 48, 54, 51, 53], // Student 8 (Borderline)
            [44, 48, 52, 41, 46, 45, 47], // Student 9 (Weak pass/fail)
            [38, 42, 45, 35, 40, 37, 39], // Student 10 (Fail)
        ];

        $markInsert = $pdo->prepare("INSERT INTO `marks` (`exam_id`, `class_id`, `student_id`, `subject_id`, `marks_obtained`, `is_absent`) VALUES (?, ?, ?, ?, ?, 0)");

        foreach ($g8Students as $index => $studentId) {
            $studentScores = $scoreSets[$index] ?? [70, 70, 70, 70, 70, 70, 70];
            foreach ($allSubjects as $subIdx => $subjectId) {
                $score = $studentScores[$subIdx] ?? 70;
                $markInsert->execute([$examId, $grade8Id, $studentId, $subjectId, $score]);
            }
        }
        $messages[] = "Sample marks entered for Grade 8A students across all 7 subjects.";

        // Calculate rankings immediately for this exam and class
        require_once __DIR__ . '/calculate_results.php';
        if (function_exists('recalculateClassRankings')) {
            recalculateClassRankings((int)$examId, (int)$grade8Id);
            $messages[] = "Calculated rankings, totals, grades and positions for Grade 8A.";
        }
    }

} catch (Exception $e) {
    $errors[] = $e->getMessage();
}

// If invoked from CLI, output messages and exit
if (php_sapi_name() === 'cli') {
    echo "=== Orshe Primary School System Database Setup ===\n";
    foreach ($messages as $msg) {
        echo "[SUCCESS] " . strip_tags($msg) . "\n";
    }
    foreach ($errors as $err) {
        echo "[ERROR] " . strip_tags($err) . "\n";
    }
    echo "===================================================\n";
    exit(empty($errors) ? 0 : 1);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Setup - Orshe Primary School</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #f1f5f9; color: #1e293b; padding: 2rem 1rem; margin: 0; }
        .setup-card { max-width: 650px; margin: 0 auto; background: #fff; padding: 2rem; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.08); }
        h1 { color: #1e3a8a; margin-top: 0; font-size: 1.5rem; display: flex; align-items: center; gap: 0.5rem; }
        .alert-success { background: #ecfdf5; border-left: 4px solid #10b981; color: #065f46; padding: 0.75rem 1rem; margin-bottom: 0.75rem; border-radius: 4px; font-size: 0.9rem; }
        .alert-error { background: #fef2f2; border-left: 4px solid #ef4444; color: #991b1b; padding: 0.75rem 1rem; margin-bottom: 0.75rem; border-radius: 4px; font-size: 0.9rem; }
        .btn { display: inline-block; background: #1e3a8a; color: white; padding: 0.75rem 1.5rem; border-radius: 6px; text-decoration: none; font-weight: 600; margin-top: 1rem; }
        .btn:hover { background: #1d4ed8; }
        .creds-box { background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 8px; padding: 1rem; margin: 1.5rem 0; font-size: 0.95rem; }
    </style>
</head>
<body>
    <div class="setup-card">
        <h1>Orshe Primary School System Setup</h1>
        <p>Database initialization and system configuration status:</p>

        <?php foreach ($messages as $msg): ?>
            <div class="alert-success"><?= $msg ?></div>
        <?php endforeach; ?>

        <?php foreach ($errors as $err): ?>
            <div class="alert-error"><?= htmlspecialchars($err) ?></div>
        <?php endforeach; ?>

        <div class="creds-box">
            <strong>Administrator Access Credentials:</strong><br>
            Username: <code>admin</code><br>
            Password: <code>Admin@Orshe2026!</code><br>
            <small style="color: #64748b; display: block; margin-top: 0.5rem;">
                * Strictly single administrator. You can change your password immediately after logging in from your Profile settings.
            </small>
        </div>

        <a href="login.php" class="btn">Proceed to Administrator Login &rarr;</a>
    </div>
</body>
</html>
