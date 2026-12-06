<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/role_check.php';

allow_roles('admin');

$id = trim((string) ($_GET['id'] ?? $_POST['class_id'] ?? ''));

$stmt = $pdo->prepare("SELECT * FROM classes WHERE class_id = ?");
$stmt->execute([$id]);
$class = $stmt->fetch();

if (!$class) {
    http_response_code(404);
    exit('Class not found.');
}

$errors = [];
$success = '';

$grade = trim((string) ($class['grade_level'] ?? ''));
$section = trim((string) ($class['section'] ?? ''));
$yearRaw = trim((string) ($class['academic_year'] ?? date('Y')));
$year = preg_match('/^\d+$/', $yearRaw) ? (int) $yearRaw : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $grade = trim((string) ($_POST['grade_level'] ?? ''));
    $section = trim((string) ($_POST['section'] ?? ''));
    $yearRaw = trim((string) ($_POST['academic_year'] ?? ''));
    $year = preg_match('/^\d+$/', $yearRaw) ? (int) $yearRaw : 0;

    if ($grade === '') {
        $errors[] = 'Grade Level is required.';
    } elseif (strlen($grade) > 60) {
        $errors[] = 'Grade Level must not exceed 60 characters.';
    } elseif (!preg_match('/^[A-Za-z0-9]+$/', $grade)) {
        $errors[] = 'Grade Level can only contain letters and numbers.';
    }

    if ($section === '') {
        $errors[] = 'Group is required.';
    } elseif (strlen($section) > 30) {
        $errors[] = 'Group must not exceed 30 characters.';
    } elseif (!preg_match('/^[A-Za-z0-9]+$/', $section)) {
        $errors[] = 'Group can only contain letters and numbers.';
    }

    if ($yearRaw === '') {
        $errors[] = 'Academic Year is required.';
    } elseif (!preg_match('/^\d{4}$/', $yearRaw) || $year < 2000 || $year > 2100) {
        $errors[] = 'Academic Year can only contain digits (4-digit year between 2000 and 2100).';
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                UPDATE classes
                SET grade_level = ?, section = ?, academic_year = ?
                WHERE class_id = ?
            ");
            $stmt->execute([$grade, $section, $year, $id]);

            $pdo->commit();

            $success = 'Class "' . $id . '" updated successfully.';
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

    $class['grade_level'] = $grade;
    $class['section'] = $section;
    $class['academic_year'] = $yearRaw !== '' ? $yearRaw : $class['academic_year'];
}

$pageTitle = 'Edit Class';
require __DIR__ . '/../includes/header.php';
?>

<div style="max-width: 600px; margin: 0 auto;">
    <div style="margin-bottom: 24px;">
        <h1 style="margin: 0;">Edit Class <?= h($id) ?></h1>
        <p style="margin: 4px 0 0 0;">Update tuition class information.</p>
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
        <input type="hidden" name="class_id" value="<?= h($id) ?>">

        <label>Grade Level (letters and numbers only)
            <input type="text" name="grade_level" maxlength="60"
                   pattern="[A-Za-z0-9]+"
                   placeholder="Form4"
                   value="<?= h($class['grade_level'] ?? '') ?>" required>
        </label>

        <label>Group (letters and numbers only)
            <input type="text" name="section" maxlength="30"
                   pattern="[A-Za-z0-9]+"
                   placeholder="GroupA"
                   value="<?= h($class['section'] ?? '') ?>" required>
        </label>

        <label>Academic Year (digits only)
            <input type="text" name="academic_year"
                   inputmode="numeric"
                   pattern="\d{4}"
                   minlength="4" maxlength="4"
                   placeholder="2026"
                   value="<?= h($class['academic_year'] ?? date('Y')) ?>" required>
        </label>

        <div style="display: flex; gap: 12px; margin-top: 24px;">
            <button type="submit" style="flex: 1;">Update Class</button>
            <a href="<?= h(url('class_management/view_class.php?id=' . urlencode($id))) ?>" class="button button-outline" style="flex: 1; text-align: center; display: inline-flex; align-items: center; justify-content: center;">
                Cancel
            </a>
        </div>
    </form>
    </section>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>