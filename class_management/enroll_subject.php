<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/role_check.php';

allow_roles('admin', 'staff', 'student');

$errors = [];
$success = '';
$studentId = trim((string) ($_GET['student_id'] ?? ''));
$hasSubmittedLookup = ($studentId !== '');

if (me()['role'] === 'student') {
    $stmt = $pdo->prepare("
        SELECT student_id
        FROM user_accounts
        WHERE user_id = ? AND role = 'student'
        LIMIT 1
    ");
    $stmt->execute([me()['id']]);
    $studentId = trim((string) $stmt->fetchColumn());
    $hasSubmittedLookup = true;
}

if ($hasSubmittedLookup) {
    if ($studentId === '') {
        $errors[] = 'Student ID is required.';
    } elseif (!preg_match('/^[A-Za-z0-9_-]{1,12}$/', $studentId)) {
        $errors[] = 'Student ID must be 1 to 12 characters using letters, numbers, hyphens, or underscores only.';
    }
}

$student = null;
$subjects = [];

if (!$errors && $studentId !== '') {
    try {
        $stmt = $pdo->prepare("
            SELECT student_id, student_name
            FROM students
            WHERE student_id = ?
            LIMIT 1
        ");
        $stmt->execute([$studentId]);
        $student = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($student) {
            $stmt = $pdo->prepare("
                SELECT DISTINCT
                    sub.subject_id,
                    sub.subject_name,
                    sub.subject_code,
                    c.class_id,
                    c.grade_level,
                    c.section
                FROM student_enrolments e
                JOIN classes c ON c.class_id = e.class_id
                JOIN timetable_schedules t ON t.class_id = c.class_id
                JOIN subjects sub ON sub.subject_id = t.subject_id
                WHERE e.student_id = ?
                ORDER BY sub.subject_name, c.class_id
            ");
            $stmt->execute([$studentId]);
            $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $success = 'Loaded subjects for ' . $student['student_name'] . ' (' . $student['student_id'] . ').';
        } elseif (me()['role'] !== 'student') {
            $errors[] = 'No student found with Student ID "' . $studentId . '".';
        } else {
            $errors[] = 'Student record not found for your account.';
        }
    } catch (PDOException $e) {
        $errors[] = 'Database error: ' . $e->getMessage();
    }
}

$pageTitle = 'Student Subjects';
require __DIR__ . '/../includes/header.php';
?>

<div style="max-width: 850px; margin: 0 auto;">
    <div style="margin-bottom: 24px;">
        <h1 style="margin: 0;">Student Subject Enrolment</h1>
        <p style="margin: 4px 0 0 0;">View scheduled subjects based on class enrolment.</p>
    </div>

    <?php if (!empty($errors)): ?>
        <div role="alert" style="padding: 14px 18px; margin-bottom: 18px; border-radius: 10px; background: rgba(239, 68, 68, 0.14); border: 1px solid #ef4444; color: #fca5a5;">
            <strong>Please fix the following errors:</strong>
            <ul style="margin: 8px 0 0 0; padding-left: 20px;">
                <?php foreach ($errors as $error): ?>
                    <li><?= h($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if ($success !== ''): ?>
        <div role="status" style="padding: 14px 18px; margin-bottom: 18px; border-radius: 10px; background: rgba(16, 185, 129, 0.14); border: 1px solid #10b981; color: #6ee7b7;">
            <?= h($success) ?>
        </div>
    <?php endif; ?>

    <?php if (me()['role'] !== 'student'): ?>
    <section class="panel" style="padding: 24px; margin-bottom: 24px;">
        <form method="get" novalidate>
            <label>Student ID
                <input type="text"
                       name="student_id"
                       maxlength="12"
                       pattern="[A-Za-z0-9_-]{1,12}"
                       placeholder="e.g. STU001"
                       value="<?= h($studentId) ?>"
                       required>
            </label>
            <div style="display: flex; gap: 12px; margin-top: 16px;">
                <button type="submit" style="flex: 1;">View Subjects</button>
                <?php if ($studentId !== ''): ?>
                    <a href="<?= h(url('class_management/enroll_subject.php')) ?>"
                       class="button button-outline"
                       style="flex: 1; text-align: center; display: inline-flex; align-items: center; justify-content: center; text-decoration: none;">
                        Reset
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </section>
    <?php endif; ?>

    <?php if ($student): ?>
        <section class="panel" style="padding: 24px; margin-bottom: 20px;">
            <h2 style="margin-top: 0;"><?= h($student['student_name']) ?> (<?= h($student['student_id']) ?>)</h2>

            <?php if (!empty($subjects)): ?>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Subject Code</th>
                                <th>Subject Name</th>
                                <th>Class ID</th>
                                <th>Grade</th>
                                <th>Section</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($subjects as $subject): ?>
                                <tr>
                                    <td><?= h($subject['subject_code']) ?></td>
                                    <td><?= h($subject['subject_name']) ?></td>
                                    <td><?= h($subject['class_id']) ?></td>
                                    <td><?= h($subject['grade_level']) ?></td>
                                    <td><?= h($subject['section']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p style="margin: 0;">No scheduled subjects found for this student's classes.</p>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <p style="margin-top: 16px;">
        Subject enrolment is determined by class enrolment.
        Administrators can assign students using the
        Class Management page.
    </p>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>