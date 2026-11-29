<?php
require_once __DIR__ . '/../includes/material_functions.php';

mat_require_role(['admin', 'staff']);
require_post();

$id = trim((string) ($_POST['id'] ?? $_POST['material_id'] ?? ''));

if ($id === '' && mat_role() === 'admin') {
    if (function_exists('verify_csrf')) {
        verify_csrf();
    }
    mat_delete('');
    mat_back('Material deleted.');
}

$m = mat_load_for_manage($id);
mat_delete($m['material_id']);
mat_back('Material deleted.');