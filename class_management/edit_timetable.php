<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/role_check.php';

allow_roles('admin');

$id = trim((string) ($_GET['id'] ?? $_POST['schedule_id'] ?? ''));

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
$success = '';

$classId = trim((string) ($schedule['class_id'] ?? ''));
$subjectId = trim((string) ($schedule['subject_id'] ?? ''));
$staffId = trim((string) ($schedule['assigned_staff_id'] ?? ''));
$day = trim((string) ($schedule['day_of_week'] ?? 'Monday'));
$start = substr((string) ($schedule['start_time'] ?? ''), 0, 5);
$end = substr((string) ($schedule['end_time'] ?? ''), 0, 5);
$room = trim((string) ($schedule['room_number'] ?? ''));
$type = trim((string) ($schedule['room_type'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $classId = trim((string) ($_POST['class_id'] ?? ''));
    $subjectId = trim((string) ($_POST['subject_id'] ?? ''));
    $staffId = trim((string) ($_POST['assigned_staff_id'] ?? ''));
    $day = trim((string) ($_POST['day_of_week'] ?? ''));
    $start = trim((string) ($_POST['start_time'] ?? ''));
    $end = trim((string) ($_POST['end_time'] ?? ''));
    $room = trim((string) ($_POST['room_number'] ?? ''));
    $type = trim((string) ($_POST['room_type'] ?? ''));

    if ($classId === '') {
        $errors[] = 'Class is required.';
    } elseif (!in_array($classId, array_column($classes, 'class_id'), true)) {
        $errors[] = 'Invalid class selected.';
    }

    if ($subjectId === '') {
        $errors[] = 'Subject is required.';
    } elseif (!in_array($subjectId, array_column($subjects, 'subject_id'), true)) {
        $errors[] = 'Invalid subject selected.';
    }

    if ($staffId === '') {
        $errors[] = 'Assigned Tutor is required.';
    } elseif (!in_array($staffId, array_column($staff, 'staff_id'), true)) {
        $errors[] = 'Invalid tutor selected.';
    }

    if ($day === '') {
        $errors[] = 'Day is required.';
    } elseif (!in_array($day, $days, true)) {
        $errors[] = 'Invalid day selected.';
    }

    $validTime = function (string $time): bool {
        if (!preg_match('/^\d{2}:\d{2}$/', $time)) {
            return false;
        }

        [$hour, $minute] = array_map(
            'intval',
            explode(':', $time)
        );

        return $hour >= 0 &&
               $hour <= 23 &&
               $minute >= 0 &&
               $minute <= 59;
    };

    if ($start === '') {
        $errors[] = 'Start Time is required.';
    } elseif (!$validTime($start)) {
        $errors[] = 'Enter a valid Start Time.';
    }

    if ($end === '') {
        $errors[] = 'End Time is required.';
    } elseif (!$validTime($end)) {
        $errors[] = 'Enter a valid End Time.';
    }

    if ($validTime($start) && $validTime($end) && $start >= $end) {
        $errors[] = 'End Time must be later than Start Time.';
    }

    if ($room === '') {
        $errors[] = 'Room Number is required.';
    } elseif (strlen($room) > 50) {
        $errors[] = 'Room Number must not exceed 50 characters.';
    } elseif (!preg_match('/^[A-Za-z0-9 _-]+$/', $room)) {
        $errors[] = 'Room Number can only contain letters, numbers, spaces, hyphens, or underscores.';
    }

    if ($type === '') {
        $errors[] = 'Room Type is required.';
    } elseif (strlen($type) > 60) {
        $errors[] = 'Room Type must not exceed 60 characters.';
    } elseif (!preg_match('/^[A-Za-z ]+$/', $type)) {
        $errors[] = 'Room Type can only contain alphabet letters.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare("
            SELECT 1
            FROM timetable_schedules
            WHERE schedule_id <> ?
              AND day_of_week = ?
              AND start_time < ?
              AND end_time > ?
              AND (
                  class_id = ?
                  OR assigned_staff_id = ?
                  OR room_number = ?
              )
            LIMIT 1
        ");

        $stmt->execute([
            $id, $day, $end, $start, $classId,
            $staffId, $room
        ]);

        if ($stmt->fetchColumn()) {
            $errors[] = 'Schedule conflicts with another class, tutor, or room.';
        }
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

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
                $classId, $subjectId, $staffId,
                $day, $start, $end,
                $room, $type, $id
            ]);

            $pdo->commit();

            $success = 'Schedule "' . $id . '" updated successfully.';
            if (function_exists('notice')) {
                notice($success);
            }
            if (function_exists('am_flash')) {
                am_flash($success, 'success');
            }
            if (function_exists('go')) {
                go('class_management/timetable.php');
            }

        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $errors[] = 'Database error: ' . $e->getMessage();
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
        <h1 style="margin: 0;">Edit Timetable — <?= h($id) ?></h1>
        <p style="margin: 4px 0 0 0;">Modify class schedule, timing, and room assignments.</p>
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

    <section class="panel" style="padding: 28px;">
    <form method="post" novalidate>
        <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
        <input type="hidden" name="schedule_id" value="<?= h($id) ?>">

        <!-- Responsive 2-Column Grid -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); gap: 20px; margin-bottom: 24px;">

            <label style="margin: 0;">Class
                <select name="class_id" style="height: 42px; width: 100%; box-sizing: border-box; margin-top: 6px;" required>
                    <option value="">Select class...</option>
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
                    <option value="">Select subject...</option>
                    <?php foreach ($subjects as $s): ?>
                        <option value="<?= h($s['subject_id']) ?>"
                            <?= $schedule['subject_id'] === $s['subject_id'] ? 'selected' : '' ?>>
                            <?= h($s['subject_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label style="margin: 0;">Assigned Tutor
                <select name="assigned_staff_id" style="height: 42px; width: 100%; box-sizing: border-box; margin-top: 6px;" required>
                    <option value="">Select tutor...</option>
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
                    <?php foreach ($days as $d): ?>
                        <option value="<?= h($day) ?><?= false ? '' : '' ?>"
                            <?= false ? 'selected' : '' ?>
                            value="<?= h($d) ?>"
                            <?= $schedule['day_of_week'] === $d ? 'selected' : '' ?>>
                            <?= h($d) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label style="margin: 0;">Start Time
                <input type="time" name="start_time"
                       value="<?= h(substr((string) ($schedule['start_time'] ?? ''), 0, 5)) ?>"
                       style="height: 42px; width: 100%; box-sizing: border-box; margin-top: 6px;" required>
            </label>

            <label style="margin: 0;">End Time
                <input type="time" name="end_time"
                       value="<?= h(substr((string) ($schedule['end_time'] ?? ''), 0, 5)) ?>"
                       style="height: 42px; width: 100%; box-sizing: border-box; margin-top: 6px;" required>
            </label>

            <label style="margin: 0;">Room Number
                <input type="text" name="room_number" maxlength="50"
                       pattern="[A-Za-z0-9 _-]+"
                       placeholder="e.g. R101"
                       value="<?= h($schedule['room_number'] ?? '') ?>"
                       style="height: 42px; width: 100%; box-sizing: border-box; margin-top: 6px;" required>
            </label>

            <label style="margin: 0;">Room Type (alphabet only)
                <input type="text" name="room_type" maxlength="60"
                       pattern="[A-Za-z ]+"
                       placeholder="e.g. Lecture Hall"
                       value="<?= h($schedule['room_type'] ?? '') ?>"
                       style="height: 42px; width: 100%; box-sizing: border-box; margin-top: 6px;" required>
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