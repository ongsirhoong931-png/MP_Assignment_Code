<?php
require_once __DIR__ . '/../includes/material_functions.php';

mat_require_role(['admin']);

$pageTitle = 'Create Study Material';
$submitLabel = 'Create Material';

$m = mat_default();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    [$m, $errors] = mat_read_post();

    if (empty($errors)) {

        try {
            $id = mat_create($m);

            $message = mat_upload_summary(
                $id,
                'Material created.'
            );

            mat_back(
                $message,
                'materials/view_material.php?id=' . urlencode($id)
            );

        } catch (Throwable $e) {
            error_log('Create Material Error: ' . $e->getMessage());
            $errors[] = 'Unable to create material: ' . $e->getMessage();
        }
    }
}

[$subjects, $classes] = mat_form_options();

require __DIR__ . '/../includes/header.php';
mat_css();
?>

<link rel="stylesheet"
      href="<?= h(url('assets/css/material-pages.css')) ?>">

<div class="material-form-page">

    <div class="material-form-card">

        <h2>Create Study Material</h2>

        <p class="form-subtitle">
            Upload new learning resources and documents.
        </p>

        <?php if (!empty($errors)): ?>

            <div class="material-alert material-alert-error">
                <ul>
                    <?php foreach ($errors as $err): ?>
                        <li><?= h($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>

        <?php endif; ?>

        <form method="post"
              enctype="multipart/form-data"
              class="material-form">

            <input type="hidden"
                   name="csrf"
                   value="<?= h(csrf()) ?>">

            <div class="form-group">

                <label for="title">Title *</label>

                <input
                    type="text"
                    id="title"
                    name="title"
                    maxlength="200"
                    required
                    value="<?= h($m['title']) ?>"
                    placeholder="Enter material title..."
                >

            </div>

            <div class="form-group">

                <label for="description">Description</label>

                <textarea
                    id="description"
                    name="description"
                    rows="3"
                    placeholder="Brief summary or instructions..."
                ><?= h($m['description']) ?></textarea>

            </div>

            <div class="form-group">

                <label for="subject_id">Subject *</label>

                <select id="subject_id" name="subject_id" required>

                    <option value="">-- Select Subject --</option>

                    <?php foreach ($subjects as $subject): ?>

                        <option
                            value="<?= h($subject['subject_id']) ?>"
                            <?= (string)($m['subject_id'] ?? '') === (string)$subject['subject_id'] ? 'selected' : '' ?>
                        >
                            <?= h($subject['subject_code'] . ' - ' . $subject['subject_name']) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="form-group">

                <label for="class_id">Target Class *</label>

                <select id="class_id" name="class_id" required>

                    <option value="">-- Select Class --</option>

                    <?php foreach ($classes as $class): ?>

                        <option
                            value="<?= h($class['class_id']) ?>"
                            <?= (string)($m['class_id'] ?? '') === (string)$class['class_id'] ? 'selected' : '' ?>
                        >
                            <?= h(
                                $class['grade_level'] . ' ' .
                                $class['section']
                            ) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="form-group">

                <label for="content_type">Material Type</label>

                <select id="content_type" name="content_type">

                    <?php foreach (MAT_TYPES as $type): ?>

                        <option
                            value="<?= h($type) ?>"
                            <?= ($m['content_type'] ?? 'Document') === $type ? 'selected' : '' ?>
                        >
                            <?= h($type) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="form-group">

                <label for="attachments">Attachments</label>

                <input
                    type="file"
                    id="attachments"
                    name="attachments[]"
                    multiple
                    accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.png,.jpg,.jpeg,.zip,.txt"
                >

                <small>Maximum 10MB per file.</small>

            </div>

            <div class="form-group">

                <label for="release_date">Release Date</label>

                <input
                    type="date"
                    id="release_date"
                    name="release_date"
                    value="<?= h($m['release_date'] ?? date('Y-m-d')) ?>"
                >

            </div>

            <div class="publish-option">

                <input
                    type="checkbox"
                    id="is_published"
                    name="is_published"
                    value="1"
                    <?= !empty($m['is_published']) ? 'checked' : '' ?>
                >

                <label for="is_published">
                    Publish immediately (visible to eligible students)
                </label>

            </div>

            <div class="form-actions">

                <button type="submit" class="button">
                    <?= h($submitLabel) ?>
                </button>

                <a href="<?= h(url('materials/index.php')) ?>"
                   class="button button-outline">
                    Cancel
                </a>

            </div>

        </form>

    </div>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>