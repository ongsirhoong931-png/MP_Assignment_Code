<?php
require_once __DIR__ . '/../includes/material_functions.php';

mat_require_role(['admin', 'staff']);

$role = (string) (me()['role'] ?? '');
$isAdmin = ($role === 'admin');
$isTutor = ($role === 'staff');

$currentStaffId = '';
if ($isTutor) {
    if (!empty(me()['staff_id'])) {
        $currentStaffId = (string) me()['staff_id'];
    }
    if ($currentStaffId === '' && isset($pdo) && $pdo instanceof PDO) {
        $userId = me()['user_id'] ?? me()['id'] ?? $_SESSION['user_id'] ?? '';
        if ($userId !== '') {
            $stmtStaff = $pdo->prepare('SELECT staff_id FROM user_accounts WHERE user_id = ? LIMIT 1');
            $stmtStaff->execute([$userId]);
            $currentStaffId = (string) ($stmtStaff->fetchColumn() ?: '');
        }
    }
}

$id          = trim((string) ($_GET['id'] ?? ''));
$m           = mat_load_for_manage($id);
$pageTitle   = 'Edit Material';
$submitLabel = 'Save Changes';
$errors      = [];

// Enforce ownership: tutors can only edit materials they created themselves
if ($isTutor) {
    $ownerStaffId = (string) ($m['created_by_staff_id'] ?? '');
    if ($currentStaffId === '' || $ownerStaffId === '' || $ownerStaffId !== $currentStaffId) {
        http_response_code(403);
        if (function_exists('mat_flash')) {
            mat_flash('error', 'You can only edit study materials that you uploaded.');
        }
        if (function_exists('go')) {
            go('materials/index.php');
        }
        exit('Access denied: you can only edit your own study materials.');
    }
}

$originalOwnerStaffId = $m['created_by_staff_id'] ?? null;
$originalReleaseDate  = (string) ($m['release_date'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$posted, $errors] = mat_read_post($originalReleaseDate);
    $errors = array_merge($errors, mat_validate_uploads('attachments'));

    $m = array_merge($m, $posted);

    if ($isTutor) {
        $m['created_by_staff_id'] = $currentStaffId;
    } else {
        $m['created_by_staff_id'] = $originalOwnerStaffId;
    }

    if (empty($errors)) {
        mat_update($id, $m);
        mat_back(
            mat_upload_summary($id, 'Study material updated successfully.'),
            'materials/view_material.php?id=' . urlencode($id)
        );
    }
}

[$subjects, $classes] = mat_form_options();

require __DIR__ . '/../includes/header.php';
mat_css();
require __DIR__ . '/material_template.php';
require __DIR__ . '/../includes/footer.php';