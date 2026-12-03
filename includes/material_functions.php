<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/role_check.php';

date_default_timezone_set('Asia/Kuala_Lumpur');


if (!defined('MAT_TYPES')) {
    define('MAT_TYPES', [
        'Document',
        'Lecture Notes',
        'Slides',
        'Worksheet',
        'Video',
        'Assignment',
        'Reference',
    ]);
}

/**
 * Return the active PDO connection.
 */

/**
 * Release date: required, valid, not in the past.
 * On edit, pass the original date so an unchanged old date is still allowed.
 */
function mat_validate_release_date(string $date, ?string $originalDate = null): ?string
{
    if ($date === '') {
        return 'Release date is required.';
    }
    $d = DateTime::createFromFormat('Y-m-d', $date);
    if (!$d || $d->format('Y-m-d') !== $date) {
        return 'Release date is not a valid date.';
    }
    if ($date < date('Y-m-d') && $date !== $originalDate) {
        return 'Release date cannot be in the past. Please select today or a future date.';
    }
    return null;
}

/**
 * Validate uploaded files BEFORE saving, so users see errors instead of silent skips.
 */
function mat_validate_uploads(string $field = 'attachments'): array
{
    $errors = [];
    if (empty($_FILES[$field]) || !is_array($_FILES[$field]['name'])) {
        return $errors;
    }
    $allowed = ['pdf','doc','docx','ppt','pptx','xls','xlsx','png','jpg','jpeg','zip','txt'];
    $max = 10 * 1024 * 1024;

    foreach ($_FILES[$field]['name'] as $i => $name) {
        $err  = $_FILES[$field]['error'][$i] ?? UPLOAD_ERR_NO_FILE;
        $size = (int) ($_FILES[$field]['size'][$i] ?? 0);
        if ($err === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $name = basename((string) $name);

        if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE || $size > $max) {
            $errors[] = "File \"$name\" exceeds the maximum size of 10MB.";
            continue;
        }
        if ($err !== UPLOAD_ERR_OK) {
            $errors[] = "File \"$name\" failed to upload. Please try again.";
            continue;
        }
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed, true)) {
            $errors[] = "File \"$name\" has an invalid file type. Allowed: " . implode(', ', $allowed) . '.';
        }
    }
    return $errors;
}

function mat_pdo(): PDO
{
    global $pdo;
    if (!($pdo instanceof PDO)) {
        throw new RuntimeException('Database connection ($pdo) is not initialized.');
    }
    return $pdo;
}

/**
 * Generate a unique VARCHAR(12) ID (e.g. MT1A2B3C4D5E or AT1A2B3C4D5E).
 */
function mat_new_id(PDO $pdo, string $table, string $column, string $prefix): string
{
    $check = $pdo->prepare("SELECT 1 FROM {$table} WHERE {$column} = ?");
    do {
        $id = $prefix . strtoupper(substr(bin2hex(random_bytes(5)), 0, 10));
        $check->execute([$id]);
    } while ($check->fetchColumn());

    return $id;
}

/**
 * Enforce allowed roles for material pages.
 */
function mat_require_role(array $roles): void
{
    allow_roles(...$roles);
}

/**
 * Get current user's role string.
 */
function mat_role(): string
{
    $user = function_exists('me') ? me() : ($_SESSION['user'] ?? []);
    return (string) ($user['role'] ?? ($_SESSION['role'] ?? ''));
}

/**
 * Get current user's staff_id (if logged in as staff).
 */
function mat_staff_id(): ?string
{
    $user = function_exists('me') ? me() : ($_SESSION['user'] ?? []);
    if (!empty($user['staff_id'])) {
        return (string) $user['staff_id'];
    }

    $userId = $user['user_id'] ?? $user['id'] ?? $_SESSION['user_id'] ?? null;
    if ($userId !== null && $userId !== '') {
        try {
            $pdo = mat_pdo();
            $stmt = $pdo->prepare("SELECT staff_id FROM user_accounts WHERE user_id = ? LIMIT 1");
            $stmt->execute([$userId]);
            $staffId = $stmt->fetchColumn();
            if ($staffId !== false && $staffId !== null && (string) $staffId !== '') {
                return (string) $staffId;
            }
        } catch (Throwable $e) {
            error_log('mat_staff_id lookup error: ' . $e->getMessage());
        }
    }

    return null;
}

/**
 * Get current user's student_id (if logged in as student).
 */
