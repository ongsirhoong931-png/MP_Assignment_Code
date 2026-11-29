<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/role_check.php';
require_once __DIR__ . '/../includes/attendance_module.php';

allow_roles('admin', 'staff', 'student');

$role = logged_in() ? (string) (me()['role'] ?? '') : '';
$id = trim($_GET['id'] ?? '');

if ($id === '') {
    http_response_code(400);
    exit('Class ID is required.');
}

// Resolve student ID for student accounts
$studentId = '';
if ($role === 'student') {
    if (function_exists('am_student_id')) {
        $studentId = (string) am_student_id($pdo);
    }
    if ($studentId === '' && isset(me()['student_id'])) {
        $studentId = (string) me()['student_id'];
    }
    if ($studentId === '') {
        $userId = me()['user_id'] ?? me()['id'] ?? '';
        if ($userId !== '') {
            $stmtStudent = $pdo->prepare("SELECT student_id FROM user_accounts WHERE user_id = ? LIMIT 1");
            $stmtStudent->execute([$userId]);
            $studentId = (string) ($stmtStudent->fetchColumn() ?: '');
        }
    }

    if ($studentId === '') {
        http_response_code(403);
        exit('Access denied.');
    }

    $stmtEnrol = $pdo->prepare("
        SELECT 1
        FROM student_enrolments
        WHERE class_id = ?
          AND student_id = ?
        LIMIT 1
    ");
    $stmtEnrol->execute([$id, $studentId]);
    if (!$stmtEnrol->fetchColumn()) {
        http_response_code(403);
        exit('Access denied.');
    }
} elseif (!am_is_admin() && !am_can_manage_class($pdo, $id)) {
    // Security check: ensure staff cannot manually view unassigned classes via URL
    http_response_code(403);
    exit('Access denied.');
}

$stmt = $pdo->prepare("
    SELECT c.*, s.staff_name
    FROM classes c
    LEFT JOIN staff s ON s.staff_id = c.class_teacher_id
    WHERE c.class_id = ?
");
$stmt->execute([$id]);
$class = $stmt->fetch();

if (!$class) {
    http_response_code(404);
    exit('Class not found.');
}

$students = [];
if ($role !== 'student') {
    $stmt = $pdo->prepare("
        SELECT s.student_id, s.student_name
        FROM student_enrolments e
        JOIN students s ON s.student_id = e.student_id
        WHERE e.class_id = ?
        ORDER BY s.student_name
    ");
    $stmt->execute([$id]);
    $students = $stmt->fetchAll();
}

// Timetable schedules: Admins and enrolled students see all for the class; staff see only what they teach
$timetableSql = "
    SELECT t.*, sub.subject_name, st.staff_name
    FROM timetable_schedules t
    JOIN subjects sub ON sub.subject_id = t.subject_id
    LEFT JOIN staff st ON st.staff_id = t.assigned_staff_id
    WHERE t.class_id = ?
";
$timetableParams = [$id];

if ($role === 'staff' && !am_is_admin()) {
    $timetableSql .= " AND t.assigned_staff_id = ?";
    $timetableParams[] = am_staff_id($pdo);
}

$timetableSql .= " ORDER BY FIELD(t.day_of_week,
    'Monday','Tuesday','Wednesday','Thursday',
    'Friday','Saturday','Sunday'), t.start_time";

$stmt = $pdo->prepare($timetableSql);
$stmt->execute($timetableParams);
$schedules = $stmt->fetchAll();

$pageTitle = 'View Class';
require __DIR__ . '/../includes/header.php';
?>

<div style="max-width: 600px; margin: 0 auto;">
    <div style="margin-bottom: 24px;">
        <h1 style="margin: 0;">Class Details</h1>
        <p style="margin: 4px 0 0 0;">
            <?= $role === 'student'
                ? 'View tuition class information and timetable.'
                : 'View tuition class information, enrolled students, and timetable.' ?>
        </p>
    </div>

    <section class="panel" style="padding: 28px; margin-bottom: 24px;">
        <p style="margin-bottom: 12px;"><strong>Class ID:</strong><br><?= h($class['class_id']) ?></p>
        <p style="margin-bottom: 12px;"><strong>Grade:</strong><br><?= h($class['grade_level']) ?></p>
        <p style="margin-bottom: 12px;"><strong>Group:</strong><br><?= h($class['section'] ?? '-') ?></p>
        <p style="margin-bottom: 12px;"><strong>Academic Year:</strong><br><?= h($class['academic_year']) ?></p>
        <p style="margin-bottom: 24px;"><strong>Class Tutor:</strong><br><?= h($class['staff_name'] ?? 'Not Assigned') ?></p>

        <?php if ($role === 'admin'): ?>
            <div style="display: flex; gap: 12px;">
                <a href="<?= h(url('class_management/edit_class.php?id=' . urlencode($id))) ?>" class="button" style="flex: 1; text-align: center; display: inline-flex; align-items: center; justify-content: center;">Edit Class</a>
                <a href="<?= h(url('class_management/index.php')) ?>" class="button button-outline" style="flex: 1; text-align: center; display: inline-flex; align-items: center; justify-content: center;">Back to Classes</a>
            </div>
        <?php else: ?>
            <a href="<?= h(url('class_management/index.php')) ?>" class="button button-outline" style="width: 100%; text-align: center; display: inline-flex; align-items: center; justify-content: center;">Back to Classes</a>
        <?php endif; ?>
    </section>

    <?php if ($role !== 'student'): ?>
        <div style="margin-bottom: 16px;">
            <h2 style="margin: 0; font-size: 20px;">Enrolled Students</h2>
        </div>

        <section class="panel" style="padding: 20px; margin-bottom: 24px;">
            <div class="table-wrap">
            <table>
                <tr><th>Student ID</th><th>Name</th></tr>
                <?php if (empty($students)): ?>
                    <tr><td colspan="2" style="text-align: center; padding: 16px;">No students enrolled.</td></tr>
                <?php else: ?>
                    <?php foreach ($students as $student): ?>
                        <tr>
                            <td><?= h($student['student_id']) ?></td>
                            <td><?= h($student['student_name']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </table>
            </div>
        </section>
    <?php endif; ?>

    <div style="margin-bottom: 16px;">
        <h2 style="margin: 0; font-size: 20px;">Class Timetable & Subjects</h2>
    </div>

    <section class="panel" style="padding: 20px; margin-bottom: 24px;">
        <div class="table-wrap">
        <table>
            <tr>
                <th>Subject</th><th>Day</th><th>Time</th>
                <th>Room</th><th>Tutor</th>
            </tr>
            <?php if (empty($schedules)): ?>
                <tr><td colspan="5" style="text-align: center; padding: 16px;">No schedules found for this class.</td></tr>
            <?php else: ?>
                <?php foreach ($schedules as $s): ?>
                    <tr>
                        <td><?= h($s['subject_name']) ?></td>
                        <td><?= h($s['day_of_week']) ?></td>
                        <td><?= h(substr($s['start_time'], 0, 5)) ?> - <?= h(substr($s['end_time'], 0, 5)) ?></td>
                        <td><?= h($s['room_number']) ?></td>
                        <td><?= h($s['staff_name'] ?? 'Unassigned') ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </table>
        </div>
    </section>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>