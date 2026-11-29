<?php
require_once __DIR__ . '/../includes/material_functions.php';

mat_require_role(['admin', 'staff']);

$id          = trim((string) ($_GET['id'] ?? ''));
$m           = mat_load_for_manage($id);
$pageTitle   = 'Edit Material';
$submitLabel = 'Save Changes';
$errors      = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$posted, $errors] = mat_read_post();
    $m = array_merge($m, $posted);

    if (empty($errors)) {
        mat_update($id, $m);
        mat_back(
            mat_upload_summary($id, 'Material updated.'),
            'materials/view_material.php?id=' . urlencode($id)
        );
    }
}

[$subjects, $classes] = mat_form_options();

require __DIR__ . '/../includes/header.php';
mat_css();
require __DIR__ . '/material_template.php';
require __DIR__ . '/../includes/footer.php';