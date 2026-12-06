<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/role_check.php';

allow_roles('admin');

$errors = [];
$success = '';
$staffId = trim((string) ($_POST['staff_id'] ?? ''));
$staffName = trim((string) ($_POST['staff_name'] ?? ''));
$staffRole = trim((string) ($_POST['staff_role'] ?? 'Lecturer'));
$staffEmail = trim((string) ($_POST['staff_email'] ?? ''));
$staffPhone = trim((string) ($_POST['staff_phone_number'] ?? ''));
$username = trim((string) ($_POST['username'] ?? ''));
$password = (string) ($_POST['password'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    if ($staffId === '') {
        $errors[] = 'Tutor ID is required.';
    } elseif (!preg_match('/^[A-Za-z0-9_-]{1,12}$/', $staffId)) {
        $errors[] = 'Tutor ID must be 1 to 12 characters using letters, numbers, hyphens, or underscores only.';
    }

    if ($staffName === '') {
        $errors[] = 'Full Name is required.';
    } elseif (strlen($staffName) > 120) {
        $errors[] = 'Full Name must not exceed 120 characters.';
    }

    if ($staffRole === '') {
        $errors[] = 'Role / Position is required.';
    } elseif (strlen($staffRole) > 50) {
        $errors[] = 'Role / Position must not exceed 50 characters.';
    }

    if ($staffEmail === '') {
        $errors[] = 'Email Address is required.';
    } elseif (!filter_var($staffEmail, FILTER_VALIDATE_EMAIL) || strlen($staffEmail) > 180) {
        $errors[] = 'Please enter a valid email address.';
    }

    if ($staffPhone === '') {
        $errors[] = 'Phone Number is required.';
    } elseif (!preg_match('/^\d{10,11}$/', $staffPhone)) {
        $errors[] = 'Phone Number must contain 10 to 11 digits only (no "-" or spaces).';
    }

    if ($username === '') {
        $errors[] = 'Login Username is required.';
    } elseif (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username)) {
        $errors[] = 'Login Username must be 3 to 50 characters using letters, numbers, dots, hyphens, or underscores only.';
    }

    // Password policy: required, 12-16 chars, at least 1 uppercase letter, at least 1 special character
    if (trim($password) === '') {
        $errors[] = 'Password is required.';
    } elseif (strlen($password) < 12 || strlen($password) > 16) {
        $errors[] = 'Password must be between 12 and 16 characters long.';
    } elseif (!preg_match('/[A-Z]/', $password)) {
        $errors[] = 'Password must include at least 1 capital letter.';
    } elseif (!preg_match('/[^a-zA-Z0-9]/', $password)) {
        $errors[] = 'Password must include at least 1 special character.';
    }

    if (!$errors) {
        try {
            $checkStmt = $pdo->prepare("SELECT 1 FROM staff WHERE staff_id = ? LIMIT 1");
            $checkStmt->execute([$staffId]);
            if ($checkStmt->fetchColumn()) {
                $errors[] = 'Tutor ID "' . $staffId . '" is already in use.';
            }

            if (!$errors) {
                $checkEmail = $pdo->prepare("SELECT 1 FROM staff WHERE staff_email = ? LIMIT 1");
                $checkEmail->execute([$staffEmail]);
                if ($checkEmail->fetchColumn()) {
                    $errors[] = 'Email Address "' . $staffEmail . '" is already registered to another tutor.';
                }
            }

            if (!$errors) {
                $checkUser = $pdo->prepare("SELECT 1 FROM user_accounts WHERE username = ? OR email = ? LIMIT 1");
                $checkUser->execute([$username, $staffEmail]);
                if ($checkUser->fetchColumn()) {
                    $errors[] = 'Login Username "' . $username . '" or Email is already in use.';
                }
            }

            if (!$errors) {
                $pdo->beginTransaction();

                $stmt = $pdo->prepare("
                    INSERT INTO staff (staff_id, staff_name, staff_role, staff_email, staff_phone_number)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $staffId,
                    $staffName,
                    $staffRole,
                    $staffEmail,
                    $staffPhone
                ]);

                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $stmtAccount = $pdo->prepare("
                    INSERT INTO user_accounts (staff_id, username, password_hash, email, role, is_active)
                    VALUES (?, ?, ?, ?, 'staff', 1)
                ");
                $stmtAccount->execute([
                    $staffId,
                    $username,
                    $hashedPassword,
                    $staffEmail
                ]);

                $pdo->commit();

                $success = 'Tutor "' . $staffName . '" (' . $staffId . ') added successfully.';
                if (function_exists('notice')) {
                    notice($success);
                }
                if (function_exists('am_flash')) {
                    am_flash($success, 'success');
                }
                if (function_exists('go')) {
                    go('tutor_management/view_tutor.php?id=' . urlencode($staffId));
                }

                $staffId = '';
                $staffName = '';
                $staffRole = 'Lecturer';
                $staffEmail = '';
                $staffPhone = '';
                $username = '';
                $password = '';
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}

$pageTitle = 'Add New Tutor';
require __DIR__ . '/../includes/header.php';
?>

<div style="max-width: 600px; margin: 0 auto;">
    <div style="margin-bottom: 24px;">
        <h1 style="margin: 0;">Add New Tutor</h1>
        <p style="margin: 4px 0 0 0;">Create a new tutor profile and login credentials.</p>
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

        <label>Tutor ID
            <input type="text" name="staff_id"
                   maxlength="12"
                   pattern="[A-Za-z0-9_-]{1,12}"
                   value="<?= h($staffId) ?>"
                   placeholder="e.g. STF005"
                   required>
        </label>

        <label>Full Name
            <input type="text" name="staff_name"
                   maxlength="120"
                   value="<?= h($staffName) ?>"
                   placeholder="Enter full name"
                   required>
        </label>

        <label>Role / Position
            <input type="text" name="staff_role"
                   maxlength="50"
                   value="<?= h($staffRole) ?>"
                   placeholder="e.g. Lecturer, Tutor, Supervisor"
                   required>
        </label>

        <label>Email Address
            <input type="email" name="staff_email"
                   maxlength="180"
                   value="<?= h($staffEmail) ?>"
                   placeholder="e.g. tutor@eduvex.test"
                   required>
        </label>

        <label>Phone Number (10 to 11 digits, no "-")
            <input type="tel" name="staff_phone_number"
                   inputmode="numeric"
                   pattern="\d{10,11}"
                   minlength="10"
                   maxlength="11"
                   value="<?= h($staffPhone) ?>"
                   placeholder="0123456789"
                   required>
        </label>

        <hr style="border: 0; border-top: 1px solid var(--line); margin: 24px 0;">

        <h3 style="margin-bottom: 16px;">Login Account</h3>

        <label>Login Username
            <input type="text" name="username"
                   maxlength="50"
                   pattern="[A-Za-z0-9_.-]{3,50}"
                   value="<?= h($username) ?>"
                   placeholder="e.g. tutor123"
                   required>
        </label>

        <label>Password
            <input type="password" name="password"
                   minlength="12"
                   maxlength="16"
                   placeholder="12-16 chars, 1 uppercase, 1 special char"
                   required>
        </label>

        <div style="display: flex; gap: 12px; margin-top: 24px;">
            <button type="submit" style="flex: 1;">Add Tutor</button>
            <a href="<?= h(url('tutor_management/index.php')) ?>" class="button button-outline" style="flex: 1; text-align: center; display: inline-flex; align-items: center; justify-content: center;">
                Cancel
            </a>
        </div>
    </form>
    </section>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>