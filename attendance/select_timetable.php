<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/role_check.php';
require_once __DIR__ . '/../includes/attendance_module.php';

// Allow both admin and staff; am_classes() restricts staff to their assigned classes only
allow_roles('admin', 'staff');

$action = trim($_GET['action'] ?? 'manage');
$classId = trim($_GET['class_id'] ?? '');
$scheduleId = trim($_GET['schedule_id'] ?? '');

// Automatically fetches all classes for admin, or only assigned classes for staff
$classes = am_classes($pdo);
$timetables = [];

// Security check: ensure staff cannot manually pass an unassigned class_id in the URL
if ($classId !== '' && !isset($classes[$classId])) {
    http_response_code(403);
    exit('Access denied: You are not assigned to this class.');
}

if ($classId !== '') {
    if (am_is_admin()) {
        // Admin sees all timetable slots for the chosen class
        $stmt = $pdo->prepare("
            SELECT ts.schedule_id, ts.day_of_week, ts.start_time, ts.end_time, sub.subject_name
            FROM timetable_schedules ts
            LEFT JOIN subjects sub ON sub.subject_id = ts.subject_id
            WHERE ts.class_id = ?
            ORDER BY FIELD(ts.day_of_week, 'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'), ts.start_time
        ");
        $stmt->execute([$classId]);
    } else {
        // Staff only sees timetable slots they are assigned to teach (unless they are the main class teacher)
        $staffId = am_staff_id($pdo);
        $isClassTeacher = (($classes[$classId]['class_teacher_id'] ?? '') === $staffId);

        if ($isClassTeacher) {
            $stmt = $pdo->prepare("
                SELECT ts.schedule_id, ts.day_of_week, ts.start_time, ts.end_time, sub.subject_name
                FROM timetable_schedules ts
                LEFT JOIN subjects sub ON sub.subject_id = ts.subject_id
                WHERE ts.class_id = ?
                ORDER BY FIELD(ts.day_of_week, 'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'), ts.start_time
            ");
            $stmt->execute([$classId]);
        } else {
            $stmt = $pdo->prepare("
                SELECT ts.schedule_id, ts.day_of_week, ts.start_time, ts.end_time, sub.subject_name
                FROM timetable_schedules ts
                LEFT JOIN subjects sub ON sub.subject_id = ts.subject_id
                WHERE ts.class_id = ? AND ts.assigned_staff_id = ?
                ORDER BY FIELD(ts.day_of_week, 'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'), ts.start_time
            ");
            $stmt->execute([$classId, $staffId]);
        }
    }
    $timetables = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Redirect to the requested tool once both class and timetable are chosen
if ($classId !== '' && $scheduleId !== '') {
    $query = http_build_query([
        'class_id'    => $classId,
        'schedule_id' => $scheduleId,
    ]);

    if ($action === 'bulk') {
        go('attendance/bulk_attendance.php?' . $query);
    } elseif ($action === 'history') {
        go('attendance/attendance_history.php?' . $query);
    } elseif ($action === 'percentage') {
        go('attendance/attendance_percentage.php?' . $query);
    } else {
        go('attendance/view_attendance.php?' . $query);
    }
}

$pageTitle = 'Select Class & Timetable';
require __DIR__ . '/../includes/header.php';
am_nav();
?>

<div style="max-width: 600px; margin: 0 auto;">
    <div style="margin-bottom: 24px;">
        <h1 style="margin: 0;">Select Class & Timetable</h1>
        <p style="margin: 4px 0 0 0; color: var(--muted, #aaa);">
            Step 1: Choose a class. Step 2: Choose a timetable schedule.
        </p>
    </div>

    <section class="panel" style="padding: 24px;">
        <form method="get">
            <input type="hidden" name="action" value="<?= h($action) ?>">

            <label style="display: block; margin-bottom: 16px; font-size: 13px;">
                1. Select Class
                <select name="class_id" onchange="this.form.submit()" style="height: 42px; width: 100%; box-sizing: border-box; margin-top: 6px;" required>
                    <option value="">-- Choose Class --</option>
                    <?php foreach ($classes as $id => $c): ?>
                        <option value="<?= h($id) ?>" <?= $classId === $id ? 'selected' : '' ?>>
                            <?= h(am_class_label($c)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <?php if ($classId !== ''): ?>
                <label style="display: block; margin-bottom: 20px; font-size: 13px;">
                    2. Select Timetable Schedule
                    <select name="schedule_id" style="height: 42px; width: 100%; box-sizing: border-box; margin-top: 6px;" required>
                        <option value="">-- Choose Timetable Slot --</option>
                        <?php foreach ($timetables as $tt): ?>
                            <option value="<?= h($tt['schedule_id']) ?>" <?= $scheduleId === $tt['schedule_id'] ? 'selected' : '' ?>>
                                <?= h($tt['day_of_week'] . ' (' . substr($tt['start_time'], 0, 5) . ' - ' . substr($tt['end_time'], 0, 5) . ') — ' . ($tt['subject_name'] ?? 'Class')) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <button type="submit" style="height: 42px; width: 100%;">
                    Proceed to <?= h(ucwords($action)) ?>
                </button>
            <?php endif; ?>
        </form>
    </section>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>