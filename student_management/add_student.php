<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/role_check.php';

allow_roles('admin');

$errors = [];
$success = '';

$rawClasses = $pdo->query("SELECT * FROM classes")->fetchAll(PDO::FETCH_ASSOC);
$classes = [];
foreach ($rawClasses as $rc) {
    $classId = $rc['class_id'] ?? array_values($rc)[0];
    $className = $rc['class_name'] ?? $rc['name'] ?? $rc['title'] ?? $rc['class_title'] ?? $rc['description'] ?? array_values($rc)[1] ?? 'Unnamed Class';

    $classes[] = [
        'class_id' => $classId,
        'class_name' => $className
    ];
}

$studentId = trim((string) ($_POST['student_id'] ?? ''));
$name = trim((string) ($_POST['student_name'] ?? ''));
$email = trim((string) ($_POST['student_email'] ?? ''));
$phone = trim((string) ($_POST['student_phone_number'] ?? ''));
$classId = trim((string) ($_POST['student_class'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    if ($studentId === '') {
        $errors[] = 'Student ID is required.';
    } elseif (!preg_match('/^[A-Za-z0-9_-]{1,12}$/', $studentId)) {
        $errors[] = 'Student ID must be 1 to 12 characters using letters, numbers, hyphens, or underscores only.';
    }

    if ($name === '') {
        $errors[] = 'Student Name is required.';
    } elseif (strlen($name) > 120) {
        $errors[] = 'Student Name must not exceed 120 characters.';
    }

    if ($email === '') {
        $errors[] = 'Email is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 180) {
        $errors[] = 'Please enter a valid email address.';
    }

    if ($phone === '') {
        $errors[] = 'Phone Number is required.';
    } elseif (!preg_match('/^\d{10,11}$/', $phone)) {
        $errors[] = 'Phone Number must contain 10 to 11 digits only (no "-" or spaces).';
    }

    if ($classId !== '') {
        $validClass = false;
        foreach ($classes as $class) {
            if ((string) $class['class_id'] === $classId) {
                $validClass = true;
                break;
            }
        }
        if (!$validClass) {
            $errors[] = 'Selected class is invalid.';
        }
    }

    if (!$errors) {
        try {
            $chkId = $pdo->prepare("SELECT 1 FROM students WHERE student_id = ? LIMIT 1");
            $chkId->execute([$studentId]);
            if ($chkId->fetchColumn()) {
                $errors[] = 'Student ID "' . $studentId . '" already exists.';
            }

            if (!$errors) {
                $chkEmail = $pdo->prepare("SELECT 1 FROM students WHERE student_email = ? LIMIT 1");
                $chkEmail->execute([$email]);
                if ($chkEmail->fetchColumn()) {
                    $errors[] = 'Email "' . $email . '" is already registered to another student.';
                }
            }

            if (!$errors) {
                $pdo->beginTransaction();

                $stmt = $pdo->prepare("
                    INSERT INTO students
                    (student_id, student_name, student_email,
                     student_phone_number, student_class)
                    VALUES (?, ?, ?, ?, ?)
                ");

                $stmt->execute([
                    $studentId,
                    $name,
                    $email,
                    $phone,
                    $classId ?: null
                ]);

                if ($classId !== '') {
                    $stmt = $pdo->prepare("
                        INSERT INTO student_enrolments
                        (student_id, class_id)
                        VALUES (?, ?)
                    ");

                    $stmt->execute([$studentId, $classId]);
                }

                $pdo->commit();

                $success = 'Student "' . $name . '" (' . $studentId . ') added successfully.';
                if (function_exists('notice')) {
                    notice($success);
                }
                if (function_exists('am_flash')) {
                    am_flash($success, 'success');
                }
                if (function_exists('go')) {
                    go('student_management/index.php');
                }

                $studentId = '';
                $name = '';
                $email = '';
                $phone = '';
                $classId = '';
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $errors[] = 'Unable to add student due to a database error. Please verify the details and try again.';
        }
    }
}

$pageTitle = 'Add Student';
require __DIR__ . '/../includes/header.php';
?>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 16px;">
    <div>
        <h1 style="margin: 0;">Add Student</h1>
        <p style="margin: 4px 0 0 0;">Register a new student into the academy system.</p>
    </div>
    <a href="<?= h(url('student_management/index.php')) ?>" class="button button-outline">
        Back to Students
    </a>
</div>

<div style="max-width: 600px; margin: 0 auto;">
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

        <label>Student ID
            <input type="text" name="student_id"
                   maxlength="12"
                   pattern="[A-Za-z0-9_-]{1,12}"
                   value="<?= h($studentId) ?>"
                   placeholder="STU011" required>
        </label>

        <label>Student Name
            <input type="text" name="student_name"
                   maxlength="120"
                   value="<?= h($name) ?>"
                   placeholder="Full name" required>
        </label>

        <label>Email
            <input type="email" name="student_email"
                   maxlength="180"
                   value="<?= h($email) ?>"
                   placeholder="student@example.com" required>
        </label>

        <label>Phone Number (10 to 11 digits, no "-")
            <input type="tel" name="student_phone_number"
                   inputmode="numeric"
                   pattern="\d{10,11}"
                   minlength="10"
                   maxlength="11"
                   value="<?= h($phone) ?>"
                   placeholder="0123456789" required>
        </label>

        <label>Assign Class
            <select name="student_class">
                <option value="">Not Assigned</option>

                <?php foreach ($classes as $class): ?>
                    <option value="<?= h($class['class_id']) ?>"
                        <?= $classId === (string) $class['class_id'] ? 'selected' : '' ?>>
                        <?= h($class['class_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <div style="display: flex; gap: 12px; margin-top: 24px;">
            <button type="submit" style="flex: 1;">Save Student</button>
            <a href="<?= h(url('student_management/index.php')) ?>" class="button button-outline" style="flex: 1; text-align: center; display: inline-flex; align-items: center; justify-content: center;">
                Cancel
            </a>
        </div>
    </form>
    </section>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>