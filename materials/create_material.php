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

$pageTitle = 'Create Study Material';
$submitLabel = 'Create Material';

$m = mat_default();
$errors = [];

[$subjects, $allClasses] = mat_form_options();

// For tutors, prioritize classes taught/managed by this tutor
$classes = $allClasses;
if ($isTutor && $currentStaffId !== '' && isset($pdo) && $pdo instanceof PDO) {
    $stmtTutorClasses = $pdo->prepare("
        SELECT DISTINCT c.class_id, c.grade_level, c.section
        FROM classes c
        LEFT JOIN timetable_schedules t ON t.class_id = c.class_id
        WHERE c.class_teacher_id = ?
           OR t.assigned_staff_id = ?
        ORDER BY c.grade_level ASC, c.section ASC, c.class_id ASC
    ");
    $stmtTutorClasses->execute([$currentStaffId, $currentStaffId]);
    $tutorClasses = $stmtTutorClasses->fetchAll(PDO::FETCH_ASSOC);
    if (!empty($tutorClasses)) {
        $classes = $tutorClasses;
    }
}

$allowedClassIds = array_map(
    static fn(array $c): string => (string) ($c['class_id'] ?? ''),
    $classes
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    [$m, $errors] = mat_read_post();
    $errors = array_merge($errors, mat_validate_uploads('attachments'));

    $selectedClassId = trim((string) ($m['class_id'] ?? ''));

    if ($isTutor) {
        if ($currentStaffId === '') {
            $errors[] = 'Unable to identify your tutor account.';
        }
        if ($selectedClassId === '') {
            $errors[] = 'Please choose a class so students in that class can view this study material.';
        } elseif (!empty($allowedClassIds) && !in_array($selectedClassId, $allowedClassIds, true)) {
            $errors[] = 'Please select a valid class assigned to you.';
        }
        $m['created_by_staff_id'] = $currentStaffId !== '' ? $currentStaffId : null;
    } else {
        $m['created_by_staff_id'] = null;
    }

    if (empty($errors)) {

        try {
            $id = mat_create($m);

            if ($isTutor && $currentStaffId !== '' && isset($pdo) && $pdo instanceof PDO) {
                $stmtOwner = $pdo->prepare('UPDATE study_materials SET created_by_staff_id = ? WHERE material_id = ?');
                $stmtOwner->execute([$currentStaffId, $id]);
            }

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

require __DIR__ . '/../includes/header.php';
mat_css();
?>

<link rel="stylesheet"
      href="<?= h(url('assets/css/material-pages.css')) ?>">

<div class="material-form-page">

    <div class="material-form-card">

        <h2>Create Study Material</h2>

        <p class="form-subtitle">
            <?= $isTutor
                ? 'Choose a class and upload learning resources for students in that class.'
                : 'Upload new learning resources and documents.' ?>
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

                <label for="class_id">
                    <?= $isTutor ? 'Select Class (Student Access) *' : 'Target Class *' ?>
                </label>

                <select id="class_id" name="class_id" required>

                    <option value="">-- Select Class --</option>

                    <?php foreach ($classes as $class): ?>

                        <option
                            value="<?= h($class['class_id']) ?>"
                            <?= (string)($m['class_id'] ?? '') === (string)$class['class_id'] ? 'selected' : '' ?>
                        >
                            <?= h(
                                ($class['class_id'] ?? '') . ' - ' .
                                ($class['grade_level'] ?? '') . ' ' .
                                ($class['section'] ?? '')
                            ) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

                <?php if ($isTutor): ?>
                    <small>Only students enrolled in the selected class will be able to view this material.</small>
                <?php endif; ?>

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