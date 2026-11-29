<?php
require_once __DIR__ . '/../includes/material_functions.php';

mat_require_role(['admin', 'staff']);
require_post();
mat_handle_delete_attachment($_POST['id'] ?? '');

/**
 * Handle deleting an attachment from delete_attachment.php.
 */
function mat_handle_delete_attachment(string $attachmentId): void
{
    if (function_exists('verify_csrf')) {
        verify_csrf();
    }

    $attachmentId = trim($attachmentId);
    if ($attachmentId === '') {
        http_response_code(400);
        exit('Attachment ID is required.');
    }

    $pdo = mat_pdo();
    $stmt = $pdo->prepare("
        SELECT attachment_id, material_id, file_path
        FROM material_attachments
        WHERE attachment_id = ?
    ");
    $stmt->execute([$attachmentId]);
    $att = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$att) {
        http_response_code(404);
        exit('Attachment not found.');
    }

    $materialId = (string) $att['material_id'];
    mat_load_for_manage($materialId);

    // Delete physical file if it exists
    if (!empty($att['file_path'])) {
        $fullPath = __DIR__ . '/../' . ltrim((string) $att['file_path'], '/');
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }

    // Remove database record
    $del = $pdo->prepare("DELETE FROM material_attachments WHERE attachment_id = ?");
    $del->execute([$attachmentId]);

    mat_back('Attachment removed.', 'materials/view_material.php?id=' . urlencode($materialId));
}