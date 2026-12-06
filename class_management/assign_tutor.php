<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/role_check.php';

allow_roles('admin');

$id = trim((string) ($_GET['id'] ?? $_POST['class_id'] ?? ''));

$stmt = $pdo->prepare("
    SELECT c.*, s.staff_name
    FROM classes c
    LEFT JOIN staff s ON s.staff_id = c.class_teacher_id
    WHERE c.class_id = ?
");
$stmt->execute([$id]);
$class = $stmt->fetch();

if (!$class) {
    http_response_code(404);
    exit('Class not found.');
}

$errors = [];
$success = '';
$staffKeyword = trim((string) ($_GET['staff_keyword'] ?? ''));

if ($staffKeyword !== '' && (strlen($staffKeyword) > 100 || !preg_match('/^[A-Za-z0-9 _.-]+$/', $staffKeyword))) {
    $errors[] = 'Search keyword must be 1 to 100 characters using letters, numbers, spaces, dots, hyphens, or underscores only.';
    $staffKeyword = '';
}

$staffId = trim((string) ($_POST['staff_id'] ?? ($class['class_teacher_id'] ?? '')));

// Handle tutor assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $staffId = trim((string) ($_POST['staff_id'] ?? ''));

    if ($staffId === '') {
        $errors[] = 'Please select a tutor.';
    } elseif (!preg_match('/^[A-Za-z0-9_-]{1,12}$/', $staffId)) {
        $errors[] = 'Invalid Tutor ID format.';
    } else {
        $chkStaff = $pdo->prepare("
            SELECT staff_id, staff_name
            FROM staff
            WHERE staff_id = ?
            LIMIT 1
        ");
        $chkStaff->execute([$staffId]);
        $selectedStaffRow = $chkStaff->fetch(PDO::FETCH_ASSOC);

        if (!$selectedStaffRow) {
            $errors[] = 'Selected tutor "' . $staffId . '" does not exist.';
        }
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                UPDATE classes
                SET class_teacher_id = ?
                WHERE class_id = ?
            ");
            $stmt->execute([$staffId, $id]);

            $pdo->commit();

            $success = 'Assigned tutor "' . ($selectedStaffRow['staff_name'] ?? $staffId) . '" to class "' . $id . '".';
            if (function_exists('notice')) {
                notice($success);
            }
            if (function_exists('am_flash')) {
                am_flash($success, 'success');
            }
            if (function_exists('go')) {
                go('class_management/view_class.php?id=' . urlencode($id));
            }

        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}

// Fetch staff with search filter
$staffQuery = "
    SELECT staff_id, staff_name, staff_role
    FROM staff
";

$params = [];

if ($staffKeyword !== '') {
    $staffQuery .= "
        WHERE (
            LOWER(staff_name) LIKE ?
            OR LOWER(staff_role) LIKE ?
        )
    ";

    $kw = '%' . strtolower($staffKeyword) . '%';

    $params[] = $kw;
    $params[] = $kw;
}

$staffQuery .= " ORDER BY staff_name";

$stmtStaff = $pdo->prepare($staffQuery);
$stmtStaff->execute($params);
$staff = $stmtStaff->fetchAll();

// Automatically select tutor if search returns exactly one result
$autoSelectedStaffId = '';

if ($staffKeyword !== '' && count($staff) === 1) {
    $autoSelectedStaffId = $staff[0]['staff_id'];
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

        <form method="get" class="tutor-search-form" novalidate>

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
                    maxlength="100"
                    pattern="[A-Za-z0-9 _.-]+"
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

            <label>
                Select Tutor

                <select name="staff_id" class="tutor-select" required>

                    <option value="">Select Tutor</option>

                    <?php foreach ($staff as $s): ?>

                        <?php
                        $isSelected = false;
                        if ($autoSelectedStaffId !== '') {
                            $isSelected = ($autoSelectedStaffId === $s['staff_id']);
                        } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
                            $isSelected = ($staffId === $s['staff_id']);
                        } else {
                            $isSelected = (($class['class_teacher_id'] ?? '') === $s['staff_id']);
                        }
                        ?>

                        <option
                            value="<?= h($s['staff_id']) ?>"
                            <?= $isSelected ? 'selected' : '' ?>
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
                    class="button button-outline tutor-cancel-button"
                >
                    Cancel
                </a>

            </div>

        </form>

    </section>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>