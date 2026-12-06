<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/role_check.php';

allow_roles('admin');

$errors = [];
$success = '';

// Fetch staff/tutors for class teacher assignment
$tutors = $pdo->query("
    SELECT staff_id, staff_name, staff_role
    FROM staff
    ORDER BY staff_name
")->fetchAll(PDO::FETCH_ASSOC);

// Fetch all students for direct enrollment
$students = $pdo->query("
    SELECT student_id, student_name
    FROM students
    ORDER BY student_name
")->fetchAll(PDO::FETCH_ASSOC);

$id = trim((string) ($_POST['class_id'] ?? ''));
$grade = trim((string) ($_POST['grade_level'] ?? ''));
$group = trim((string) ($_POST['class_group'] ?? ''));
$yearRaw = trim((string) ($_POST['academic_year'] ?? date('Y')));
$year = filter_var($yearRaw, FILTER_VALIDATE_INT) !== false ? (int) $yearRaw : 0;
$classTeacherId = trim((string) ($_POST['class_teacher_id'] ?? ''));
$selectedStudents = $_POST['students'] ?? [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    // Validate Class ID
    if ($id === '') {
        $errors[] = 'Class ID is required.';
    } elseif (!preg_match('/^[A-Za-z0-9_-]{1,12}$/', $id)) {
        $errors[] = 'Class ID must be 1 to 12 characters using letters, numbers, hyphens, or underscores only.';
    }

    // Validate Grade Level
    if ($grade === '') {
        $errors[] = 'Grade Level is required.';
    } elseif (strlen($grade) > 60) {
        $errors[] = 'Grade Level must not exceed 60 characters.';
    }

    // Validate Group
    if ($group === '') {
        $errors[] = 'Group is required.';
    } elseif (!preg_match('/^[A-Za-z0-9_-]{1,30}$/', $group)) {
        $errors[] = 'Group must be 1 to 30 characters using letters, numbers, hyphens, or underscores only.';
    }

    // Validate Academic Year
    if ($yearRaw === '') {
        $errors[] = 'Academic Year is required.';
    } elseif ($year < 2000 || $year > 2100) {
        $errors[] = 'Academic Year must be a valid year between 2000 and 2100.';
    }

    // Validate selected tutor
    if ($classTeacherId === '') {
        $errors[] = 'Class Tutor / Teacher is required.';
    } else {
        $tutorStmt = $pdo->prepare("
            SELECT 1
            FROM staff
            WHERE staff_id = ?
            LIMIT 1
        ");
        $tutorStmt->execute([$classTeacherId]);

        if (!$tutorStmt->fetchColumn()) {
            $errors[] = 'Selected tutor "' . $classTeacherId . '" does not exist.';
        }
    }

    // Validate selected students
    if (!is_array($selectedStudents)) {
        $selectedStudents = [];
        $errors[] = 'Invalid student selection.';
    } else {
        $selectedStudents = array_values(
            array_unique(
                array_filter($selectedStudents, 'is_string')
            )
        );

        if (!empty($selectedStudents)) {
            $placeholders = implode(
                ',',
                array_fill(0, count($selectedStudents), '?')
            );

            $studentStmt = $pdo->prepare("
                SELECT student_id
                FROM students
                WHERE student_id IN ($placeholders)
            ");

            $studentStmt->execute($selectedStudents);

            $validStudentIds = $studentStmt->fetchAll(PDO::FETCH_COLUMN);

            if (count($validStudentIds) !== count($selectedStudents)) {
                $errors[] = 'One or more selected students do not exist.';
            }

            $selectedStudents = $validStudentIds;
        }
    }

    // Insert class and enroll students
    if (!$errors) {
        try {
            $chkClass = $pdo->prepare("
                SELECT 1
                FROM classes
                WHERE class_id = ?
                LIMIT 1
            ");
            $chkClass->execute([$id]);
            if ($chkClass->fetchColumn()) {
                $errors[] = 'Class ID "' . $id . '" already exists.';
            }

            if (!$errors) {
                $pdo->beginTransaction();

                // Insert new class
                $stmt = $pdo->prepare("
                    INSERT INTO classes
                    (
                        class_id,
                        grade_level,
                        section,
                        academic_year,
                        class_teacher_id
                    )
                    VALUES (?, ?, ?, ?, ?)
                ");

                $stmt->execute([
                    $id,
                    $grade,
                    $group,
                    $year,
                    $classTeacherId
                ]);

                // Enroll selected students
                if (!empty($selectedStudents)) {
                    $enrolStmt = $pdo->prepare("
                        INSERT INTO student_enrolments
                        (student_id, class_id)
                        VALUES (?, ?)
                    ");

                    foreach ($selectedStudents as $stuId) {
                        $enrolStmt->execute([$stuId, $id]);
                    }
                }

                $pdo->commit();

                $success = 'Tuition class "' . $id . '" (' . $grade . ' - ' . $group . ') added successfully.';
                if (function_exists('notice')) {
                    notice($success);
                }
                if (function_exists('am_flash')) {
                    am_flash($success, 'success');
                }
                if (function_exists('go')) {
                    go('class_management/index.php');
                }

                $id = '';
                $grade = '';
                $group = '';
                $yearRaw = date('Y');
                $year = (int) $yearRaw;
                $classTeacherId = '';
                $selectedStudents = [];
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}

$pageTitle = 'Add Class';
require __DIR__ . '/../includes/header.php';
?>

<div style="max-width: 700px; margin: 0 auto;">

    <div style="margin-bottom: 24px;">
        <h1 style="margin: 0;">Add Tuition Class</h1>

        <p style="margin: 4px 0 0 0;">
            Create a new tuition class, assign a tutor, and enroll students.
        </p>
    </div>

    <!-- Display Errors -->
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

    <!-- Display Success -->
    <?php if ($success !== ''): ?>
        <div role="status" style="padding: 14px 18px; margin-bottom: 18px; border-radius: 10px; background: rgba(16, 185, 129, 0.14); border: 1px solid #10b981; color: #6ee7b7;">
            <?= h($success) ?>
        </div>
    <?php endif; ?>

    <section class="panel" style="padding: 28px;">

        <form method="post" novalidate>

            <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">

            <!-- Class ID -->
            <label>
                Class ID

                <input
                    type="text"
                    name="class_id"
                    maxlength="12"
                    pattern="[A-Za-z0-9_-]{1,12}"
                    placeholder="CLS011"
                    value="<?= h($id) ?>"
                    required
                >
            </label>

            <!-- Grade Level -->
            <label>
                Grade Level

                <input
                    type="text"
                    name="grade_level"
                    maxlength="60"
                    placeholder="Form 4"
                    value="<?= h($grade) ?>"
                    required
                >
            </label>

            <!-- Group -->
            <label>
                Group

                <input
                    type="text"
                    name="class_group"
                    maxlength="30"
                    pattern="[A-Za-z0-9_-]{1,30}"
                    placeholder="A"
                    value="<?= h($group) ?>"
                    required
                >
            </label>

            <!-- Academic Year -->
            <label>
                Academic Year

                <input
                    type="number"
                    name="academic_year"
                    min="2000"
                    max="2100"
                    value="<?= h($yearRaw) ?>"
                    required
                >
            </label>

            <!-- Class Tutor / Teacher -->
            <label>
                Class Tutor / Teacher

                <input
                    type="text"
                    name="class_teacher_id"
                    list="tutors_list"
                    placeholder="Search or select tutor ID (e.g. STF001)"
                    value="<?= h($classTeacherId) ?>"
                    required
                >

                <datalist id="tutors_list">
                    <?php foreach ($tutors as $t): ?>
                        <option value="<?= h($t['staff_id']) ?>">
                            <?= h(
                                $t['staff_name'] .
                                ' (' . $t['staff_role'] . ')'
                            ) ?>
                        </option>
                    <?php endforeach; ?>
                </datalist>
            </label>

            <!-- Enroll Students Header -->
            <div style="margin-bottom: 8px;
                        display: flex;
                        justify-content: space-between;
                        align-items: center;">

                <label style="margin: 0; font-weight: bold;">
                    Enroll Students
                </label>

                <input
                    type="text"
                    id="studentSearch"
                    placeholder="Filter students..."
                    onkeyup="filterStudents()"
                    style="height: 32px;
                           width: 200px;
                           padding: 4px 10px;
                           font-size: 13px;
                           margin: 0;"
                >
            </div>

            <!-- Student List -->
            <div id="studentListContainer">

                <?php if (empty($students)): ?>

                    <p style="color: var(--am-note, #aaa); margin: 0;">
                        No students available.
                    </p>

                <?php else: ?>

                    <?php foreach ($students as $s): ?>

                        <label
                            class="student-item"
                            data-name="<?= h(
                                strtolower(
                                    $s['student_id'] . ' ' .
                                    $s['student_name']
                                )
                            ) ?>"
                        >

                            <span>
                                <?= h(
                                    $s['student_id'] .
                                    ' - ' .
                                    $s['student_name']
                                ) ?>
                            </span>

                            <input
                                type="checkbox"
                                name="students[]"
                                value="<?= h($s['student_id']) ?>"
                                <?= in_array(
                                    $s['student_id'],
                                    $selectedStudents,
                                    true
                                ) ? 'checked' : '' ?>
                            >

                        </label>

                    <?php endforeach; ?>

                <?php endif; ?>

            </div>

            <!-- Buttons -->
            <div style="display: flex;
                        gap: 12px;
                        margin-top: 24px;">

                <button
                    type="submit"
                    style="flex: 1; height: 42px;"
                >
                    Save Class
                </button>

                <a
                    href="<?= h(url('class_management/index.php')) ?>"
                    class="button button-outline"
                    style="flex: 1;
                           height: 42px;
                           text-align: center;
                           display: inline-flex;
                           align-items: center;
                           justify-content: center;
                           text-decoration: none;"
                >
                    Cancel
                </a>

            </div>

        </form>

    </section>

</div>

<script>
function filterStudents() {

    var input = document.getElementById('studentSearch');
    var filter = input.value.toLowerCase();

    var items = document.querySelectorAll('.student-item');

    items.forEach(function(item) {

        var text = item.getAttribute('data-name');

        if (text.indexOf(filter) > -1) {
            item.style.display = 'flex';
        } else {
            item.style.display = 'none';
        }

    });

}
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>