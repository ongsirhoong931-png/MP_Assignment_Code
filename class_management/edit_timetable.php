<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/role_check.php';

allow_roles('admin');

$id = trim($_GET['id'] ?? $_POST['schedule_id'] ?? '');

$stmt = $pdo->prepare("
    SELECT * FROM timetable_schedules WHERE schedule_id = ?
");
$stmt->execute([$id]);
$schedule = $stmt->fetch();

if (!$schedule) {
    http_response_code(404);
    exit('Schedule not found.');
}

$classes = $pdo->query("
    SELECT class_id, grade_level, section FROM classes ORDER BY class_id
")->fetchAll();

$subjects = $pdo->query("
    SELECT subject_id, subject_name FROM subjects ORDER BY subject_name
")->fetchAll();

$staff = $pdo->query("
    SELECT staff_id, staff_name FROM staff ORDER BY staff_name
")->fetchAll();

$days = [
    'Monday','Tuesday','Wednesday','Thursday',
    'Friday','Saturday','Sunday'
];

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $classId = trim($_POST['class_id'] ?? '');
    $subjectId = trim($_POST['subject_id'] ?? '');
    $staffId = trim($_POST['assigned_staff_id'] ?? '');
    $day = $_POST['day_of_week'] ?? '';
    $start = $_POST['start_time'] ?? '';
    $end = $_POST['end_time'] ?? '';
    $room = trim($_POST['room_number'] ?? '');
    $type = trim($_POST['room_type'] ?? '');

    if (!in_array($day, $days, true)) {
        $errors[] = 'Invalid day.';
    }

    if (!preg_match('/^\d{2}:\d{2}$/', $start) ||
        !preg_match('/^\d{2}:\d{2}$/', $end) ||
        $start >= $end) {
        $errors[] = 'Invalid schedule time.';
    }

    if (!in_array($classId, array_column($classes, 'class_id'), true)) {
        $errors[] = 'Invalid class.';
    }

    if (!in_array($subjectId, array_column($subjects, 'subject_id'), true)) {
        $errors[] = 'Invalid subject.';
    }

    if ($staffId !== '' &&
        !in_array($staffId, array_column($staff, 'staff_id'), true)) {
        $errors[] = 'Invalid tutor.';
    }

    if (strlen($room) > 50 || strlen($type) > 60) {
        $errors[] = 'Room information is too long.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM timetable_schedules
            WHERE schedule_id <> ?
              AND day_of_week = ?
              AND start_time < ?
              AND end_time > ?
              AND (
                  class_id = ?
                  OR (assigned_staff_id = ? AND ? <> '')
                  OR (room_number = ? AND ? <> '')
              )
        ");

        $stmt->execute([
            $id, $day, $end, $start, $classId,
            $staffId, $staffId, $room, $room
        ]);

        if ((int)$stmt->fetchColumn() > 0) {
            $errors[] = 'Schedule conflicts with an existing booking.';
        }
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare("
                UPDATE timetable_schedules
                SET class_id = ?,
                    subject_id = ?,
                    assigned_staff_id = ?,
                    day_of_week = ?,
                    start_time = ?,
                    end_time = ?,
                    room_number = ?,
                    room_type = ?
                WHERE schedule_id = ?
            ");

            $stmt->execute([
                $classId, $subjectId, $staffId ?: null,
                $day, $start, $end,
                $room ?: null, $type ?: null, $id
            ]);

            notice('Schedule updated successfully.');
            go('class_management/timetable.php');

        } catch (PDOException $e) {
            $errors[] = 'Unable to update timetable schedule.';
        }
    }

    $schedule = array_merge($schedule, [
        'class_id' => $classId,
        'subject_id' => $subjectId,
        'assigned_staff_id' => $staffId,
        'day_of_week' => $day,
        'start_time' => $start,
        'end_time' => $end,
        'room_number' => $room,
        'room_type' => $type
    ]);
}

$pageTitle = 'Edit Timetable';
require __DIR__ . '/../includes/header.php';
?>

<div style="max-width: 850px; margin: 0 auto;">
    <div style="margin-bottom: 24px;">
        <h1 style="margin: 0;">Edit Timetable &mdash; <?= h($id) ?></h1>
        <p style="margin: 4px 0 0 0;">Modify class schedule, timing, and room assignments.</p>
    </div>

    <?php foreach ($errors as $error): ?>
        <p class="error" style="text-align: center; background: rgba(255,107,107,0.1); padding: 12px; border-radius: 8px; margin-bottom: 16px; color: #ff6b6b;"><?= h($error) ?></p>
    <?php endforeach; ?>

    <section class="panel" style="padding: 28px;">
    <form method="post">
        <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
        <input type="hidden" name="schedule_id" value="<?= h($id) ?>">

        <!-- Responsive 2-Column Grid -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); gap: 20px; margin-bottom: 24px;">

            <label style="margin: 0;">Class
                <select name="class_id" style="height: 42px; width: 100%; box-sizing: border-box; margin-top: 6px;" required>
                    <?php foreach ($classes as $c): ?>
                        <option value="<?= h($c['class_id']) ?>"
                            <?= $schedule['class_id'] === $c['class_id'] ? 'selected' : '' ?>>
                            <?= h($c['class_id'] . ' - ' . $c['grade_level'] . ' ' . $c['section']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label style="margin: 0;">Subject
                <select name="subject_id" style="height: 42px; width: 100%; box-sizing: border-box; margin-top: 6px;" required>
                    <?php foreach ($subjects as $s): ?>
                        <option value="<?= h($s['subject_id']) ?>"
                            <?= $schedule['subject_id'] === $s['subject_id'] ? 'selected' : '' ?>>
                            <?= h($s['subject_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label style="margin: 0;">Assigned Tutor
                <select name="assigned_staff_id" style="height: 42px; width: 100%; box-sizing: border-box; margin-top: 6px;">
                    <option value="">Not Assigned</option>
                    <?php foreach ($staff as $s): ?>
                        <option value="<?= h($s['staff_id']) ?>"
                            <?= $schedule['assigned_staff_id'] === $s['staff_id'] ? 'selected' : '' ?>>
                            <?= h($s['staff_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label style="margin: 0;">Day
                <select name="day_of_week" style="height: 42px; width: 100%; box-sizing: border-box; margin-top: 6px;" required>
                    <?php foreach ($days as $day): ?>
                        <option value="<?= h($day) ?>"
                            <?= $schedule['day_of_week'] === $day ? 'selected' : '' ?>>
                            <?= h($day) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label style="margin: 0;">Start Time
                <input type="time" name="start_time"
                       value="<?= h(substr($schedule['start_time'], 0, 5)) ?>"
                       style="height: 42px; width: 100%; box-sizing: border-box; margin-top: 6px;" required>
            </label>

            <label style="margin: 0;">End Time
                <input type="time" name="end_time"
                       value="<?= h(substr($schedule['end_time'], 0, 5)) ?>"
                       style="height: 42px; width: 100%; box-sizing: border-box; margin-top: 6px;" required>
            </label>

            <label style="margin: 0;">Room Number
                <input type="text" name="room_number" maxlength="50"
                       value="<?= h($schedule['room_number'] ?? '') ?>"
                       style="height: 42px; width: 100%; box-sizing: border-box; margin-top: 6px;">
            </label>

            <label style="margin: 0;">Room Type
                <input type="text" name="room_type" maxlength="60"
                       value="<?= h($schedule['room_type'] ?? '') ?>"
                       style="height: 42px; width: 100%; box-sizing: border-box; margin-top: 6px;">
            </label>

        </div>

        <div style="display: flex; gap: 12px; margin-top: 24px;">
            <button type="submit" style="flex: 1; height: 42px;">Update Timetable</button>
            <a href="<?= h(url('class_management/timetable.php')) ?>" class="button button-outline" style="flex: 1; height: 42px; text-align: center; display: inline-flex; align-items: center; justify-content: center; text-decoration: none;">
                Cancel
            </a>
        </div>
    </form>
    </section>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>