<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/role_check.php';

allow_roles('admin');

$id = trim($_GET['id'] ?? $_POST['class_id'] ?? '');

$stmt = $pdo->prepare("SELECT * FROM classes WHERE class_id = ?");
$stmt->execute([$id]);
$class = $stmt->fetch();

if (!$class) {
    http_response_code(404);
    exit('Class not found.');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $grade = trim($_POST['grade_level'] ?? '');
    $section = trim($_POST['section'] ?? '');
    $year = (int)($_POST['academic_year'] ?? 0);

    if ($grade === '' || strlen($grade) > 60) {
        $errors[] = 'Invalid grade level.';
    }
    if (strlen($section) > 30) {
        $errors[] = 'Group name is too long.';
    }
    if ($year < 2000 || $year > 2100) {
        $errors[] = 'Invalid academic year.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare("
            UPDATE classes
            SET grade_level = ?, section = ?, academic_year = ?
            WHERE class_id = ?
        ");
        $stmt->execute([$grade, $section ?: null, $year, $id]);

        notice('Class updated successfully.');
        go('class_management/view_class.php?id=' . urlencode($id));
    }

    $class['grade_level'] = $grade;
    $class['section'] = $section;
    $class['academic_year'] = $year;
}

$pageTitle = 'Edit Class';
require __DIR__ . '/../includes/header.php';
?>

<div style="max-width: 600px; margin: 0 auto;">
    <div style="margin-bottom: 24px;">
        <h1 style="margin: 0;">Edit Class <?= h($id) ?></h1>
        <p style="margin: 4px 0 0 0;">Update tuition class information.</p>
    </div>

    <?php foreach ($errors as $error): ?>
        <p class="error" style="text-align: center; background: rgba(255,107,107,0.1); padding: 12px; border-radius: 8px; margin-bottom: 16px; color: #ff6b6b;"><?= h($error) ?></p>
    <?php endforeach; ?>

    <section class="panel" style="padding: 28px;">
    <form method="post">
        <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
        <input type="hidden" name="class_id" value="<?= h($id) ?>">

        <label>Grade Level
            <input name="grade_level" maxlength="60"
                   value="<?= h($class['grade_level']) ?>" required>
        </label>

        <label>Group
            <input name="section" maxlength="30"
                   placeholder="e.g. Group A"
                   value="<?= h($class['section'] ?? '') ?>">
        </label>

        <label>Academic Year
            <input type="number" name="academic_year"
                   min="2000" max="2100"
                   value="<?= h($class['academic_year']) ?>" required>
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