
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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $name = trim($_POST['staff_name'] ?? '');
    $email = trim($_POST['staff_email'] ?? '');
    $phone = trim($_POST['staff_phone_number'] ?? '');
    $role = trim($_POST['staff_role'] ?? '');

    if ($name === '' || strlen($name) > 120) {
        $errors[] = 'Enter a valid staff name.';
    }

    if (
        $email !== '' &&
        (!filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($email) > 180)
    ) {
        $errors[] = 'Enter a valid email address.';
    }

    if (strlen($phone) > 30) {
        $errors[] = 'Phone number is too long.';
    }

    if ($role === '' || strlen($role) > 50) {
        $errors[] = 'Enter a valid staff role.';
    }

    if (!$errors) {
        try {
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
                $email ?: null,
                $phone ?: null,
                $role,
                $id
            ]);

            notice('Staff member updated successfully.');

            go('tutor_management/view_tutor.php?id=' . urlencode($id));

        } catch (PDOException $e) {
            $errors[] = 'Unable to update staff member. The email may already be in use.';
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

    <?php foreach ($errors as $error): ?>
        <p class="error">
            <?= h($error) ?>
        </p>
    <?php endforeach; ?>

    <section class="panel">

        <form method="post">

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
                       required>
            </label>

            <label>Email Address
                <input type="email"
                       name="staff_email"
                       maxlength="180"
                       value="<?= h($staff['staff_email']) ?>">
            </label>

            <label>Phone Number
                <input type="text"
                       name="staff_phone_number"
                       maxlength="30"
                       value="<?= h($staff['staff_phone_number']) ?>">
            </label>

            <label>Role / Designation
                <input type="text"
                       name="staff_role"
                       maxlength="50"
                       value="<?= h($staff['staff_role']) ?>"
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
