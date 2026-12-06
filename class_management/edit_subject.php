<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/role_check.php';

allow_roles('admin');

$id = trim((string) ($_GET['id'] ?? $_POST['subject_id'] ?? ''));

$stmt = $pdo->prepare("SELECT * FROM subjects WHERE subject_id = ?");
$stmt->execute([$id]);
$subject = $stmt->fetch();

if (!$subject) {
    http_response_code(404);
    exit('Subject not found.');
}

$errors = [];
$success = '';

$name = trim((string) ($subject['subject_name'] ?? ''));
$code = trim((string) ($subject['subject_code'] ?? ''));
$department = trim((string) ($subject['department'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $name = trim((string) ($_POST['subject_name'] ?? ''));
    $code = trim((string) ($_POST['subject_code'] ?? ''));
    $department = trim((string) ($_POST['department'] ?? ''));

    if ($name === '') {
        $errors[] = 'Subject Name is required.';
    } elseif (strlen($name) > 180) {
        $errors[] = 'Subject Name must not exceed 180 characters.';
    } elseif (!preg_match('/^[A-Za-z ]+$/', $name)) {
        $errors[] = 'Subject Name can only contain alphabet letters.';
    }

    if ($code === '') {
        $errors[] = 'Subject Code is required.';
    } elseif (!preg_match('/^[A-Za-z0-9_-]{1,30}$/', $code)) {
        $errors[] = 'Subject Code must be 1 to 30 characters using letters, numbers, hyphens, or underscores only.';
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
            $chkCode = $pdo->prepare("
                SELECT 1
                FROM subjects
                WHERE subject_code = ? AND subject_id <> ?
                LIMIT 1
            ");
            $chkCode->execute([$code, $id]);
            if ($chkCode->fetchColumn()) {
                $errors[] = 'Subject Code "' . $code . '" is already in use by another subject.';
            }

            if (!$errors) {
                $pdo->beginTransaction();

                $stmt = $pdo->prepare("
                    UPDATE subjects
                    SET subject_name = ?, subject_code = ?, department = ?
                    WHERE subject_id = ?
                ");
                $stmt->execute([
                    $name,
                    $code,
                    $department,
                    $id
                ]);

                $pdo->commit();

                $success = 'Subject "' . $name . '" (' . $id . ') updated successfully.';
                if (function_exists('notice')) {
                    notice($success);
                }
                if (function_exists('am_flash')) {
                    am_flash($success, 'success');
                }
                if (function_exists('go')) {
                    go('class_management/subjects.php');
                }
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }

    $subject['subject_name'] = $name;
    $subject['subject_code'] = $code;
    $subject['department'] = $department;
}

$pageTitle = 'Edit Subject';
require __DIR__ . '/../includes/header.php';
?>

<div style="max-width: 600px; margin: 0 auto;">
    <div style="margin-bottom: 24px;">
        <h1 style="margin: 0;">Edit Subject — <?= h($id) ?></h1>
        <p style="margin: 4px 0 0 0;">Update subject details and information.</p>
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
        <input type="hidden" name="subject_id" value="<?= h($id) ?>">

        <label>Subject Name (alphabet only)
            <input type="text" name="subject_name" maxlength="180"
                   pattern="[A-Za-z ]+"
                   placeholder="Mathematics"
                   value="<?= h($subject['subject_name'] ?? '') ?>" required>
        </label>

        <label>Subject Code
            <input type="text" name="subject_code" maxlength="30"
                   pattern="[A-Za-z0-9_-]{1,30}"
                   placeholder="MATH"
                   value="<?= h($subject['subject_code'] ?? '') ?>" required>
        </label>

        <label>Department (alphabet only)
            <input type="text" name="department" maxlength="120"
                   pattern="[A-Za-z ]+"
                   placeholder="Science and Mathematics"
                   value="<?= h($subject['department'] ?? '') ?>" required>
        </label>

        <div style="display: flex; gap: 12px; margin-top: 24px;">
            <button type="submit" style="flex: 1;">Update Subject</button>
            <a href="<?= h(url('class_management/subjects.php')) ?>" class="button button-outline" style="flex: 1; text-align: center; display: inline-flex; align-items: center; justify-content: center;">
                Cancel
            </a>
        </div>
    </form>
    </section>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>