<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/role_check.php';

allow_roles('admin');

$id = trim($_GET['id'] ?? $_POST['staff_id'] ?? '');

if ($id === '') {
    http_response_code(400);
    exit('Staff ID is required.');
}

$stmt = $pdo->prepare("
    SELECT * FROM staff
    WHERE staff_id = ?
");
$stmt->execute([$id]);
$staff = $stmt->fetch();

if (!$staff) {
    http_response_code(404);
    exit('Staff member not found.');
}

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $name = trim((string) ($_POST['staff_name'] ?? ''));
    $email = trim((string) ($_POST['staff_email'] ?? ''));
    $phone = trim((string) ($_POST['staff_phone_number'] ?? ''));
    $role = trim((string) ($_POST['staff_role'] ?? ''));

    if ($name === '') {
        $errors[] = 'Full Name is required.';
    } elseif (strlen($name) > 120) {
        $errors[] = 'Full Name must not exceed 120 characters.';
    }

    if ($email === '') {
        $errors[] = 'Email Address is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 180) {
        $errors[] = 'Please enter a valid email address.';
    }

    if ($phone === '') {
        $errors[] = 'Phone Number is required.';
    } elseif (!preg_match('/^\d{10,11}$/', $phone)) {
        $errors[] = 'Phone Number must contain 10 to 11 digits only (no "-" or spaces).';
    }

    if ($role === '') {
        $errors[] = 'Role / Designation is required.';
    } elseif (strlen($role) > 50) {
        $errors[] = 'Role / Designation must not exceed 50 characters.';
    }

    if (!$errors) {
        try {
            $chkEmail = $pdo->prepare("
                SELECT 1
                FROM staff
                WHERE staff_email = ? AND staff_id <> ?
                LIMIT 1
            ");
            $chkEmail->execute([$email, $id]);
            if ($chkEmail->fetchColumn()) {
                $errors[] = 'Email Address "' . $email . '" is already in use by another tutor.';
            }

            if (!$errors) {
                $chkUserEmail = $pdo->prepare("
                    SELECT 1
                    FROM user_accounts
                    WHERE email = ? AND (staff_id IS NULL OR staff_id <> ?)
                    LIMIT 1
                ");
                $chkUserEmail->execute([$email, $id]);
                if ($chkUserEmail->fetchColumn()) {
                    $errors[] = 'Email Address "' . $email . '" is already registered to another account.';
                }
            }

            if (!$errors) {
                $pdo->beginTransaction();

                $stmt = $pdo->prepare("
                    UPDATE staff
                    SET staff_name = ?,
                        staff_email = ?,
                        staff_phone_number = ?,
                        staff_role = ?
                    WHERE staff_id = ?
                ");

                $stmt->execute([
                    $name,
                    $email,
                    $phone,
                    $role,
                    $id
                ]);

                $stmtAccount = $pdo->prepare("
                    UPDATE user_accounts
                    SET email = ?
                    WHERE staff_id = ?
                ");
                $stmtAccount->execute([
                    $email,
                    $id
                ]);

                $pdo->commit();

                $success = 'Tutor "' . $name . '" (' . $id . ') updated successfully.';
                if (function_exists('notice')) {
                    notice($success);
                }
                if (function_exists('am_flash')) {
                    am_flash($success, 'success');
                }
                if (function_exists('go')) {
                    go('tutor_management/view_tutor.php?id=' . urlencode($id));
                }
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Unable to update tutor due to a database error. The email may already be in use.';
        }
    }

    $staff['staff_name'] = $name;
    $staff['staff_email'] = $email;
    $staff['staff_phone_number'] = $phone;
    $staff['staff_role'] = $role;
}

$pageTitle = 'Edit Tutor';
require __DIR__ . '/../includes/header.php';
?>

<div class="edit-page-container">

    <div class="edit-page-heading">
        <h1>Edit Tutor</h1>
        <p class="section-desc">
            Update tutor profile and role information.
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
                   name="staff_id"
                   value="<?= h($id) ?>">

            <label>Staff ID
                <input type="text"
                       value="<?= h($id) ?>"
                       disabled>
            </label>

            <label>Full Name
                <input type="text"
                       name="staff_name"
                       maxlength="120"
                       value="<?= h($staff['staff_name']) ?>"
                       placeholder="Enter full name"
                       required>
            </label>

            <label>Email Address
                <input type="email"
                       name="staff_email"
                       maxlength="180"
                       value="<?= h($staff['staff_email']) ?>"
                       placeholder="e.g. tutor@eduvex.test"
                       required>
            </label>

            <label>Phone Number (10 to 11 digits, no "-")
                <input type="tel"
                       name="staff_phone_number"
                       inputmode="numeric"
                       pattern="\d{10,11}"
                       minlength="10"
                       maxlength="11"
                       value="<?= h($staff['staff_phone_number']) ?>"
                       placeholder="0123456789"
                       required>
            </label>

            <label>Role / Designation
                <input type="text"
                       name="staff_role"
                       maxlength="50"
                       value="<?= h($staff['staff_role']) ?>"
                       placeholder="e.g. Lecturer, Tutor, Supervisor"
                       required>
            </label>

            <div class="form-actions">

                <button type="submit">
                    Update Tutor
                </button>

                <a href="<?= h(url(
                    'tutor_management/view_tutor.php?id=' . urlencode($id)
                )) ?>" class="button button-outline">
                    Cancel
                </a>

            </div>

        </form>

    </section>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>