function mat_student_id(): ?string
{
    $user = function_exists('me') ? me() : ($_SESSION['user'] ?? []);
    if (!empty($user['student_id'])) {
        return (string) $user['student_id'];
    }

    $userId = $user['user_id'] ?? $user['id'] ?? $_SESSION['user_id'] ?? null;
    if ($userId !== null && $userId !== '') {
        try {
            $pdo = mat_pdo();
            $stmt = $pdo->prepare("SELECT student_id FROM user_accounts WHERE user_id = ? LIMIT 1");
            $stmt->execute([$userId]);
            $studentId = $stmt->fetchColumn();
            if ($studentId !== false && $studentId !== null && (string) $studentId !== '') {
                return (string) $studentId;
            }
        } catch (Throwable $e) {
            error_log('mat_student_id lookup error: ' . $e->getMessage());
        }
    }

    return null;
}

/**
 * Check whether a student is enrolled in a given class_id.
 */
function mat_student_enrolled_in_class(string $studentId, string $classId): bool
{
    if ($studentId === '' || $classId === '') {
        return false;
    }

    $pdo = mat_pdo();
    $stmt = $pdo->prepare("
        SELECT 1
        FROM student_enrolments
        WHERE student_id = ? AND class_id = ?
        LIMIT 1
    ");
    $stmt->execute([$studentId, $classId]);
    return (bool) $stmt->fetchColumn();
}

/**
 * Check if current user can view a material record.
 */
function mat_can_view(array $mat): bool
{
    $role = mat_role();
    if ($role === 'admin') {
        return true;
    }
    if ($role === 'staff') {
        if (mat_can_manage($mat)) {
            return true;
        }
        return (int) ($mat['is_published'] ?? 0) === 1;
    }
    if ($role === 'student') {
        if ((int) ($mat['is_published'] ?? 0) !== 1) {
            return false;
        }
        $studentId = mat_student_id() ?? '';
        $classId   = trim((string) ($mat['class_id'] ?? ''));
        return mat_student_enrolled_in_class($studentId, $classId);
    }
    return false;
}

/**
 * Check if current user can edit/delete/manage a material record.
 */
function mat_can_manage(array $mat): bool
{
    $role = mat_role();
    if ($role === 'admin') {
        return true;
    }
    if ($role === 'staff') {
        $staffId = mat_staff_id();
        $creatorId = isset($mat['created_by_staff_id']) && $mat['created_by_staff_id'] !== ''
            ? (string) $mat['created_by_staff_id']
            : null;
        return $staffId !== null && $creatorId !== null && $staffId === $creatorId;
    }
    return false;
}

/**
 * Load a single material and verify view permission.
 */
function mat_load_for_view(string $id): array
{
    $pdo = mat_pdo();
    $stmt = $pdo->prepare("SELECT * FROM study_materials WHERE material_id = ?");
    $stmt->execute([$id]);
    $m = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$m) {
        http_response_code(404);
        exit('Study material not found.');
    }

    if (!mat_can_view($m)) {
        http_response_code(403);
        exit('You do not have permission to view this material.');
    }

    return $m;
}

/**
 * Load a single material and verify manage permission.
 */
function mat_load_for_manage(string $id): array
{
    if ($id === '') {
        http_response_code(400);
        exit('Material ID is required.');
    }

    $pdo = mat_pdo();
    $stmt = $pdo->prepare("SELECT * FROM study_materials WHERE material_id = ?");
    $stmt->execute([$id]);
    $m = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$m) {
        http_response_code(404);
        exit('Study material not found.');
    }

    if (!mat_can_manage($m)) {
        http_response_code(403);
        exit('You do not have permission to manage this material.');
    }

    return $m;
}

/**
 * Return [$info, $attachments] for view_material.php.
 */
