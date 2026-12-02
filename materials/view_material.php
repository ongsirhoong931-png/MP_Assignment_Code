<?php
require_once __DIR__ . '/../includes/material_functions.php';

mat_require_role(['admin', 'staff', 'student']);

$id = trim((string) ($_GET['id'] ?? ''));

if ($id === '') {
    http_response_code(400);
    exit('Material ID is required.');
}

$m = mat_load_for_view($id);

[$info, $attachments] = mat_details($id);

$role = (string) (me()['role'] ?? '');
$isAdmin = ($role === 'admin');
$isTutor = ($role === 'staff');
$isStudent = ($role === 'student');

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

$currentStudentId = '';
if ($isStudent) {
    if (!empty(me()['student_id'])) {
        $currentStudentId = (string) me()['student_id'];
    }
    if ($currentStudentId === '' && isset($pdo) && $pdo instanceof PDO) {
        $userId = me()['user_id'] ?? me()['id'] ?? $_SESSION['user_id'] ?? '';
        if ($userId !== '') {
            $stmtStudent = $pdo->prepare('SELECT student_id FROM user_accounts WHERE user_id = ? LIMIT 1');
            $stmtStudent->execute([$userId]);
            $currentStudentId = (string) ($stmtStudent->fetchColumn() ?: '');
        }
    }

    // Students can only view published materials for classes they are enrolled in
    $matClassId = trim((string) ($m['class_id'] ?? ''));
    $isPublished = (int) ($m['is_published'] ?? 0) === 1;
    $isEnrolled = false;

    if ($isPublished && $matClassId !== '' && $currentStudentId !== '' && isset($pdo) && $pdo instanceof PDO) {
        $stmtEnrol = $pdo->prepare('
            SELECT 1
            FROM student_enrolments
            WHERE student_id = ? AND class_id = ?
            LIMIT 1
        ');
        $stmtEnrol->execute([$currentStudentId, $matClassId]);
        $isEnrolled = (bool) $stmtEnrol->fetchColumn();
    }

    if (!$isPublished || !$isEnrolled) {
        http_response_code(403);
        if (function_exists('go')) {
            go('materials/index.php');
        }
        exit('Access denied: you are not enrolled in this class or this material is not published.');
    }
}

// Strict ownership rule: Admin can manage all; Tutor can manage only own uploads; Student cannot manage
$canManage = false;
if ($isAdmin) {
    $canManage = true;
} elseif ($isTutor && $currentStaffId !== '') {
    $canManage = ((string) ($m['created_by_staff_id'] ?? '') === $currentStaffId);
}

$pageTitle = $m['title'];

require __DIR__ . '/../includes/header.php';

mat_css();
mat_confirm_assets();
mat_katex_assets();
?>

<link rel="stylesheet" href="<?= h(url('assets/css/material-pages.css')) ?>">

<div class="material-view-page">

    <!-- Top Navigation & Action Bar -->
    <div class="material-view-topbar">
        <a href="<?= h(url('materials/index.php')) ?>" class="material-back-link">
            ← Back to materials
        </a>

        <?php if ($canManage): ?>
            <div class="material-top-actions">
                <a class="mat-btn mat-btn-primary"
                   href="<?= h(url('materials/edit_material.php?id=' . urlencode($id))) ?>">
                    Edit
                </a>

                <form method="post"
                      action="<?= h(url(
                          $m['is_published']
                              ? 'materials/ubpublish_material.php'
                              : 'materials/publish_material.php'
                      )) ?>">
                    <input type="hidden" name="id" value="<?= h($id) ?>">
                    <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
                    <button class="mat-btn mat-btn-outline" type="submit">
                        <?= $m['is_published'] ? 'Unpublish' : 'Publish' ?>
                    </button>
                </form>

                <form method="post"
                      action="<?= h(url('materials/delete_material.php')) ?>"
                      data-confirm="Delete this material and its attachments?">
                    <input type="hidden" name="id" value="<?= h($id) ?>">
                    <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
                    <button class="mat-btn mat-btn-danger" type="submit">
                        Delete
                    </button>
                </form>
            </div>
        <?php endif; ?>
    </div>

    <!-- Header & Metadata Grid Card -->
    <div class="material-detail-card">
        <div class="material-detail-header">
            <div>
                <h1><?= h($m['title']) ?></h1>
                <div class="material-view-status">
                    <span class="material-badge <?= $m['is_published'] ? 'badge-published' : 'badge-draft' ?>">
                        <?= $m['is_published'] ? 'Published' : 'Draft' ?>
                    </span>
                    <span class="material-badge">
                        <?= h($m['content_type']) ?>
                    </span>
                </div>
            </div>
        </div>

        <div class="material-meta-grid">
            <div class="material-meta-item">
                <span class="material-meta-label">Subject</span>
                <span class="material-meta-value">
                    <?= h(trim(($info['subject_code'] ?? '') . ' ' . ($info['subject_name'] ?? '-'))) ?>
                </span>
            </div>

            <div class="material-meta-item">
                <span class="material-meta-label">Class</span>
                <span class="material-meta-value">
                    <?= h(trim(($info['grade_level'] ?? '') . ' ' . ($info['section'] ?? '-'))) ?>
                </span>
            </div>

            <div class="material-meta-item">
                <span class="material-meta-label">Uploaded By</span>
                <span class="material-meta-value">
                    <?= h($info['staff_name'] ?? 'Admin') ?>
                </span>
            </div>

            <div class="material-meta-item">
                <span class="material-meta-label">Release Date</span>
                <span class="material-meta-value">
                    <?= h($m['release_date'] ?? '-') ?>
                </span>
            </div>
        </div>
    </div>

    <!-- Overview & Content Card -->
    <?php if (!empty($m['description']) || !empty($m['rich_text_content'])): ?>
        <div class="material-section-card">
            <h2 class="material-section-title">Overview & Notes</h2>

            <?php if (!empty($m['description'])): ?>
                <p class="material-desc-text">
                    <?= nl2br(h($m['description'])) ?>
                </p>
            <?php endif; ?>

            <?php if (!empty($m['rich_text_content'])): ?>
                <div class="material-rich-body">
                    <?= mat_render_content($m['rich_text_content']) ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <!-- Attachments Card -->
    <div class="material-section-card" id="attachments">
        <h2 class="material-section-title">Attachments (<?= count($attachments) ?>)</h2>

        <?php if (empty($attachments)): ?>
            <p class="material-desc-text" style="margin-bottom: <?= $canManage ? '18px' : '0' ?>;">
                No attachments yet.
            </p>
        <?php else: ?>
            <div class="material-table-wrap">
                <table class="material-table">
                    <thead>
                        <tr>
                            <th>File</th>
                            <th>Type</th>
                            <th>Uploaded</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($attachments as $a): ?>
                            <?php
                            $nameExt = strtolower((string) pathinfo((string) ($a['file_name'] ?? ''), PATHINFO_EXTENSION));
                            $typeExt = strtolower(ltrim((string) ($a['file_type'] ?? ''), '.'));
                            $ext = $nameExt !== '' ? $nameExt : $typeExt;
                            $canPreview = !empty($a['file_path']) && in_array($ext, ['pdf', 'png', 'jpg', 'jpeg', 'txt'], true);
                            $previewUrl = url('materials/download_attachment.php?id=' . urlencode($a['attachment_id']) . '&preview=1');
                            ?>
                            <tr>
                                <td><?= h($a['file_name']) ?></td>
                                <td>
                                    <span class="att-type-pill"><?= h($a['file_type'] ?: strtoupper($ext)) ?></span>
                                </td>
                                <td><?= h($a['uploaded_at']) ?></td>
                                <td>
                                    <div class="att-actions-cell">
                                        <?php if ($canPreview): ?>
                                            <button type="button"
                                                    class="mat-btn mat-btn-primary mat-btn-sm js-preview-btn"
                                                    data-url="<?= h($previewUrl) ?>"
                                                    data-name="<?= h($a['file_name']) ?>">
                                                Preview
                                            </button>
                                        <?php endif; ?>

                                        <?php if (!empty($a['file_path'])): ?>
                                            <a class="mat-btn mat-btn-outline mat-btn-sm"
                                               href="<?= h(url(
                                                   'materials/download_attachment.php?id=' .
                                                   urlencode($a['attachment_id'])
                                               )) ?>">
                                                Download
                                            </a>
                                        <?php else: ?>
                                            <span>No file</span>
                                        <?php endif; ?>

                                        <?php if ($canManage): ?>
                                            <form method="post"
                                                  action="<?= h(url('materials/delete_attachment.php')) ?>"
                                                  data-confirm="Remove this file?">
                                                <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
                                                <input type="hidden" name="id" value="<?= h($a['attachment_id']) ?>">
                                                <button type="submit" class="mat-btn mat-btn-danger mat-btn-sm">
                                                    Remove
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Inline File Preview Panel -->
            <div id="att-preview-box" class="material-preview-box" hidden>
                <div class="material-preview-header">
                    <span id="att-preview-title" class="material-preview-title">Preview</span>
                    <button type="button" id="att-preview-close" class="mat-btn mat-btn-outline mat-btn-sm">
                        Close Preview
                    </button>
                </div>
                <iframe id="att-preview-frame" class="material-preview-frame" title="Attachment Preview"></iframe>
            </div>
        <?php endif; ?>

        <?php if ($canManage): ?>
            <form method="post"
                  action="<?= h(url('materials/upload_attachment.php')) ?>"
                  enctype="multipart/form-data"
                  class="material-upload-bar"
                  style="margin-top: 18px;">
                <input type="hidden" name="material_id" value="<?= h($id) ?>">
                <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
                <input type="file"
                       name="attachment"
                       required
                       accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.png,.jpg,.jpeg,.zip,.txt">
                <button class="mat-btn mat-btn-primary" type="submit">
                    Upload Attachment
                </button>
            </form>
        <?php endif; ?>
    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var box   = document.getElementById('att-preview-box');
    var frame = document.getElementById('att-preview-frame');
    var title = document.getElementById('att-preview-title');
    var close = document.getElementById('att-preview-close');
    if (!box || !frame) return;

    document.querySelectorAll('.js-preview-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (title) {
                title.textContent = 'Preview: ' + (btn.dataset.name || 'Document');
            }
            frame.src = btn.dataset.url;
            box.hidden = false;
            box.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        });
    });

    if (close) {
        close.addEventListener('click', function () {
            box.hidden = true;
            frame.src = 'about:blank';
        });
    }
});
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>