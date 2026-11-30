<?php
require_once __DIR__ . '/../includes/material_functions.php';

mat_require_role(['admin', 'staff']);
require_post();

$role = (string) (me()['role'] ?? (function_exists('mat_role') ? mat_role() : ''));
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

$id = trim((string) ($_POST['id'] ?? $_POST['material_id'] ?? ''));

if ($id === '' && $isAdmin) {
    if (function_exists('verify_csrf')) {
        verify_csrf();
    }
    mat_delete('');
    mat_back('Material deleted.');
}

$m = mat_load_for_manage($id);

// Enforce ownership: tutors can only delete materials they created themselves
if ($isTutor) {
    $ownerStaffId = (string) ($m['created_by_staff_id'] ?? '');
    if ($currentStaffId === '' || $ownerStaffId === '' || $ownerStaffId !== $currentStaffId) {
        http_response_code(403);
        if (function_exists('mat_flash')) {
            mat_flash('error', 'You can only delete study materials that you uploaded.');
        }
        if (function_exists('go')) {
            go('materials/index.php');
        }
        exit('Access denied: you can only delete your own study materials.');
    }
}

mat_delete($m['material_id']);
mat_back('Material deleted.');