function mat_details(string $id): array
{
    $pdo = mat_pdo();

    $stmt = $pdo->prepare("
        SELECT
            sm.*,
            s.subject_name,
            s.subject_code,
            c.grade_level,
            c.section,
            st.staff_name
        FROM study_materials sm
        LEFT JOIN subjects s ON s.subject_id = sm.subject_id
        LEFT JOIN classes c ON c.class_id = sm.class_id
        LEFT JOIN staff st ON st.staff_id = sm.created_by_staff_id
        WHERE sm.material_id = ?
    ");
    $stmt->execute([$id]);
    $info = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

    $attStmt = $pdo->prepare("
        SELECT *
        FROM material_attachments
        WHERE material_id = ?
        ORDER BY uploaded_at DESC, attachment_id DESC
    ");
    $attStmt->execute([$id]);
    $attachments = $attStmt->fetchAll(PDO::FETCH_ASSOC);

    return [$info, $attachments];
}

/**
 * Default values for a new material form.
 */
function mat_default(): array
{
    return [
        'title'             => '',
        'description'       => '',
        'subject_id'        => '',
        'class_id'          => '',
        'content_type'      => 'Document',
        'rich_text_content' => '',
        'release_date'      => date('Y-m-d'),
        'is_published'      => 0,
    ];
}

/**
 * Rich text editor templates keyed by content_type.
 */
function mat_templates(): array
{
    return [
        'Document'      => '<h2>Overview</h2><p>Write an introduction here...</p><h3>Key Points</h3><ul><li>Point 1</li><li>Point 2</li></ul>',
        'Lecture Notes' => '<h2>Lecture Topic</h2><h3>Learning Objectives</h3><ul><li>Understand...</li></ul><h3>Notes</h3><p></p><h3>Summary</h3><p></p>',
        'Slides'        => '<h2>Slide Deck Summary</h2><ul><li>Topic 1</li><li>Topic 2</li></ul>',
        'Worksheet'     => '<h2>Worksheet Instructions</h2><p>Complete the following questions:</p><ol><li>Question 1</li><li>Question 2</li></ol>',
        'Video'         => '<h2>Video Lesson</h2><p>Watch the video below and review the key takeaways.</p>',
        'Assignment'    => '<h2>Assignment Brief</h2><p><strong>Instructions:</strong></p><ol><li>Step 1</li><li>Step 2</li></ol>',
        'Reference'     => '<h2>Reference Guide</h2><p>Key formulas, definitions, and external links.</p>',
    ];
}

/**
 * Fetch subjects and classes dropdown options.
 */
function mat_form_options(): array
{
    $pdo = mat_pdo();

    $subjects = $pdo->query("
        SELECT subject_id, subject_code, subject_name
        FROM subjects
        ORDER BY subject_code ASC, subject_name ASC
    ")->fetchAll(PDO::FETCH_ASSOC);

    $classes = $pdo->query("
        SELECT class_id, grade_level, section
        FROM classes
        ORDER BY grade_level ASC, section ASC
    ")->fetchAll(PDO::FETCH_ASSOC);

    return [$subjects, $classes];
}

/**
 * Validate CSRF & read POST input for create/edit material.
 */
function mat_read_post(?string $originalDate = null): array
{
    if (function_exists('verify_csrf')) {
        verify_csrf();
    } elseif (isset($_POST['csrf'], $_SESSION['csrf']) && !hash_equals($_SESSION['csrf'], $_POST['csrf'])) {
        http_response_code(403);
        exit('Invalid CSRF token.');
    }

    $m = [
        'title'             => trim((string) ($_POST['title'] ?? '')),
        'description'       => trim((string) ($_POST['description'] ?? '')),
        'subject_id'        => trim((string) ($_POST['subject_id'] ?? '')),
        'class_id'          => trim((string) ($_POST['class_id'] ?? '')),
        'content_type'      => trim((string) ($_POST['content_type'] ?? 'Document')),
        'rich_text_content' => (string) ($_POST['rich_text_content'] ?? ''),
        'release_date'      => trim((string) ($_POST['release_date'] ?? date('Y-m-d'))),
        'is_published'      => isset($_POST['is_published']) ? 1 : 0,
    ];

    $errors = [];

    if ($m['title'] === '') {
        $errors[] = 'Title is required.';
    }
    if ($m['subject_id'] === '') {
        $errors[] = 'Subject is required.';
    }
    if ($m['class_id'] === '') {
        $errors[] = 'Target class is required.';
    }
    if (!in_array($m['content_type'], MAT_TYPES, true)) {
        $m['content_type'] = 'Document';
    }

    if (mb_strlen($m['title']) > 200) {
        $errors[] = 'Title must not exceed 200 characters.';
    }
    $dateErr = mat_validate_release_date($m['release_date'], $originalDate);
    if ($dateErr !== null) {
        $errors[] = $dateErr;
    }


    return [$m, $errors];
}

/**
 * Insert a new study material and return its new material_id.
 */
function mat_create(array $m): string
{
    $pdo = mat_pdo();
    $materialId = mat_new_id($pdo, 'study_materials', 'material_id', 'MT');
    $staffId = mat_role() === 'staff' ? mat_staff_id() : null;

    $stmt = $pdo->prepare("
        INSERT INTO study_materials (
            material_id,
            title,
            description,
            subject_id,
            class_id,
            content_type,
            rich_text_content,
            release_date,
            is_published,
            created_by_staff_id
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        $materialId,
        $m['title'],
        $m['description'],
        $m['subject_id'],
        $m['class_id'],
        $m['content_type'],
        $m['rich_text_content'],
        $m['release_date'] !== '' ? $m['release_date'] : null,
        $m['is_published'],
        $staffId,
    ]);

    return $materialId;
}

/**
 * Update an existing study material.
 */
function mat_update(string $id, array $m): void
{
    $pdo = mat_pdo();

    $stmt = $pdo->prepare("
        UPDATE study_materials
        SET
            title = ?,
            description = ?,
            subject_id = ?,
            class_id = ?,
            content_type = ?,
            rich_text_content = ?,
            release_date = ?,
            is_published = ?
        WHERE material_id = ?
    ");

    $stmt->execute([
        $m['title'],
        $m['description'],
        $m['subject_id'],
        $m['class_id'],
        $m['content_type'],
        $m['rich_text_content'],
        $m['release_date'] !== '' ? $m['release_date'] : null,
        $m['is_published'],
        $id,
    ]);
}

/**
 * Publish or unpublish a study material.
 */
function mat_set_published(string $materialId, int $isPublished): void
{
    $pdo = mat_pdo();
    $stmt = $pdo->prepare("UPDATE study_materials SET is_published = ? WHERE material_id = ?");
    $stmt->execute([$isPublished ? 1 : 0, $materialId]);
}

/**
 * Delete a study material and all of its physical and database attachments.
 */
function mat_delete(string $materialId): void
{
    $pdo = mat_pdo();

    $stmt = $pdo->prepare("SELECT file_path FROM material_attachments WHERE material_id = ?");
    $stmt->execute([$materialId]);
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $filePath) {
        if (!empty($filePath)) {
            $fullPath = __DIR__ . '/../' . ltrim((string) $filePath, '/');
            if (is_file($fullPath)) {
                @unlink($fullPath);
            }
        }
    }

    $pdo->prepare("DELETE FROM material_attachments WHERE material_id = ?")->execute([$materialId]);
    $pdo->prepare("DELETE FROM study_materials WHERE material_id = ?")->execute([$materialId]);
}

/**
 * Save uploaded files from either attachments[] (create/edit) or attachment (view).
 */
function mat_save_uploaded_files(string $materialId, array $files): int
{
    $pdo = mat_pdo();
    $uploadDir = __DIR__ . '/../uploads/materials/';

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0775, true);
    }

    $allowedExts = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'png', 'jpg', 'jpeg', 'zip', 'txt'];
    $maxBytes = 10 * 1024 * 1024; // 10MB
    $savedCount = 0;

    $stmt = $pdo->prepare("
        INSERT INTO material_attachments (
            attachment_id,
            material_id,
            file_name,
            file_path,
            file_type,
            uploaded_at
        ) VALUES (?, ?, ?, ?, ?, NOW())
    ");

    foreach ($files as $file) {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            continue;
        }
        if (($file['size'] ?? 0) > $maxBytes) {
            continue;
        }

        $origName = basename((string) $file['name']);
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if (!in_array($ext, $allowedExts, true)) {
            continue;
        }

        $attachmentId = mat_new_id($pdo, 'material_attachments', 'attachment_id', 'AT');
        $storedName = uniqid('mat_', true) . '.' . $ext;
        $destPath = $uploadDir . $storedName;
        $relPath = 'uploads/materials/' . $storedName;

        if (move_uploaded_file($file['tmp_name'], $destPath)) {
            $stmt->execute([
                $attachmentId,
                $materialId,
                $origName,
                $relPath,
                strtoupper($ext),
            ]);
            $savedCount++;
        }
    }

    return $savedCount;
}

/**
 * Process multi-file attachments[] on create/edit and return status summary.
 */
function mat_upload_summary(string $materialId, string $baseMessage): string
{
    if (empty($_FILES['attachments']) || !is_array($_FILES['attachments']['name'])) {
        return $baseMessage;
    }

    $normalized = [];
    $count = count($_FILES['attachments']['name']);
    for ($i = 0; $i < $count; $i++) {
        $normalized[] = [
            'name'     => $_FILES['attachments']['name'][$i] ?? '',
            'type'     => $_FILES['attachments']['type'][$i] ?? '',
            'tmp_name' => $_FILES['attachments']['tmp_name'][$i] ?? '',
            'error'    => $_FILES['attachments']['error'][$i] ?? UPLOAD_ERR_NO_FILE,
            'size'     => $_FILES['attachments']['size'][$i] ?? 0,
        ];
    }

    $uploaded = mat_save_uploaded_files($materialId, $normalized);
    if ($uploaded > 0) {
        return $baseMessage . " ({$uploaded} file(s) uploaded.)";
    }

    return $baseMessage;
}

/**
 * Handle single attachment upload from upload_attachment.php.
 */
function mat_handle_upload(): void
{
    if (function_exists('verify_csrf')) {
        verify_csrf();
    }

    $materialId = trim((string) ($_POST['material_id'] ?? ''));
    mat_load_for_manage($materialId);

    $uploaded = 0;
    if (!empty($_FILES['attachment'])) {
        $uploaded = mat_save_uploaded_files($materialId, [$_FILES['attachment']]);
    }

    $msg = $uploaded > 0 ? 'Attachment uploaded.' : 'No valid file uploaded.';
    mat_back($msg, 'materials/view_material.php?id=' . urlencode($materialId));
}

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

    if (!empty($att['file_path'])) {
        $fullPath = __DIR__ . '/../' . ltrim((string) $att['file_path'], '/');
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }

    $pdo->prepare("DELETE FROM material_attachments WHERE attachment_id = ?")->execute([$attachmentId]);

    mat_back('Attachment removed.', 'materials/view_material.php?id=' . urlencode($materialId));


}

