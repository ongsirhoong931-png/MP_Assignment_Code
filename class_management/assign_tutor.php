<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/role_check.php';

allow_roles('admin');

$id = trim($_GET['id'] ?? $_POST['class_id'] ?? '');

$stmt =$pdo->prepare("
    SELECT c.*, s.staff_name
    FROM classes c
    LEFT JOIN staff s ON s.staff_id = c.class_teacher_id
    WHERE c.class_id = ?
");
$stmt->execute([$id]);
$class =$stmt->fetch();

if (!$class) {
    http_response_code(404);
    exit('Class not found.');
}

$error = '';
$staffKeyword = trim($_GET['staff_keyword'] ?? '');

// Handle tutor assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $staffId = trim($_POST['staff_id'] ?? '');

    $allStaff =$pdo->query("
        SELECT staff_id FROM staff
    ")->fetchAll(PDO::FETCH_COLUMN);

    if ($staffId !== '' && !in_array($staffId, $allStaff, true)) {$error = 'Invalid staff member.';
    } else {
        try {
            $stmt =$pdo->prepare("
                UPDATE classes
                SET class_teacher_id = ?
                WHERE class_id = ?
            ");

            $stmt->execute([$staffId ?: null, $id]);

            notice('Class tutor assignment updated.');
            go('class_management/view_class.php?id=' . urlencode($id));

        } catch (PDOException $e) {$error = 'Unable to assign tutor.';
        }
    }
}

// Fetch staff with search filter
$staffQuery = "
    SELECT staff_id, staff_name, staff_role
    FROM staff
";

$params = [];

if ($staffKeyword !== '') {$staffQuery .= "
        WHERE (
            LOWER(staff_name) LIKE ?
            OR LOWER(staff_role) LIKE ?
        )
    ";

    $kw = '\%' . strtolower($staffKeyword) . '%';

    $params[] =$kw;
    $params[] =$kw;
}

$staffQuery .= " ORDER BY staff_name";

$stmtStaff = $pdo->prepare($staffQuery);
$stmtStaff->execute($params);
$staff =$stmtStaff->fetchAll();

// Automatically select tutor if search returns exactly one result
$autoSelectedStaffId = '';

if ($staffKeyword !== '' && count($staff) === 1) {
    $autoSelectedStaffId =$staff[0]['staff_id'];
}

$pageTitle = 'Assign Tutor';

require __DIR__ . '/../includes/header.php';
?>

<div class="assign-tutor-container">

    <div class="assign-tutor-header">
        <h1>Assign Tutor to Class</h1>

        <p class="assign-tutor-subtext">
            Search and assign a class tutor for <?= h($id) ?>.
        </p>
    </div>

    <?php if ($error): ?>
        <p class="error assign-tutor-error">
            <?= h($error) ?>
        </p>
    <?php endif; ?>

    <section class="panel assign-tutor-panel">

        <!-- Class Information -->

        <p class="assign-tutor-info-group">
            <strong>Class ID:</strong><br>
            <?= h($class['class_id']) ?>
        </p>

        <p class="assign-tutor-info-group">
            <strong>Grade:</strong><br>
            <?= h($class['grade_level']) ?>
        </p>

        <p class="assign-tutor-info-group-last">
            <strong>Current Tutor:</strong><br>
            <?= h($class['staff_name'] ?? 'Not Assigned') ?>
        </p>


        <!-- Search Tutors -->

        <form method="get" class="tutor-search-form">

            <input
                type="hidden"
                name="id"
                value="<?= h($id) ?>"
            >

            <label class="tutor-search-label">
                Search Tutors
            </label>

            <div class="tutor-search-row">

                <input
                    type="text"
                    name="staff_keyword"
                    value="<?= h($staffKeyword) ?>"
                    placeholder="Search by Name or Role"
                    class="tutor-search-input"
                >

                <button
                    type="submit"
                    class="tutor-search-button"
                    title="Search"
                    aria-label="Search tutors"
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
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                </button>

                <?php if ($staffKeyword !== ''): ?>

                    <a
                        href="<?= h(url('class_management/assign_tutor.php?id=' . urlencode($id))) ?>"
                        class="button button-outline tutor-reset-button"
                    >
                        Reset
                    </a>

                <?php endif; ?>

            </div>

        </form>


        <!-- Select Tutor -->

        <form method="post">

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

            <label>
                Select Tutor

                <select name="staff_id" class="tutor-select">

                    <option value="">Not Assigned</option>

                    <?php foreach ($staff as$s): ?>

                        <option
                            value="<?= h($s['staff_id']) ?>"
                            <?= (
                                $autoSelectedStaffId !== ''
                                ? $autoSelectedStaffId ===$s['staff_id']
                                : $class['class_teacher_id'] ===$s['staff_id']
                            ) ? 'selected' : '' ?>
                        >
                            <?= h($s['staff_name']) ?>
                            (<?= h($s['staff_role']) ?>)
                        </option>

                    <?php endforeach; ?>

                </select>
            </label>


            <!-- Action Buttons -->

            <div class="tutor-action-buttons">

                <button type="submit">
                    Save Tutor Assignment
                </button>

                <a
                    href="<?= h(url('class_management/view_class.php?id=' . urlencode($id))) ?>"
                    class="button button-outline tutor-cancel