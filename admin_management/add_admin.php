<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/role_check.php';

allow_roles('admin');

$errors = [];
$success = '';

$adminId = trim((string) ($_POST['admin_id'] ?? ''));
$name = trim((string) ($_POST['admin_name'] ?? ''));
$email = trim((string) ($_POST['admin_email'] ?? ''));
$phone = trim((string) ($_POST['admin_phone'] ?? ''));
$username = trim((string) ($_POST['username'] ?? ''));
$password = (string) ($_POST['password'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    // Validate Admin ID
    if ($adminId === '') {
        $errors[] = 'Admin ID is required.';
    } elseif (!preg_match('/^[A-Za-z0-9_-]{1,12}$/', $adminId)) {
        $errors[] = 'Admin ID must be 1 to 12 characters using letters, numbers, hyphens, or underscores only.';
    }

    // Validate Full Name
    if ($name === '') {
        $errors[] = 'Full Name is required.';
    } elseif (strlen($name) > 120) {
        $errors[] = 'Full Name must not exceed 120 characters.';
    }

    // Validate Email
    if ($email === '') {
        $errors[] = 'Email Address is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 180) {
        $errors[] = 'Please enter a valid email address.';
    }

    // Validate Phone Number (10 to 11 digits only, no "-")
    if ($phone === '') {
        $errors[] = 'Phone Number is required.';
    } elseif (!preg_match('/^\d{10,11}$/', $phone)) {
        $errors[] = 'Phone Number must contain 10 to 11 digits only (no "-" or spaces).';
    }

    // Validate Username
    if ($username === '') {
        $errors[] = 'Login Username is required.';
    } elseif (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username)) {
        $errors[] = 'Login Username must be 3 to 50 characters using letters, numbers, dots, hyphens, or underscores only.';
    }

    // Password validation
    // Minimum 12 characters, 1 uppercase letter, 1 special character
    if ($password === '') {
        $errors[] = 'Login Password is required.';
    } elseif (strlen($password) < 12) {
        $errors[] = 'Password must contain at least 12 characters.';
    } elseif (!preg_match('/[A-Z]/', $password)) {
        $errors[] = 'Password must contain at least one capital letter.';
    } elseif (!preg_match('/[\W_]/', $password)) {
        $errors[] = 'Password must contain at least one special character.';
    }

    // Insert data if there are no validation errors
    if (!$errors) {
        try {
            // Check duplicate Admin ID or Email in admins table
            $chkAdmin = $pdo->prepare("
                SELECT 1
                FROM admins
                WHERE admin_id = ? OR admin_email = ?
                LIMIT 1
            ");
            $chkAdmin->execute([$adminId, $email]);
            if ($chkAdmin->fetchColumn()) {
                $errors[] = 'Admin ID "' . $adminId . '" or Email "' . $email . '" already exists.';
            }

            // Check duplicate Username or Email in user_accounts table
            if (!$errors) {
                $chkUser = $pdo->prepare("
                    SELECT 1
                    FROM user_accounts
                    WHERE username = ? OR email = ?
                    LIMIT 1
                ");
                $chkUser->execute([$username, $email]);
                if ($chkUser->fetchColumn()) {
                    $errors[] = 'Login Username "' . $username . '" or Email "' . $email . '" is already registered.';
                }
            }

            if (!$errors) {
                $pdo->beginTransaction();

                // 1. Insert into admins table
                $stmt = $pdo->prepare("
                    INSERT INTO admins (
                        admin_id,
                        admin_name,
                        admin_email,
                        admin_phone_number
                    )
                    VALUES (?, ?, ?, ?)
                ");

                $stmt->execute([
                    $adminId,
                    $name,
                    $email,
                    $phone
                ]);

                // 2. Hash password
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);

                // 3. Insert into user_accounts table
                $stmtAccount = $pdo->prepare("
                    INSERT INTO user_accounts (
                        admin_id,
                        username,
                        email,
                        password_hash,
                        role
                    )
                    VALUES (?, ?, ?, ?, 'admin')
                ");

                $stmtAccount->execute([
                    $adminId,
                    $username,
                    $email,
                    $passwordHash
                ]);

                // 4. Commit transaction
                $pdo->commit();

                $success = 'New administrator account "' . $name . '" (' . $adminId . ') created successfully.';
                if (function_exists('notice')) {
                    notice($success);
                }
                if (function_exists('am_flash')) {
                    am_flash($success, 'success');
                }
                if (function_exists('go')) {
                    go('admin_management/index.php');
                }

                $adminId = '';
                $name = '';
                $email = '';
                $phone = '';
                $username = '';
                $password = '';
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $errors[] = 'Unable to create admin due to a database error. Please check that the Admin ID, email, or username is unique.';
        }
    }
}

$pageTitle = 'Add New Admin';
require __DIR__ . '/../includes/header.php';
?>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 16px;">

    <div>
        <h1 style="margin: 0;">Add New Admin</h1>
        <p style="margin: 4px 0 0 0;">
            Create a new administrator profile and login credentials.
        </p>
    </div>

    <a href="<?= h(url('admin_management/index.php')) ?>" class="button button-outline">
        Back to Admins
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

            <label>Admin ID
                <input
                    type="text"
                    name="admin_id"
                    maxlength="12"
                    pattern="[A-Za-z0-9_-]{1,12}"
                    value="<?= h($adminId) ?>"
                    placeholder="ADM011"
                    required
                >
            </label>

            <label>Full Name
                <input
                    type="text"
                    name="admin_name"
                    maxlength="120"
                    value="<?= h($name) ?>"
                    placeholder="Full name"
                    required
                >
            </label>

            <label>Email Address
                <input
                    type="email"
                    name="admin_email"
                    maxlength="180"
                    value="<?= h($email) ?>"
                    placeholder="admin@example.com"
                    required
                >
            </label>

            <label>Phone Number (10 to 11 digits, no "-")
                <input
                    type="tel"
                    name="admin_phone"
                    inputmode="numeric"
                    pattern="\d{10,11}"
                    minlength="10"
                    maxlength="11"
                    value="<?= h($phone) ?>"
                    placeholder="0123456789"
                    required
                >
            </label>

            <hr style="border: 0; border-top: 1px solid var(--line); margin: 24px 0;">

            <label>Login Username
                <input
                    type="text"
                    name="username"
                    maxlength="50"
                    pattern="[A-Za-z0-9_.-]{3,50}"
                    value="<?= h($username) ?>"
                    placeholder="username123"
                    required
                >
            </label>

            <label>Login Password
                <input
                    type="password"
                    name="password"
                    minlength="12"
                    placeholder="Minimum 12 chars, 1 capital, 1 special character"
                    required
                >
            </label>

            <p style="font-size: 13px; color: var(--muted); margin-top: 4px;">
                Password must contain at least 12 characters, one uppercase letter and one special character. No maximum length.
            </p>

            <div style="display: flex; gap: 12px; margin-top: 24px;">

                <button type="submit" style="flex: 1;">
                    Create Admin
                </button>

                <a
                    href="<?= h(url('admin_management/index.php')) ?>"
                    class="button button-outline"
                    style="flex: 1; text-align: center; display: inline-flex; align-items: center; justify-content: center;"
                >
                    Cancel
                </a>

            </div>

        </form>

    </section>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>