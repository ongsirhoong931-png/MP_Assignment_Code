<?php
require_once __DIR__ . '/../includes/attendance_module.php';

allow_roles('admin', 'staff');

$classId = trim((string) ($_GET['class_id'] ?? $_POST['class_id'] ?? ''));
$date = am_parse_date($_GET['date'] ?? $_POST['date'] ?? '') ?? am_today();

// Load allowed classes for searchable datalist based on user role
$allowedClasses = am_classes($pdo);
$classes = array_values($allowedClasses);

if ($classId !== '' && !am_can_manage_class($pdo, $classId)) {
    $classId = '';
}

/**
 * Helper to fetch scheduled subjects for a class on a specific date
 */
function am_bulk_scheduled_subjects(PDO $pdo, string $classId, string $date): array
{
    $dayOfWeek = date('l', strtotime($date));
    $sql = "
        SELECT ts.schedule_id, ts.start_time, ts.end_time, sub.subject_name, sub.subject_code
        FROM timetable_schedules ts
        JOIN subjects sub ON sub.subject_id = ts.subject_id
        JOIN classes c ON c.class_id = ts.class_id
        WHERE ts.class_id = ? AND ts.day_of_week = ?
    ";
    $params = [$classId, $dayOfWeek];

    if (am_is_staff()) {
        $sql .= " AND (ts.assigned_staff_id = ? OR c.class_teacher_id = ?)";
        $params[] = am_staff_id($pdo);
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
    $scheduledSubjects = ($error === null) ? am_bulk_scheduled_subjects($pdo, $classId, $date) : [];

    if ($error === null && empty($scheduledSubjects)) {
        $dayName = date('l', strtotime($date));
        $error = "No scheduled class/subject found for this class on {$dayName} ({$date}).";
    }

    $status = (string) ($_POST['status'] ?? '');

    if ($error === null && !in_array($status, AM_STATUSES, true)) {
        $error = 'Please choose a status to apply.';
    }

    if ($error === null) {
        $students = am_students_in_class($pdo, $classId);
        $everyone = !empty($_POST['apply_all']);
        $picked = is_array($_POST['pick'] ?? null) ? $_POST['pick'] : [];
        $overwrite = !empty($_POST['overwrite']);
        $existing = am_existing_status_map($pdo, $classId, $date);

        $posted = [];
        $skipped = 0;

        foreach ($students as $s) {
            $sid = $s['student_id'];

            if (!$everyone && !in_array($sid, $picked, true)) {
                continue;
            }

            if (!$overwrite && isset($existing[$sid])) {
                $skipped++;
                continue;
            }

            $posted[$sid] = $status;
        }

        if (!$posted) {
            $error = 'No students to update. Select students, or tick '
                . '"Replace existing records".';
        } else {
            try {
                $scheduleId = $scheduledSubjects[0]['schedule_id'] ?? null;
                $result = am_save_roster($pdo, $classId, $date, $scheduleId, $posted);
                am_flash(
                    'Bulk ' . $status . ': ' . am_save_message($result)
                    . ($skipped ? " $skipped already recorded (skipped)." : '')
                );
            } catch (PDOException $e) {
                error_log($e->getMessage());
                $error = 'Could not save attendance. Please try again.';
            }
        }
    }

    if ($error !== null) {
        am_flash($error, 'error');
    }

    go('attendance/bulk_attendance.php?' . http_build_query([
        'class_id' => $classId,
        'date'     => $date,
    ]));
}

/* ---------- Show ---------- */
$students = [];
$current = [];
$scheduledSubjects = [];
$problem = null;

if ($classId !== '') {
    if (!am_can_manage_class($pdo, $classId)) {
        $problem = 'You cannot record attendance for that class.';
        $classId = '';
    } else {
        $problem = am_check_day($pdo, $classId, $date);

        if ($problem === null) {
            $scheduledSubjects = am_bulk_scheduled_subjects($pdo, $classId, $date);
            if (empty($scheduledSubjects)) {
                $dayName = date('l', strtotime($date));
                $problem = "No scheduled class/subject found for {$classId} on {$dayName} ({$date}).";
            } else {
                $students = am_students_in_class($pdo, $classId);
                $current = am_existing_status_map($pdo, $classId, $date);
            }
        }
    }
}

$pageTitle = 'Bulk Attendance Marking';
require __DIR__ . '/../includes/header.php';
am_nav('bulk');
?>

<h1>Bulk Attendance Marking</h1>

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
    <div style="display: flex; gap: 8px;">
        <button type="submit" style="height: 42px; padding: 0 20px; box-sizing: border-box; display: inline-flex; align-items: center; justify-content: center;">Load students</button>
        <?php if ($classId !== ''): ?>
            <a href="bulk_attendance.php" class="button button-outline" style="height: 42px; padding: 0 20px; box-sizing: border-box; display: inline-flex; align-items: center; justify-content: center; text-decoration: none;">Clear</a>
        <?php endif; ?>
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
                        <?= h($sub['subject_code'] . ' ' . $sub['subject_name']) ?>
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

            <div class="am-filters" style="display: flex; gap: 16px; align-items: center; flex-wrap: wrap; margin-bottom: 16px; padding: 16px;">
                <label style="display: flex; flex-direction: column; gap: 4px;">
                    <span>Apply this status</span>
                    <div style="height: 42px; display: flex; align-items: center;">
                        <?= am_status_select('status', 'Present') ?>
                    </div>
                </label>
                <label style="display: flex; align-items: center; gap: 8px; margin-top: 18px; cursor: pointer;">
                    <input type="checkbox" name="apply_all" value="1">
                    <span>Apply to every student in the class</span>
                </label>
                <label style="display: flex; align-items: center; gap: 8px; margin-top: 18px; cursor: pointer;">
                    <input type="checkbox" name="overwrite" value="1">
                    <span>Replace existing records</span>
                </label>
            </div>

            <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th><input type="checkbox" id="pick-all"
                                   aria-label="Select all"></th>
                        <th>Student ID</th>
                        <th>Name</th>
                        <th>Current record</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($students as $s): ?>
                    <tr>
                        <td>
                            <input type="checkbox" class="pick" name="pick[]"
                                   value="<?= h($s['student_id']) ?>">
                        </td>
                        <td><?= h($s['student_id']) ?></td>
                        <td><?= h($s['student_name']) ?></td>
                        <td>
                            <?= isset($current[$s['student_id']])
                                ? am_badge($current[$s['student_id']])
                                : '<span class="am-note">Not recorded</span>' ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>

            <p style="margin-top: 16px;">
                <button type="submit" style="height: 42px; padding: 0 24px;">
                    Apply to selected
                </button>
            </p>
        </form>

        <script>
        document.getElementById('pick-all').addEventListener('change', function () {
            var on = this.checked;
            document.querySelectorAll('.pick').forEach(function (c) { c.checked = on; });
        });
        </script>
    <?php endif; ?>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>