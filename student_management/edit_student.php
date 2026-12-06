<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/role_check.php';

allow_roles('admin');

$id = trim($_GET['id'] ?? $_POST['student_id'] ?? '');

if ($id === '') {
    http_response_code(400);
    exit('Student ID is required.');
}

$stmt = $pdo->prepare("
    SELECT * FROM students
    WHERE student_id = ?
");
$stmt->execute([$id]);
$student = $stmt->fetch();

if (!$student) {
    http_response_code(404);
    exit('Student not found.');
}

$classes = $pdo->query("
    SELECT class_id, grade_level, section
    FROM classes
    ORDER BY grade_level, section
")->fetchAll();

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $name = trim((string) ($_POST['student_name'] ?? ''));
    $email = trim((string) ($_POST['student_email'] ?? ''));
    $phone = trim((string) ($_POST['student_phone_number'] ?? ''));
    $classId = trim((string) ($_POST['student_class'] ?? ''));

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
            $errors[] = 'Invalid class selected.';
        }
    }

    if (!$errors) {
        try {
            // Check duplicate Email on other student records
            $chkEmail = $pdo->prepare("
                SELECT 1
                FROM students
                WHERE student_email = ? AND student_id <> ?
                LIMIT 1
            ");
            $chkEmail->execute([$email, $id]);
            if ($chkEmail->fetchColumn()) {
                $errors[] = 'Email "' . $email . '" is already in use by another student.';
            }

            if (!$errors) {
                $pdo->beginTransaction();

                $stmt = $pdo->prepare("
                    UPDATE students
                    SET student_name = ?,
                        student_email = ?,
                        student_phone_number = ?,
                        student_class = ?
                    WHERE student_id = ?
                ");

                $stmt->execute([
                    $name,
                    $email,
                    $phone,
                    $classId ?: null,
                    $id
                ]);

                if ($classId !== '') {
                    $stmt = $pdo->prepare("
                        INSERT IGNORE INTO student_enrolments
                        (student_id, class_id)
                        VALUES (?, ?)
                    ");

                    $stmt->execute([$id, $classId]);
                }

                $pdo->commit();

                $success = 'Student "' . $name . '" (' . $id . ') updated successfully.';
                if (function_exists('notice')) {
                    notice($success);
                }
                if (function_exists('am_flash')) {
                    am_flash($success, 'success');
                }
                if (function_exists('go')) {
                    go('student_management/view_student.php?id=' . urlencode($id));
                }
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $errors[] = 'Unable to update student due to a database error. Please verify the details and try again.';
        }
    }

    $student['student_name'] = $name;
    $student['student_email'] = $email;
    $student['student_phone_number'] = $phone;
    $student['student_class'] = $classId;
}

$pageTitle = 'Edit Student';
require __DIR__ . '/../includes/header.php';
?>

<div class="edit-page-container">

    <div class="edit-page-heading">
        <h1>Edit Student</h1>
        <p class="section-desc">
            Update student profile and academic class assignment.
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

    <section class="panel">
        <form method="post" novalidate>

            <input type="hidden"
                   name="csrf"
                   value="<?= h(csrf()) ?>">

            <input type="hidden"
                   name="student_id"
                   value="<?= h($id) ?>">

            <label>Student ID
                <input type="text"
                       value="<?= h($id) ?>"
                       disabled>
            </label>

            <label>Student Name
                <input type="text"
                       name="student_name"
                       maxlength="120"
                       value="<?= h($student['student_name']) ?>"
                       placeholder="Full name"
                       required>
            </label>

            <label>Email
                <input type="email"
                       name="student_email"
                       maxlength="180"
                       value="<?= h($student['student_email']) ?>"
                       placeholder="student@example.com"
                       required>
            </label>

            <label>Phone Number (10 to 11 digits, no "-")
                <input type="tel"
                       name="student_phone_number"
                       inputmode="numeric"
                       pattern="\d{10,11}"
                       minlength="10"
                       maxlength="11"
                       value="<?= h($student['student_phone_number']) ?>"
                       placeholder="0123456789"
                       required>
            </label>

            <label>Primary Class
                <select name="student_class">
                    <option value="">Not Assigned</option>

                    <?php foreach ($classes as $class): ?>
                        <option
                            value="<?= h($class['class_id']) ?>"
                            <?= (string) $student['student_class'] === (string) $class['class_id']
                                ? 'selected'
                                : '' ?>>
                            <?= h($class['grade_level'] . ' - ' . $class['section']) ?>
                        </option>
                    <?php endforeach; ?>

                </select>
            </label>

            <div class="form-actions">
                <button type="submit">
                    Update Student
                </button>

                <a href="<?= h(url(
                    'student_management/view_student.php?id=' .
                    urlencode($id)
                )) ?>" class="button button-outline">
                    Cancel
                </a>
            </div>

        </form>
    </section>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>