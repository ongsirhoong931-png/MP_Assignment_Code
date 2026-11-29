<?php
require_once __DIR__ . '/../includes/attendance_module.php';

allow_roles('admin', 'staff');

$classId = trim((string) ($_GET['class_id'] ?? $_POST['class_id'] ?? ''));
$date = am_parse_date($_GET['date'] ?? $_POST['date'] ?? '') ?? am_today();

// Load allowed classes for the searchable datalist based on user role
$allowedClasses = am_classes($pdo);
$classes = array_values($allowedClasses);

/**
 * Helper to fetch scheduled subjects for a class on a specific date
 */
function get_scheduled_subjects(PDO $pdo, string $classId, string $date): array
{
    $dayOfWeek = date('l', strtotime($date));
    $sql = "
        SELECT ts.schedule_id, ts.start_time, ts.end_time, sub.subject_name
        FROM timetable_schedules ts
        JOIN subjects sub ON sub.subject_id = ts.subject_id
        WHERE ts.class_id = ? AND ts.day_of_week = ?
    ";
    $params = [$classId, $dayOfWeek];

    if (!am_is_admin()) {
        $sql .= " AND ts.assigned_staff_id = ?";
        $params[] = am_staff_id($pdo);
    }

    $sql .= " ORDER BY ts.start_time ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/* ---------- Save ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();

    $error = am_check_day($pdo, $classId, $date);
    $schedules = ($error === null) ? get_scheduled_subjects($pdo, $classId, $date) : [];

    if ($error === null && empty($schedules)) {
        $dayName = date('l', strtotime($date));
        $error = "No scheduled class/subject found for this class on {$dayName} ({$date}).";
    }

    if ($error === null) {
        try {
            $posted = is_array($_POST['status'] ?? null) ? $_POST['status'] : [];
            $scheduleId = $schedules[0]['schedule_id'] ?? null;
            $result = am_save_roster($pdo, $classId, $date, $scheduleId, $posted);
            am_flash('Attendance saved: ' . am_save_message($result));
        } catch (PDOException $e) {
            error_log($e->getMessage());
            am_flash('Could not save attendance. Please try again.', 'error');
        }
    } else {
        am_flash($error, 'error');
    }

    go('attendance/mark_attendance.php?' . http_build_query([
        'class_id' => $classId,
        'date'     => $date,
    ]));
}

/* ---------- Show ---------- */
$students = [];
$current = [];
$onLeave = [];
$scheduledSubjects = [];
$problem = null;

if ($classId !== '') {
    if (!am_can_manage_class($pdo, $classId)) {
        $problem = 'You cannot record attendance for that class.';
        $classId = '';
    } else {
        $students = am_students_in_class($pdo, $classId);
        $current = am_existing_status_map($pdo, $classId, $date);
        $onLeave = am_students_on_leave(
            $pdo, array_column($students, 'student_id'), $date
        );
        $problem = am_check_day($pdo, $classId, $date);

        // Check if there is an actual lesson scheduled for this class on this day of the week
        if ($problem === null) {
            $scheduledSubjects = get_scheduled_subjects($pdo, $classId, $date);
            if (empty($scheduledSubjects)) {
                $dayName = date('l', strtotime($date));
                $problem = "No scheduled class/subject found for {$classId} on {$dayName} ({$date}).";
            }
        }
    }
}

$pageTitle = 'Mark Attendance';
require __DIR__ . '/../includes/header.php';
am_nav('mark');
?>

<h1>Mark Student Attendance</h1>

<form method="get" class="am-filters" style="display: flex; gap: 16px; align-items: flex-end; flex-wrap: wrap; margin-bottom: 24px;">
    <div>
        <label style="display: block; margin-bottom: 4px; font-size: 14px;">Class</label>
        <div style="height: 42px; display: flex; align-items: center;">
            <input
                type="text"
                name="class_id"
                list="classes_list"
                placeholder="Search or select class..."
                value="<?= h($classId) ?>"
                style="height: 42px; box-sizing: border-box; margin-top: 0;"
                required
            >
            <datalist id="classes_list">
                <?php foreach ($classes as $c): ?>
                    <option value="<?= h($c['class_id']) ?>">
                        <?= h($c['grade_level'] . ' - ' . $c['section']) ?>
                    </option>
                <?php endforeach; ?>
            </datalist>
        </div>
    </div>
    <div>
        <label style="display: block; margin-bottom: 4px; font-size: 14px;">Date</label>
        <input type="date" name="date" value="<?= h($date) ?>"
               max="<?= h(am_today()) ?>" style="height: 42px; box-sizing: border-box; margin-top: 0;">
    </div>
    <div>
        <button type="submit" style="height: 42px; padding: 0 20px; box-sizing: border-box; display: inline-flex; align-items: center; justify-content: center;">Load students</button>
    </div>
</form>

<?php if ($problem): ?>
    <p class="am-error"><?= h($problem) ?></p>
<?php endif; ?>

<?php if ($classId !== '' && !$problem): ?>
    <?php if (!empty($scheduledSubjects)): ?>
        <div class="panel" style="padding: 14px 18px; margin-bottom: 20px; border-left: 4px solid #7c5dfa;">
            <strong>Scheduled Subject(s) for <?= h(date('l, d M Y', strtotime($date))) ?>:</strong>
            <ul style="margin: 6px 0 0 0; padding-left: 20px;">
                <?php foreach ($scheduledSubjects as $sub): ?>
                    <li>
                        <?= h($sub['subject_name']) ?>
                        (<?= h(substr($sub['start_time'], 0, 5)) ?> – <?= h(substr($sub['end_time'], 0, 5)) ?>)
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if (!$students): ?>
        <p>No students are enrolled in this class yet.</p>
    <?php else: ?>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
            <input type="hidden" name="class_id" value="<?= h($classId) ?>">
            <input type="hidden" name="date" value="<?= h($date) ?>">

            <?php am_roster_table($students, $current, $onLeave); ?>

            <p style="margin-top: 16px;">
                <button type="submit">
                    Save attendance
                </button>
            </p>
        </form>
    <?php endif; ?>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>