/**
 * Set flash message and redirect.
 */
function mat_back(string $message, string $relativePath = 'materials/index.php'): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['flash_message'] = $message;

    $target = function_exists('url') ? url($relativePath) : '../' . ltrim($relativePath, '/');
    header('Location: ' . $target);
    exit;
}

function mat_flash_show(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (!empty($_SESSION['flash_message'])) {
        $msg = htmlspecialchars((string) $_SESSION['flash_message'], ENT_QUOTES, 'UTF-8');
        unset($_SESSION['flash_message']);
        echo '<div class="alert alert-success" role="alert">' . $msg . '</div>';
    }
}

/**
 * Render rich text content safely.
 */
function mat_render_content(?string $html): string
{
    return (string) ($html ?? '');
}

/**
 * Output base material stylesheet link.
 */
function mat_css(): void
{
    $href = function_exists('url') ? url('assets/css/material.css') : '../assets/css/material.css';
    echo '<link rel="stylesheet" href="' . htmlspecialchars($href, ENT_QUOTES, 'UTF-8') . '">' . "\n";
}

/**
 * Output confirmation dialog script for forms with data-confirm.
 */
function mat_confirm_assets(): void
{
    echo <<<HTML
<script>
document.addEventListener('submit', function (e) {
    const form = e.target;
    if (form && form.dataset && form.dataset.confirm) {
        if (!confirm(form.dataset.confirm)) {
            e.preventDefault();
        }
    }
});
</script>
HTML;
}

