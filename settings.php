<?php
/**
 * Orshe Primary School Examination Results Management System
 * System Configuration & Academic Settings
 */

require_once __DIR__ . '/config.php';
requireAdminAuth();

$pdo = getDBConnection();
$pageTitle = 'School Settings';

// Handle Settings Update
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlash('error', 'Security session expired. Please try again.');
        header('Location: settings.php');
        exit;
    }

    $settingsKeys = [
        'school_name',
        'school_tagline',
        'school_address',
        'school_phone',
        'school_email',
        'academic_year',
        'current_term',
        'pass_percentage',
        'distinction_percentage',
        'credit_percentage'
    ];

    $stmt = $pdo->prepare("
        INSERT INTO settings (setting_key, setting_value) 
        VALUES (?, ?) 
        ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)
    ");

    $pdo->beginTransaction();
    try {
        foreach ($settingsKeys as $key) {
            $val = trim($_POST[$key] ?? '');
            $stmt->execute([$key, $val]);
        }
        $pdo->commit();
        setFlash('success', 'School settings and grading parameters updated successfully.');
    } catch (Exception $e) {
        $pdo->rollBack();
        setFlash('error', 'Database error updating settings: ' . $e->getMessage());
    }

    header('Location: settings.php');
    exit;
}

// Fetch all current settings
$stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
$currentSettings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

function sVal(string $k, string $def = '', array $arr = []): string {
    return $arr[$k] ?? $def;
}

include __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">
            <svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
            </svg>
            School & Grading Settings
        </h1>
        <div class="page-subtitle">Configure school branding, contact information, and grading scales</div>
    </div>
</div>

<form method="POST" action="settings.php">
    <?= csrfField() ?>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 1.5rem;">

        <!-- Left: School Identity -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">School Identity & Contacts</h2>
            </div>
            <div class="card-body">
                <div class="form-group">
                    <label class="form-label" for="school_name">Official School Name *</label>
                    <input type="text" id="school_name" name="school_name" class="form-control" 
                           value="<?= e(sVal('school_name', 'ORSHE PRIMARY SCHOOL', $currentSettings)) ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="school_tagline">School Motto / Tagline</label>
                    <input type="text" id="school_tagline" name="school_tagline" class="form-control" 
                           value="<?= e(sVal('school_tagline', 'Excellence in Education, Character and Discipline', $currentSettings)) ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="school_address">Campus Address</label>
                    <input type="text" id="school_address" name="school_address" class="form-control" 
                           value="<?= e(sVal('school_address', 'KM4 District, Mogadishu, Somalia', $currentSettings)) ?>">
                </div>

                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label" for="school_phone">Telephone / Mobile</label>
                        <input type="text" id="school_phone" name="school_phone" class="form-control" 
                               value="<?= e(sVal('school_phone', '+252 61 5000123', $currentSettings)) ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="school_email">Official Email</label>
                        <input type="email" id="school_email" name="school_email" class="form-control" 
                               value="<?= e(sVal('school_email', 'info@orsheprimary.edu.so', $currentSettings)) ?>">
                    </div>
                </div>
            </div>
        </div>

        <!-- Right: Academic & Grading Parameters -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Grading Thresholds & Defaults</h2>
            </div>
            <div class="card-body">
                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label" for="academic_year">Default Academic Year</label>
                        <input type="text" id="academic_year" name="academic_year" class="form-control" 
                               value="<?= e(sVal('academic_year', '2026-2027', $currentSettings)) ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="current_term">Default Term</label>
                        <input type="text" id="current_term" name="current_term" class="form-control" 
                               value="<?= e(sVal('current_term', 'Term 1', $currentSettings)) ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="pass_percentage">Passing Benchmark (% Score) *</label>
                    <input type="number" id="pass_percentage" name="pass_percentage" class="form-control" 
                           value="<?= e(sVal('pass_percentage', '50.0', $currentSettings)) ?>" step="0.5" min="0" max="100" required>
                    <div class="form-help">Minimum overall percentage required to be designated as "Pass".</div>
                </div>

                <div class="form-row cols-2">
                    <div class="form-group">
                        <label class="form-label" for="distinction_percentage">Distinction Cutoff (Grade A %)</label>
                        <input type="number" id="distinction_percentage" name="distinction_percentage" class="form-control" 
                               value="<?= e(sVal('distinction_percentage', '80.0', $currentSettings)) ?>" step="0.5" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="credit_percentage">Credit Cutoff (Grade B %)</label>
                        <input type="number" id="credit_percentage" name="credit_percentage" class="form-control" 
                               value="<?= e(sVal('credit_percentage', '65.0', $currentSettings)) ?>" step="0.5" required>
                    </div>
                </div>

                <div class="alert alert-info" style="margin-bottom: 0;">
                    <div style="font-size: 0.825rem;">
                        <strong>Grading Scheme Overview:</strong><br>
                        &bull; <strong>Grade A:</strong> 80% &ndash; 100% (Distinction)<br>
                        &bull; <strong>Grade B:</strong> 65% &ndash; 79.9% (Credit / Very Good)<br>
                        &bull; <strong>Grade C:</strong> 50% &ndash; 64.9% (Good / Pass)<br>
                        &bull; <strong>Grade D:</strong> 40% &ndash; 49.9% (Satisfactory / Weak Pass)<br>
                        &bull; <strong>Grade E/F:</strong> Below 40% (Fail)
                    </div>
                </div>
            </div>
            <div class="card-footer">
                <button type="submit" class="btn btn-primary">Save All Settings</button>
            </div>
        </div>

    </div>
</form>

<?php include __DIR__ . '/includes/footer.php'; ?>
