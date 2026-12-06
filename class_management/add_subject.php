<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/role_check.php';

allow_roles('admin');

$errors = [];
$success = '';

$id = trim((string) ($_POST['subject_id'] ?? ''));
$code = trim((string) ($_POST['subject_code'] ?? ''));
$name = trim((string) ($_POST['subject_name'] ?? ''));
$department = trim((string) ($_POST['department'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    if ($id === '') {
        $errors[] = 'Subject ID is required.';
    } elseif (!preg_match('/^[A-Za-z0-9_-]{1,12}$/', $id)) {
        $errors[] = 'Subject ID must be 1 to 12 characters using letters, numbers, hyphens, or underscores only.';
    }

    if ($code === '') {
        $errors[] = 'Subject Code is required.';
    } elseif (!preg_match('/^[A-Za-z0-9_-]{1,30}$/', $code)) {
        $errors[] = 'Subject Code must be 1 to 30 characters using letters, numbers, hyphens, or underscores only.';
    }

    if ($name === '') {
        $errors[] = 'Subject Name is required.';
    } elseif (strlen($name) > 180) {
        $errors[] = 'Subject Name must not exceed 180 characters.';
    } elseif (!preg_match('/^[A-Za-z ]+$/', $name)) {
        $errors[] = 'Subject Name can only contain alphabet letters.';
    }

    if ($department === '') {
        $errors[] = 'Department is required.';
    } elseif (strlen($department) > 120) {
        $errors[] = 'Department must not exceed 120 characters.';
    } elseif (!preg_match('/^[A-Za-z ]+$/', $department)) {
        $errors[] = 'Department can only contain alphabet letters.';
    }

    if (!$errors) {
        try {
            $chkId = $pdo->prepare("SELECT 1 FROM subjects WHERE subject_id = ? LIMIT 1");
            $chkId->execute([$id]);
            if ($chkId->fetchColumn()) {
                $errors[] = 'Subject ID "' . $id . '" already exists.';
            }

            if (!$errors) {
                $chkCode = $pdo->prepare("SELECT 1 FROM subjects WHERE subject_code = ? LIMIT 1");
                $chkCode->execute([$code]);
                if ($chkCode->fetchColumn()) {
                    $errors[] = 'Subject Code "' . $code . '" already exists.';
                }
            }

            if (!$errors) {
                $pdo->beginTransaction();

                $stmt = $pdo->prepare("
                    INSERT INTO subjects
                    (subject_id, subject_name, subject_code, department)
                    VALUES (?, ?, ?, ?)
                ");
                $stmt->execute([
                    $id,
                    $name,
                    $code,
                    $department
                ]);

                $pdo->commit();

                $success = 'Subject "' . $name . '" (' . $id . ') added successfully.';
                if (function_exists('notice')) {
                    notice($success);
                }
                if (function_exists('am_flash')) {
                    am_flash($success, 'success');
                }
                if (function_exists('go')) {
                    go('class_management/subjects.php');
                }

                $id = '';
                $code = '';
                $name = '';
                $department = '';
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}

$pageTitle = 'Add Subject';
require __DIR__ . '/../includes/header.php';
?>

<div style="max-width: 600px; margin: 0 auto;">
    <div style="margin-bottom: 24px;">
        <h1 style="margin: 0;">Add Subject</h1>
        <p style="margin: 4px 0 0 0;">Create a new subject entry.</p>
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

        <label>Subject ID
            <input type="text" name="subject_id" maxlength="12"
                   pattern="[A-Za-z0-9_-]{1,12}"
                   placeholder="SUB011"
                   value="<?= h($id) ?>" required>
        </label>

        <label>Subject Code
            <input type="text" name="subject_code" maxlength="30"
                   pattern="[A-Za-z0-9_-]{1,30}"
                   placeholder="MATH"
                   value="<?= h($code) ?>" required>
        </label>

        <label>Subject Name (alphabet only)
            <input type="text" name="subject_name" maxlength="180"
                   pattern="[A-Za-z ]+"
                   placeholder="Mathematics"
                   value="<?= h($name) ?>" required>
        </label>

        <label>Department (alphabet only)
            <input type="text" name="department" maxlength="120"
                   pattern="[A-Za-z ]+"
                   placeholder="Science and Mathematics"
                   value="<?= h($department) ?>" required>
        </label>

        <div style="display: flex; gap: 12px; margin-top: 24px;">
            <button type="submit" style="flex: 1;">Save Subject</button>
            <a href="<?= h(url('class_management/subjects.php')) ?>" class="button button-outline" style="flex: 1; text-align: center; display: inline-flex; align-items: center; justify-content: center;">
                Cancel
            </a>
        </div>
    </form>
    </section>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>