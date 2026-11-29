
<?php
require_once __DIR__ . '/../includes/material_functions.php';

mat_require_role(['admin', 'staff', 'student']);

$id = trim($_GET['id'] ?? '');

if ($id === '') {
    http_response_code(400);
    exit('Material ID is required.');
}

$m = mat_load_for_view($id);

[$info, $attachments] = mat_details($id);

$canManage = mat_can_manage($m);

$pageTitle = $m['title'];

require __DIR__ . '/../includes/header.php';

mat_css();
mat_confirm_assets();
?>

<link rel="stylesheet"
      href="<?= h(url('assets/css/material-pages.css')) ?>">

<div class="material-view-page">

    <p>
        <a href="<?= h(url('materials/index.php')) ?>">
            ← Back to materials
        </a>
    </p>

    <h1><?= h($m['title']) ?></h1>

    <div class="material-view-status">

        <span class="material-badge <?= $m['is_published'] ? 'badge-published' : 'badge-draft' ?>">
            <?= $m['is_published'] ? 'Published' : 'Draft' ?>
        </span>

        <span class="material-badge">
            <?= h($m['content_type']) ?>
        </span>

    </div>

    <div class="material-information">

        <p>
            <strong>Subject:</strong>
            <?= h(($info['subject_code'] ?? '') . ' ' . ($info['subject_name'] ?? '')) ?>
        </p>

        <p>
            <strong>Class:</strong>
            <?= h(($info['grade_level'] ?? '') . ' ' . ($info['section'] ?? '')) ?>
        </p>

        <p>
            <strong>By:</strong>
            <?= h($info['staff_name'] ?? 'Admin') ?>
        </p>

        <p>
            <strong>Release date:</strong>
            <?= h($m['release_date'] ?? '-') ?>
        </p>

    </div>

    <?php if (!empty($m['description'])): ?>

        <p class="material-view-description">
            <?= h($m['description']) ?>
        </p>

    <?php endif; ?>

    <?php if (!empty($m['rich_text_content'])): ?>

        <div class="material-content">
            <?= mat_render_content($m['rich_text_content']) ?>
        </div>

    <?php endif; ?>

    <?php mat_katex_assets(); ?>

    <p>
        <a class="button button-outline"
           target="_blank"
           href="<?= h(url('materials/export_pdf.php?id=' . urlencode($id))) ?>">
            Print / Save as PDF
        </a>
    </p>

    <h2 id="attachments">Attachments</h2>

    <?php if (empty($attachments)): ?>

        <p>No attachments yet.</p>

    <?php else: ?>

        <div class="material-attachments">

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

                        <tr>

                            <td><?= h($a['file_name']) ?></td>

                            <td><?= h($a['file_type']) ?></td>

                            <td><?= h($a['uploaded_at']) ?></td>

                            <td>

                                <?php if (!empty($a['file_path'])): ?>

                                    <a href="<?= h(url(
                                        'materials/download_attachment.php?id=' .
                                        urlencode($a['attachment_id'])
                                    )) ?>">
                                        Download
                                    </a>

                                <?php else: ?>

                                    <span>No file</span>

                                <?php endif; ?>

                                <?php if ($canManage): ?>

                                    <form
                                        method="post"
                                        action="<?= h(url('materials/delete_attachment.php')) ?>"
                                        class="inline-form"
                                        data-confirm="Remove this file?"
                                    >

                                        <input type="hidden"
                                               name="csrf"
                                               value="<?= h(csrf()) ?>">

                                        <input type="hidden"
                                               name="id"
                                               value="<?= h($a['attachment_id']) ?>">

                                        <button type="submit" class="link-button">
                                            Remove
                                        </button>

                                    </form>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    <?php endif; ?>

    <?php if ($canManage): ?>

        <h2>Upload Attachment</h2>

        <form
            method="post"
            action="<?= h(url('materials/upload_attachment.php')) ?>"
            enctype="multipart/form-data"
            class="material-form"
        >

            <input type="hidden"
                   name="material_id"
                   value="<?= h($id) ?>">

            <input type="hidden"
                   name="csrf"
                   value="<?= h(csrf()) ?>">

            <input type="file" name="attachment" required>

            <button class="button" type="submit">
                Upload
            </button>

        </form>

        <div class="material-actions">

            <a class="button"
               href="<?= h(url('materials/edit_material.php?id=' . urlencode($id))) ?>">
                Edit
            </a>

            <form
                method="post"
                action="<?= h(url(
                    $m['is_published']
                        ? 'materials/ubpublish_material.php'
                        : 'materials/publish_material.php'
                )) ?>"
                class="inline-form"
            >

                <input type="hidden" name="id" value="<?= h($id) ?>">

                <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">

                <button class="button button-outline" type="submit">
                    <?= $m['is_published'] ? 'Unpublish' : 'Publish' ?>
                </button>

            </form>

            <form
                method="post"
                action="<?= h(url('materials/delete_material.php')) ?>"
                class="inline-form"
                data-confirm="Delete this material and its attachments?"
            >

                <input type="hidden" name="id" value="<?= h($id) ?>">

                <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">

                <button class="button button-outline" type="submit">
                    Delete
                </button>

            </form>

        </div>

    <?php endif; ?>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