/**
 * Output KaTeX assets for math rendering on view_material.php.
 */
function mat_katex_assets(): void
{
    echo <<<HTML
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/katex.min.css">
<script defer src="https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/katex.min.js"></script>
<script defer src="https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/contrib/auto-render.min.js"
        onload="renderMathInElement(document.body);"></script>
HTML;
}

/* =====================================================================
 * SUCCESS MESSAGE POPUP (added)
 * Works on any page that includes this file, no other page needs editing.
 * On the page after a redirect (GET), it takes the saved message from the
 * session and injects a popup just before </body>.
 * ===================================================================== */
function mat_toast_inject(string $buffer): string
{
    $msg = $GLOBALS['mat_pending_toast'] ?? '';
    if ($msg === '') {
        return $buffer;
    }

    $safe = htmlspecialchars((string) $msg, ENT_QUOTES, 'UTF-8');
    $html = '<style>
#mat-toast{position:fixed;top:20px;right:20px;z-index:99999;max-width:360px;
padding:14px 18px;border-radius:10px;background:#16a34a;color:#fff;font-size:0.95rem;
font-weight:600;box-shadow:0 10px 25px rgba(0,0,0,.3);opacity:1;transition:opacity .5s,transform .5s;}
#mat-toast.mat-toast-hide{opacity:0;transform:translateY(-10px);}
</style>
<div id="mat-toast" role="alert">&#10004; ' . $safe . '</div>
<script>
setTimeout(function(){var t=document.getElementById("mat-toast");if(t){t.classList.add("mat-toast-hide");setTimeout(function(){t.remove();},600);}},4000);
</script>';

    $pos = strripos($buffer, '</body>');
    if ($pos === false) {
        return $buffer . $html;
    }
    return substr($buffer, 0, $pos) . $html . substr($buffer, $pos);
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (!empty($_SESSION['flash_message'])) {
        $GLOBALS['mat_pending_toast'] = (string) $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        ob_start('mat_toast_inject');
    }
}