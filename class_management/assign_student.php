<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/role_check.php';

allow_roles('admin');

$id = trim((string) ($_GET['id'] ?? $_POST['class_id'] ?? ''));

$stmt = $pdo->prepare("
    SELECT *
    FROM classes
    WHERE class_id = ?
");
$stmt->execute([$id]);
$class = $stmt->fetch();

if (!$class) {
    http_response_code(404);
    exit('Class not found.');
}

$errors = [];
$success = '';
$studentKeyword = trim((string) ($_GET['student_keyword'] ?? ''));

if ($studentKeyword !== '' && (strlen($studentKeyword) > 100 || !preg_match('/^[A-Za-z0-9 _.-]+$/', $studentKeyword))) {
    $errors[] = 'Search keyword must be 1 to 100 characters using letters, numbers, spaces, dots, hyphens, or underscores only.';
    $studentKeyword = '';
}


// Handle student enrolment and removal
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $studentId = trim((string) ($_POST['student_id'] ?? ''));
    $action = trim((string) ($_POST['action'] ?? ''));

    if ($studentId === '') {
        $errors[] = 'Please select a student.';
    } elseif (!preg_match('/^[A-Za-z0-9_-]{1,12}$/', $studentId)) {
        $errors[] = 'Invalid Student ID format.';
    }

    if (!in_array($action, ['enrol', 'remove'], true)) {
        $errors[] = 'Invalid action requested.';
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                SELECT student_id, student_name
                FROM students
                WHERE student_id = ?
                FOR UPDATE
            ");
            $stmt->execute([$studentId]);
            $studentRow = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$studentRow) {
                throw new RuntimeException('Student "' . $studentId . '" not found.');
            }

            if ($action === 'enrol') {
                $chkEnrol = $pdo->prepare("
                    SELECT 1
                    FROM student_enrolments
                    WHERE student_id = ?
                    AND class_id = ?
                    LIMIT 1
                ");
                $chkEnrol->execute([$studentId, $id]);

                if ($chkEnrol->fetchColumn()) {
                    throw new RuntimeException('Student "' . $studentRow['student_name'] . '" is already enrolled in class "' . $id . '".');
                }

                $stmt = $pdo->prepare("
                    INSERT INTO student_enrolments
                        (student_id, class_id)
                    VALUES (?, ?)
                ");
                $stmt->execute([$studentId, $id]);

                $stmt = $pdo->prepare("
                    UPDATE students
                    SET student_class = COALESCE(student_class, ?)
                    WHERE student_id = ?
                ");
                $stmt->execute([$id, $studentId]);

                $success = 'Enrolled "' . $studentRow['student_name'] . '" (' . $studentId . ') into class "' . $id . '".';
            } elseif ($action === 'remove') {
                $stmt = $pdo->prepare("
                    DELETE FROM student_enrolments
                    WHERE student_id = ?
                    AND class_id = ?
                ");
                $stmt->execute([$studentId, $id]);

                if ($stmt->rowCount() === 0) {
                    throw new RuntimeException('Student "' . $studentRow['student_name'] . '" is not enrolled in class "' . $id . '".');
                }

                $stmt = $pdo->prepare("
                    UPDATE students
                    SET student_class = (
                        SELECT MIN(class_id)
                        FROM student_enrolments
                        WHERE student_id = ?
                    )
                    WHERE student_id = ?
                    AND student_class = ?
                ");
                $stmt->execute([$studentId, $studentId, $id]);

                $success = 'Removed "' . $studentRow['student_name'] . '" (' . $studentId . ') from class "' . $id . '".';
            }

            $pdo->commit();

            if (function_exists('notice')) {
                notice($success);
            }
            if (function_exists('am_flash')) {
                am_flash($success, 'success');
            }
            if (function_exists('go')) {
                go(
                    'class_management/assign_student.php?id=' .
                    urlencode($id)
                );
            }

        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $errors[] = $e instanceof RuntimeException
                ? $e->getMessage()
                : 'Database error: ' . $e->getMessage();
        }
    }
}


// Fetch available students with search filter
$availableQuery = "
    SELECT s.student_id, s.student_name
    FROM students s
    WHERE NOT EXISTS (
        SELECT 1
        FROM student_enrolments e
        WHERE e.student_id = s.student_id
        AND e.class_id = ?
    )
";

$params = [$id];

if ($studentKeyword !== '') {

    $availableQuery .= "
        AND (
            LOWER(s.student_id) LIKE ?
            OR LOWER(s.student_name) LIKE ?
        )
    ";

    $kw = '%' . strtolower($studentKeyword) . '%';

    $params[] = $kw;
    $params[] = $kw;
}

$availableQuery .= " ORDER BY s.student_name";

$stmtAvail = $pdo->prepare($availableQuery);
$stmtAvail->execute($params);

$available = $stmtAvail->fetchAll();


// Automatically select student if search returns exactly one result
$autoSelectedStudentId = '';

if ($studentKeyword !== '' && count($available) === 1) {
    $autoSelectedStudentId = $available[0]['student_id'];
}


// Fetch currently enrolled students
$stmtEnrolled = $pdo->prepare("
    SELECT s.student_id, s.student_name
    FROM student_enrolments e
    JOIN students s
        ON s.student_id = e.student_id
    WHERE e.class_id = ?
    ORDER BY s.student_name
");

$stmtEnrolled->execute([$id]);

$enrolled = $stmtEnrolled->fetchAll();


$pageTitle = 'Assign Students';

require __DIR__ . '/../includes/header.php';
?>


<div class="assign-student-container">

    <!-- Page Heading -->

    <div class="assign-student-heading">

        <h1 class="assign-student-title">
            Assign Students — <?= h($id) ?>
        </h1>

        <p class="assign-student-subtext">
            Search, enrol, and manage students for this class.
        </p>

    </div>


    <!-- Error & Success Messages -->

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


    <!-- Enrol Student Panel -->

    <section class="panel assign-student-panel">

        <h3 class="assign-student-section-title">
            Enrol Student
        </h3>


        <!-- Search Available Students Form -->

        <form method="get" class="student-search-form" novalidate>

            <input
                type="hidden"
                name="id"
                value="<?= h($id) ?>"
            >

            <div class="student-search-input-wrapper">

                <input
                    type="text"
                    name="student_keyword"
                    maxlength="100"
                    pattern="[A-Za-z0-9 _.-]+"
                    value="<?= h($studentKeyword) ?>"
                    placeholder="Search by ID or Name"
                    class="student-search-input"
                >

            </div>


            <!-- Search Button -->

            <button
                type="submit"
                class="student-search-button"
                title="Search"
                aria-label="Search students"
            >

                <svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2.5"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                >

                    <circle cx="11" cy="11" r="8"></circle>

                    <line
                        x1="21"
                        y1="21"
                        x2="16.65"
                        y2="16.65"
                    ></line>

                </svg>

            </button>


            <!-- Reset Button -->

            <?php if ($studentKeyword !== ''): ?>

                <a
                    href="<?= h(url('class_management/assign_student.php?id=' . urlencode($id))) ?>"
                    class="button button-outline student-reset-button"
                >
                    Reset
                </a>

            <?php endif; ?>

        </form>


        <!-- Enrol Student Form -->

        <form method="post" novalidate>

            <input
                type="hidden"
                name="csrf"
                value="<?= h(csrf()) ?>"
            >

            <input
                type="hidden"
                name="class_id"
                value="<?= h($id) ?>"
            >

            <input
                type="hidden"
                name="action"
                value="enrol"
            >


            <label>
                Select Student

                <select
                    name="student_id"
                    required
                    class="student-select"
                >

                    <option value="">
                        Select Student
                    </option>

                    <?php foreach ($available as $student): ?>

                        <option
                            value="<?= h($student['student_id']) ?>"
                            <?= (
                                $autoSelectedStudentId === $student['student_id']
                            ) ? 'selected' : '' ?>
                        >

                            <?= h($student['student_id']) ?>
- <?= h($student['student_name']) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </label>


            <button
                type="submit"
                class="student-enrol-button"
            >
                Enrol Student
            </button>

        </form>

    </section>


    <!-- Currently Enrolled Students -->

    <div class="enrolled-heading">

        <h2>
            Currently Enrolled Students
        </h2>

    </div>


    <section class="panel enrolled-panel">

        <div class="table-wrap">

            <table>

                <thead>

                    <tr>
                        <th>Student ID</th>
                        <th>Name</th>
                        <th class="enrolled-action-th">
                            Action
                        </th>
                    </tr>

                </thead>


                <tbody>

                    <?php if (empty($enrolled)): ?>

                        <tr>

                            <td
                                colspan="3"
                                class="enrolled-empty-td"
                            >
                                No students enrolled yet.
                            </td>

                        </tr>

                    <?php else: ?>

                        <?php foreach ($enrolled as $student): ?>

                            <tr>

                                <td>
                                    <?= h($student['student_id']) ?>
                                </td>

                                <td>
                                    <?= h($student['student_name']) ?>
                                </td>

                                <td class="enrolled-action-td">

                                    <form
                                        method="post"
                                        onsubmit="return confirm('Remove this enrolment?')"
                                        class="student-remove-form"
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf"
                                            value="<?= h(csrf()) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="class_id"
                                            value="<?= h($id) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="student_id"
                                            value="<?= h($student['student_id']) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="remove"
                                        >

                                        <button
                                            type="submit"
                                            class="button student-remove-button"
                                        >
                                            Remove
                                        </button>

                                    </form>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>


    <!-- Back to Class Details -->

    <div class="student-back-wrapper">

        <a
            href="<?= h(url('class_management/view_class.php?id=' . urlencode($id))) ?>"
            class="button button-outline student-back-button"
        >
            Back to Class Details
        </a>

    </div>

</div>


<?php require __DIR__ . '/../includes/footer.php'; ?>