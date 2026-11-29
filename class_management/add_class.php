
<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/role_check.php';

allow_roles('admin');

$errors = [];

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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $id = trim($_POST['class_id'] ?? '');
    $grade = trim($_POST['grade_level'] ?? '');
    $group = trim($_POST['class_group'] ?? '');
    $year = (int)($_POST['academic_year'] ?? 0);
    $classTeacherId = trim($_POST['class_teacher_id'] ?? '') ?: null;
    $selectedStudents = $_POST['students'] ?? [];

    // Validate Class ID
    if (!preg_match('/^[A-Za-z0-9_-]{1,12}$/', $id)) {
        $errors[] = 'Invalid Class ID.';
    }

    // Validate Grade Level
    if ($grade === '' || strlen($grade) > 60) {
        $errors[] = 'Enter a valid grade level.';
    }

    // Validate Group
    if (strlen($group) > 30) {
        $errors[] = 'Group name is too long.';
    }

    // Validate Academic Year
    if ($year < 2000 || $year > 2100) {
        $errors[] = 'Enter a valid academic year.';
    }

    // Validate selected tutor
    if ($classTeacherId !== null) {
        $tutorStmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM staff
            WHERE staff_id = ?
        ");
        $tutorStmt->execute([$classTeacherId]);

        if (!$tutorStmt->fetchColumn()) {
            $errors[] = 'Selected tutor does not exist.';
        }
    }

    // Validate selected students
    if (!is_array($selectedStudents)) {
        $selectedStudents = [];
        $errors[] = 'Invalid student selection.';
    } else {
        $selectedStudents = array_unique(
            array_filter($selectedStudents, 'is_string')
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

            $studentStmt->execute(array_values($selectedStudents));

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
                $group ?: null,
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

            notice('Class added successfully with assigned tutor and students.');
            go('class_management/index.php');

        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $errors[] = 'Unable to add class. The Class ID may already exist or the selected data is invalid.';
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
    <?php foreach ($errors as $error): ?>
        <p class="error"
           style="text-align: center;
                  background: rgba(255,107,107,0.1);
                  padding: 12px;
                  border-radius: 8px;
                  margin-bottom: 16px;
                  color: #ff6b6b;">
            <?= h($error) ?>
        </p>
    <?php endforeach; ?>

    <section class="panel" style="padding: 28px;">

        <form method="post">

            <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">

            <!-- Class ID -->
            <label>
                Class ID

                <input
                    type="text"
                    name="class_id"
                    maxlength="12"
                    placeholder="CLS011"
                    value="<?= h($_POST['class_id'] ?? '') ?>"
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
                    value="<?= h($_POST['grade_level'] ?? '') ?>"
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
                    placeholder="A"
                    value="<?= h($_POST['class_group'] ?? '') ?>"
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
                    value="<?= h($_POST['academic_year'] ?? date('Y')) ?>"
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
                    placeholder="Search or select tutor..."
                    value="<?= h($_POST['class_teacher_id'] ?? '') ?>"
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
                                    $_POST['students'] ?? [],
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
