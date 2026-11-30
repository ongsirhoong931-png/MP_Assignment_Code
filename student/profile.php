<?php
require_once __DIR__ . '/includes/attendance_module.php';

allow_roles('admin', 'staff', 'student');

$studentId = trim((string) ($_GET['id'] ?? ''));

// 1. Fallback to session/helper student ID if not provided in URL
if ($studentId === '' && function_exists('am_student_id')) {
    $studentId = (string) am_student_id($pdo);
}

// 2. Fallback check: if logged-in user is a student, look up their ID using their user account email/username
if ($studentId === '' && function_exists('am_account')) {
    $account = am_account($pdo);
    // If your accounts table links to students by email or username
    if (!empty($account['email'])) {
        $stmt = $pdo->prepare("SELECT student_id FROM students WHERE email = ? LIMIT 1");
        $stmt->execute([$account['email']]);
        $studentId = (string) ($stmt->fetchColumn() ?: '');
    }
}

// 3. Fallback check: look directly in session variables if available
if ($studentId === '' && isset($_SESSION['student_id'])) {
    $studentId = (string) $_SESSION['student_id'];
}

if ($studentId === '') {
    // Debug helper: uncomment the line below temporarily to see what session data exists
    // echo '<pre>'; print_r($_SESSION); print_r(am_account($pdo)); echo '</pre>'; exit;
    
    am_flash('Student ID is required.', 'error');
    go('index.php');
}

// Fetch student details from the database
$stmt = $pdo->prepare("SELECT * FROM students WHERE student_id = ? LIMIT 1");
$stmt->execute([$studentId]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$student) {
    am_flash('Student not found.', 'error');
    go('index.php');
}

$pageTitle = 'Student Profile - ' . ($student['student_name'] ?? $studentId);
require_once __DIR__ . '/includes/header.php';
?>
<link rel="stylesheet" href="../assets/css/student.css?v=<?= time() ?>">

<div class="stu-profile-page" style="max-width: 800px; margin: 0 auto; padding: 20px;">
    <h1>Student Profile</h1>

    <div class="am-card stu-profile-card" style="margin-top: 20px; padding: 24px;">
        <div style="display: flex; align-items: center; gap: 20px; margin-bottom: 24px;">
            <div class="stu-profile-avatar" style="width: 70px; height: 70px; border-radius: 50%; background: rgba(139, 124, 246, 0.2); display: flex; align-items: center; justify-content: center; font-size: 28px; font-weight: bold; color: var(--primary, #7c5dfa);">
                <?= h(strtoupper(substr($student['student_name'] ?? 'S', 0, 1))) ?>
            </div>
            <div>
                <h2 style="margin: 0 0 4px 0;"><?= h($student['student_name'] ?? 'Student') ?></h2>
                <p style="margin: 0; opacity: 0.75; font-size: 14px;">ID: <?= h($student['student_id']) ?></p>
            </div>
        </div>

        <dl class="lv-detail stu-profile-detail" style="display: grid; grid-template-columns: 180px 1fr; gap: 12px 16px; font-size: 14px;">
            <dt style="font-weight: bold; opacity: 0.85;">Student ID</dt>
            <dd style="margin: 0;"><?= h($student['student_id']) ?></dd>

            <dt style="font-weight: bold; opacity: 0.85;">Full Name</dt>
            <dd style="margin: 0;"><?= h($student['student_name'] ?? '-') ?></dd>

            <dt style="font-weight: bold; opacity: 0.85;">Class</dt>
            <dd style="margin: 0;"><?= h($student['student_class'] ?? '-') ?></dd>

            <dt style="font-weight: bold; opacity: 0.85;">Email / Contact</dt>
            <dd style="margin: 0;"><?= h($student['email'] ?? $student['contact'] ?? '-') ?></dd>
        </dl>
    </div>

    <div style="margin-top: 20px;">
        <a href="javascript:history.back()" class="button button-outline">Back</a>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>