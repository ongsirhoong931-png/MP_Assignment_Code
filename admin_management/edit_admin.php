<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/role_check.php';

allow_roles('admin');

$id = trim($_GET['id'] ?? $_POST['original_admin_id'] ?? '');

if ($id === '') {
    http_response_code(400);
    exit('Admin ID is required.');
}

$stmt = $pdo->prepare("
    SELECT a.*, u.username, u.is_active
    FROM admins a
    LEFT JOIN user_accounts u ON a.admin_id = u.admin_id
    WHERE a.admin_id = ?
");
$stmt->execute([$id]);
$admin = $stmt->fetch();

if (!$admin) {
    http_response_code(404);
    exit('Administrator not found.');
}

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $newAdminId = trim((string) ($_POST['admin_id'] ?? ''));
    $name = trim((string) ($_POST['admin_name'] ?? ''));
    $email = trim((string) ($_POST['admin_email'] ?? ''));
    $phone = trim((string) ($_POST['admin_phone_number'] ?? ''));
    $username = trim((string) ($_POST['username'] ?? ''));

    if ($newAdminId === '') {
        $errors[] = 'Admin ID is required.';
    } elseif (!preg_match('/^[A-Za-z0-9_-]{1,12}$/', $newAdminId)) {
        $errors[] = 'Admin ID must be 1 to 12 characters using letters, numbers, hyphens, or underscores only.';
    }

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

    if ($username === '') {
        $errors[] = 'Login Username is required.';
    } elseif (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username)) {
        $errors[] = 'Login Username must be 3 to 50 characters using letters, numbers, dots, hyphens, or underscores only.';
    }

    if (!$errors) {
        try {
            // 1. If Admin ID is changing, check if the new ID already exists
            if ($newAdminId !== $id) {
                $checkStmt = $pdo->prepare("SELECT 1 FROM admins WHERE admin_id = ? LIMIT 1");
                $checkStmt->execute([$newAdminId]);
                if ($checkStmt->fetchColumn()) {
                    $errors[] = 'Admin ID "' . $newAdminId . '" is already taken.';
                }
            }

            // 2. Check duplicate Email on other admins or user accounts
            if (!$errors) {
                $chkEmail = $pdo->prepare("
                    SELECT 1
                    FROM admins
                    WHERE admin_email = ? AND admin_id <> ?
                    LIMIT 1
                ");
                $chkEmail->execute([$email, $id]);
                if ($chkEmail->fetchColumn()) {
                    $errors[] = 'Email "' . $email . '" is already in use by another administrator.';
                }
            }

            if (!$errors) {
                $chkUserEmail = $pdo->prepare("
                    SELECT 1
                    FROM user_accounts
                    WHERE email = ? AND (admin_id IS NULL OR admin_id <> ?)
                    LIMIT 1
                ");
                $chkUserEmail->execute([$email, $id]);
                if ($chkUserEmail->fetchColumn()) {
                    $errors[] = 'Email "' . $email . '" is already registered to another account.';
                }
            }

            // 3. Check duplicate Username on other user accounts
            if (!$errors) {
                $chkUsername = $pdo->prepare("
                    SELECT 1
                    FROM user_accounts
                    WHERE username = ? AND (admin_id IS NULL OR admin_id <> ?)
                    LIMIT 1
                ");
                $chkUsername->execute([$username, $id]);
                if ($chkUsername->fetchColumn()) {
                    $errors[] = 'Login Username "' . $username . '" is already taken.';
                }
            }

            if (!$errors) {
                $pdo->beginTransaction();

                // 4. Update admins table (including admin_id if changed)
                $stmt = $pdo->prepare("
                    UPDATE admins
                    SET admin_id = ?,
                        admin_name = ?,
                        admin_email = ?,
                        admin_phone_number = ?
                    WHERE admin_id = ?
                ");
                $stmt->execute([
                    $newAdminId,
                    $name,
                    $email,
                    $phone,
                    $id
                ]);

                // 5. Update user_accounts table
                $stmtAccount = $pdo->prepare("
                    UPDATE user_accounts
                    SET admin_id = ?,
                        username = ?,
                        email = ?
                    WHERE admin_id = ?
                ");
                $stmtAccount->execute([
                    $newAdminId,
                    $username,
                    $email,
                    $id
                ]);

                $pdo->commit();

                $success = 'Administrator "' . $name . '" (' . $newAdminId . ') updated successfully.';
                if (function_exists('notice')) {
                    notice($success);
                }
                if (function_exists('am_flash')) {
                    am_flash($success, 'success');
                }
                if (function_exists('go')) {
                    go('admin_management/view_admin.php?id=' . urlencode($newAdminId));
                }

                $id = $newAdminId;
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Unable to update administrator due to a database error. Check that the Admin ID, email, or username is unique.';
        }
    }

    $admin['admin_id'] = $newAdminId;
    $admin['admin_name'] = $name;
    $admin['admin_email'] = $email;
    $admin['admin_phone_number'] = $phone;
    $admin['username'] = $username;
}

$pageTitle = 'Edit Admin';
require __DIR__ . '/../includes/header.php';
?>

<div style="max-width: 600px; margin: 0 auto;">
    <div style="margin-bottom: 24px;">
        <h1 style="margin: 0;">Edit Admin</h1>
        <p style="margin: 4px 0 0 0;">Update administrator profile and login credentials.</p>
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
        <input type="hidden" name="original_admin_id" value="<?= h($id) ?>">

        <label>Admin ID
            <input type="text" name="admin_id"
                   maxlength="12"
                   pattern="[A-Za-z0-9_-]{1,12}"
                   value="<?= h($admin['admin_id']) ?>"
                   placeholder="ADM001"
                   required>
        </label>

        <label>Full Name
            <input type="text" name="admin_name"
                   maxlength="120"
                   value="<?= h($admin['admin_name']) ?>"
                   placeholder="Full name"
                   required>
        </label>

        <label>Email Address
            <input type="email" name="admin_email"
                   maxlength="180"
                   value="<?= h($admin['admin_email']) ?>"
                   placeholder="admin@example.com"
                   required>
        </label>

        <label>Phone Number (10 to 11 digits, no "-")
            <input type="tel" name="admin_phone_number"
                   inputmode="numeric"
                   pattern="\d{10,11}"
                   minlength="10"
                   maxlength="11"
                   value="<?= h($admin['admin_phone_number']) ?>"
                   placeholder="0123456789"
                   required>
        </label>

        <hr style="border: 0; border-top: 1px solid var(--line); margin: 24px 0;">

        <label>Login Username
            <input type="text" name="username"
                   maxlength="50"
                   pattern="[A-Za-z0-9_.-]{3,50}"
                   value="<?= h($admin['username'] ?? '') ?>"
                   placeholder="username123"
                   required>
        </label>

        <div style="display: flex; gap: 12px; margin-top: 24px;">
            <button type="submit" style="flex: 1;">Update Admin</button>
            <a href="<?= h(url('admin_management/view_admin.php?id=' . urlencode($id))) ?>" class="button button-outline" style="flex: 1; text-align: center; display: inline-flex; align-items: center; justify-content: center;">
                Cancel
            </a>
        </div>
    </form>
    </section>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>