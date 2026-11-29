<?php
require_once __DIR__ . '/../includes/material_functions.php';

mat_require_role(['admin', 'staff', 'student']);

$attId = trim((string) ($_GET['id'] ?? ''));
if ($attId === '') {
    http_response_code(400);
    exit('Attachment ID is required.');
}

$pdo = mat_pdo();
$stmt = $pdo->prepare("SELECT * FROM material_attachments WHERE attachment_id = ?");
$stmt->execute([$attId]);
$att = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$att) {
    http_response_code(404);
    exit('Attachment not found.');
}

mat_load_for_view((string) $att['material_id']);

$fullPath = __DIR__ . '/../' . ltrim((string) $att['file_path'], '/');
if (!is_file($fullPath)) {
    http_response_code(404);
    exit('File not found on server.');
}

$ext = strtolower(pathinfo((string) $att['file_name'], PATHINFO_EXTENSION));
$mimeMap = [
    'pdf'  => 'application/pdf',
    'png'  => 'image/png',
    'jpg'  => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'txt'  => 'text/plain; charset=utf-8',
];

$isPreview = isset($_GET['preview']) && $_GET['preview'] === '1';
$contentType = $mimeMap[$ext] ?? 'application/octet-stream';
$disposition = ($isPreview && isset($mimeMap[$ext])) ? 'inline' : 'attachment';

header('Content-Type: ' . $contentType);
header('Content-Disposition: ' . $disposition . '; filename="' . basename((string) $att['file_name']) . '"');
header('Content-Length: ' . filesize($fullPath));
readfile($fullPath);
exit;