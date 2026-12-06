<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/role_check.php';

// Allow admin and staff to create timetables.
allow_roles('admin', 'staff');

// =====================================================
// LOAD CLASSES
// =====================================================

$classes = $pdo->query("
    SELECT class_id, grade_level, section
    FROM classes
    ORDER BY class_id
")->fetchAll(PDO::FETCH_ASSOC);

// =====================================================
// LOAD SUBJECTS
// =====================================================

$subjects = $pdo->query("
    SELECT subject_id, subject_name
    FROM subjects
    ORDER BY subject_name
")->fetchAll(PDO::FETCH_ASSOC);

// =====================================================
// LOAD STAFF
// =====================================================

$staff = $pdo->query("
    SELECT staff_id, staff_name
    FROM staff
    ORDER BY staff_name
")->fetchAll(PDO::FETCH_ASSOC);

// =====================================================
// DAYS
// =====================================================

$days = [
    'Monday',
    'Tuesday',
    'Wednesday',
    'Thursday',
    'Friday',
    'Saturday',
    'Sunday'
];

$errors = [];
$success = '';

$id = trim((string) ($_POST['schedule_id'] ?? ''));
$classId = trim((string) ($_POST['class_id'] ?? ''));
$subjectId = trim((string) ($_POST['subject_id'] ?? ''));
$staffId = trim((string) ($_POST['assigned_staff_id'] ?? ''));
$day = trim((string) ($_POST['day_of_week'] ?? 'Monday'));
$start = trim((string) ($_POST['start_time'] ?? ''));
$end = trim((string) ($_POST['end_time'] ?? ''));
$room = trim((string) ($_POST['room_number'] ?? ''));
$type = trim((string) ($_POST['room_type'] ?? ''));

// =====================================================
// HANDLE FORM SUBMISSION
// =====================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    check_csrf();

    // =================================================
    // VALIDATE SCHEDULE ID
    // =================================================

    if ($id === '') {
        $errors[] = 'Schedule ID is required.';
    } elseif (!preg_match('/^[A-Za-z0-9_-]{1,12}$/', $id)) {
        $errors[] = 'Schedule ID must be 1 to 12 characters using letters, numbers, hyphens, or underscores only.';
    }

    // =================================================
    // VALIDATE CLASS
    // =================================================

    if ($classId === '') {
        $errors[] = 'Class is required.';
    } elseif (
        !in_array(
            $classId,
            array_column($classes, 'class_id'),
            true
        )
    ) {
        $errors[] = 'Invalid class selected.';
    }

    // =================================================
    // VALIDATE SUBJECT
    // =================================================

    if ($subjectId === '') {
        $errors[] = 'Subject is required.';
    } elseif (
        !in_array(
            $subjectId,
            array_column($subjects, 'subject_id'),
            true
        )
    ) {
        $errors[] = 'Invalid subject selected.';
    }

    // =================================================
    // VALIDATE TUTOR
    // =================================================

    if ($staffId === '') {
        $errors[] = 'Assigned Tutor is required.';
    } elseif (
        !in_array(
            $staffId,
            array_column($staff, 'staff_id'),
            true
        )
    ) {
        $errors[] = 'Invalid tutor selected.';
    }

    // =================================================
    // VALIDATE DAY
    // =================================================

    if ($day === '') {
        $errors[] = 'Day is required.';
    } elseif (!in_array($day, $days, true)) {
        $errors[] = 'Invalid day selected.';
    }

    // =================================================
    // VALIDATE TIMES
    // =================================================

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

    // =================================================
    // VALIDATE ROOM
    // =================================================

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

    // =================================================
    // CHECK DUPLICATE SCHEDULE ID
    // =================================================

    if (!$errors) {

        $stmt = $pdo->prepare("
            SELECT 1
            FROM timetable_schedules
            WHERE schedule_id = ?
            LIMIT 1
        ");

        $stmt->execute([$id]);

        if ($stmt->fetchColumn()) {
            $errors[] = 'Schedule ID "' . $id . '" already exists.';
        }
    }

    // =================================================
    // CHECK TIMETABLE CONFLICTS
    // =================================================

    if (!$errors) {

        $stmt = $pdo->prepare("
            SELECT 1
            FROM timetable_schedules
            WHERE day_of_week = ?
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
            $day,
            $end,
            $start,
            $classId,
            $staffId,
            $room
        ]);

        if ($stmt->fetchColumn()) {
            $errors[] =
                'Schedule conflicts with another class, tutor, or room.';
        }
    }

    // =================================================
    // INSERT NEW TIMETABLE
    // =================================================

    if (!$errors) {

        try {

            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                INSERT INTO timetable_schedules
                (
                    schedule_id,
                    class_id,
                    subject_id,
                    assigned_staff_id,
                    day_of_week,
                    start_time,
                    end_time,
                    room_number,
                    room_type
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $id,
                $classId,
                $subjectId,
                $staffId,
                $day,
                $start,
                $end,
                $room,
                $type
            ]);

            $pdo->commit();

            $success = 'Timetable schedule "' . $id . '" added successfully.';
            if (function_exists('notice')) {
                notice($success);
            }
            if (function_exists('am_flash')) {
                am_flash($success, 'success');
            }
            if (function_exists('go')) {
                go('class_management/timetable.php');
            }

            $id = '';
            $classId = '';
            $subjectId = '';
            $staffId = '';
            $day = 'Monday';
            $start = '';
            $end = '';
            $room = '';
            $type = '';

        } catch (PDOException $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $errors[] =
                'Database error: ' . $e->getMessage();
        }
    }
}

$pageTitle = 'Add Timetable';

require __DIR__ . '/../includes/header.php';
?>

<div class="edit-page-heading">
    <h1 style="margin: 0;">Add Timetable Schedule</h1>
    <p class="section-desc" style="margin: 4px 0 0 0;">Create a new class schedule entry.</p>
</div>

<div class="edit-page-container">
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

    <section class="panel">

        <form method="post" novalidate>

            <input
                type="hidden"
                name="csrf"
                value="<?= h(csrf()) ?>"
            >

            <label>
                Schedule ID

                <input
                    type="text"
                    name="schedule_id"
                    maxlength="12"
                    pattern="[A-Za-z0-9_-]{1,12}"
                    placeholder="SCH011"
                    value="<?= h($id) ?>"
                    required
                >
            </label>

            <!-- Searchable Class Field -->
            <label>
                Class

                <input
                    type="text"
                    name="class_id"
                    list="classes_list"
                    placeholder="Search or select class..."
                    value="<?= h($classId) ?>"
                    required
                >

                <datalist id="classes_list">
                    <?php foreach ($classes as $c): ?>
                        <option value="<?= h($c['class_id']) ?>">
                            <?= h($c['grade_level'] . ' - ' . $c['section']) ?>
                        </option>
                    <?php endforeach; ?>
                </datalist>
            </label>

            <!-- Searchable Subject Field -->
            <label>
                Subject

                <input
                    type="text"
                    name="subject_id"
                    list="subjects_list"
                    placeholder="Search or select subject..."
                    value="<?= h($subjectId) ?>"
                    required
                >

                <datalist id="subjects_list">
                    <?php foreach ($subjects as $s): ?>
                        <option value="<?= h($s['subject_id']) ?>">
                            <?= h($s['subject_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </datalist>
            </label>

            <!-- Searchable Assigned Tutor Field -->
            <label>
                Assigned Tutor

                <input
                    type="text"
                    name="assigned_staff_id"
                    list="staff_list"
                    placeholder="Search or select tutor..."
                    value="<?= h($staffId) ?>"
                    required
                >

                <datalist id="staff_list">
                    <?php foreach ($staff as $s): ?>
                        <option value="<?= h($s['staff_id']) ?>">
                            <?= h($s['staff_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </datalist>
            </label>

            <label>
                Day

                <select name="day_of_week" required>

                    <?php foreach ($days as $d): ?>

                        <option
                            value="<?= h($d) ?>"
                            <?= ($day === $d) ? 'selected' : '' ?>
                        >
                            <?= h($d) ?>
                        </option>

                    <?php endforeach; ?>

                </select>
            </label>

            <label>
                Start Time

                <input
                    type="time"
                    name="start_time"
                    value="<?= h($start) ?>"
                    required
                >
            </label>

            <label>
                End Time

                <input
                    type="time"
                    name="end_time"
                    value="<?= h($end) ?>"
                    required
                >
            </label>

            <label>
                Room Number

                <input
                    type="text"
                    name="room_number"
                    maxlength="50"
                    pattern="[A-Za-z0-9 _-]+"
                    placeholder="e.g. R101"
                    value="<?= h($room) ?>"
                    required
                >
            </label>

            <label>
                Room Type (alphabet only)

                <input
                    type="text"
                    name="room_type"
                    maxlength="60"
                    pattern="[A-Za-z ]+"
                    placeholder="e.g. Lecture Hall"
                    value="<?= h($type) ?>"
                    required
                >
            </label>

            <div class="form-actions">
                <button type="submit">
                    Save Schedule
                </button>

                <a href="<?= h(url('class_management/timetable.php')) ?>" class="button button-outline">
                    Cancel
                </a>
            </div>

        </form>

    </section>
</div>

<?php
require __DIR__ . '/../includes/footer.php';
?>