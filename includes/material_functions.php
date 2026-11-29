
<?php
require_once __DIR__ . '/../includes/material_functions.php';

mat_require_role(['admin', 'staff', 'student']);

$role = mat_role();
$pageTitle = 'Study Materials';

$materials = [];
$loadError = false;

try {
    $pdo = mat_pdo();

    // Use the actual database structure from material_functions.php.
    $stmt = $pdo->query("
        SELECT
            sm.*,
            s.subject_name,
            s.subject_code,
            c.grade_level,
            c.section,
            st.staff_name
        FROM study_materials sm
        LEFT JOIN subjects s
            ON s.subject_id = sm.subject_id
        LEFT JOIN classes c
            ON c.class_id = sm.class_id
        LEFT JOIN staff st
            ON st.staff_id = sm.created_by_staff_id
        ORDER BY sm.release_date DESC, sm.material_id DESC
    ");

    $allMaterials = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Apply the existing role and visibility rules.
    foreach ($allMaterials as $mat) {
        if (mat_can_view($mat)) {
            $materials[] = $mat;
        }
    }

} catch (Throwable $e) {
    error_log('Study Materials Error: ' . $e->getMessage());
    $loadError = true;
}

require __DIR__ . '/../includes/header.php';

// Load external stylesheets.
mat_css();
?>

<link rel="stylesheet"
      href="<?= h(url('assets/css/material-pages.css')) ?>">

<div class="materials-page">

    <!-- Page Header -->
    <div class="materials-header">

        <div class="materials-heading">
            <h1>Study Materials</h1>
            <p>Access and manage learning resources and lecture PDFs.</p>
        </div>

        <?php if ($role === 'admin'): ?>
            <a href="<?= h(url('materials/create_material.php')) ?>"
               class="button materials-add-btn">
                <span>+</span> Add Material
            </a>
        <?php endif; ?>

    </div>

    <?php if ($loadError): ?>

        <div class="materials-message error-message">
            Unable to load study materials.
            Please check your database configuration.
        </div>

    <?php elseif (empty($materials)): ?>

        <div class="materials-empty">

            <div class="empty-icon">📚</div>

            <h2>No study materials available yet</h2>

            <p>
                <?php if ($role === 'admin'): ?>
                    Click the Add Material button above to upload your first document.
                <?php else: ?>
                    Check back later when new learning resources are published.
                <?php endif; ?>
            </p>

        </div>

    <?php else: ?>

        <!-- Materials Summary -->
        <div class="materials-summary">
            <div>
                <h2>Available Resources</h2>
                <p>
                    <?= count($materials) ?>
                    <?= count($materials) === 1 ? 'material' : 'materials' ?> found
                </p>
            </div>
        </div>

        <!-- Materials Grid -->
        <div class="materials-grid">

            <?php foreach ($materials as $mat): ?>

                <?php
                    $id = $mat['material_id'];
                    $canManage = mat_can_manage($mat);

                    $releaseDate = !empty($mat['release_date'])
                        ? date('d M Y', strtotime($mat['release_date']))
                        : 'No release date';

                    $subject = $mat['subject_name'] ?? 'General';

                    $className = trim(
                        ($mat['grade_level'] ?? '') . ' ' .
                        ($mat['section'] ?? '')
                    );

                    $staffName = $mat['staff_name'] ?? 'Admin';
                ?>

                <article class="material-card">

                    <!-- Card Header -->
                    <div class="material-card-top">

                        <span class="material-subject">
                            <?= h($subject) ?>
                        </span>

                        <span class="material-date">
                            <?= h($releaseDate) ?>
                        </span>

                    </div>

                    <!-- Card Content -->
                    <div class="material-card-content">

                        <h3>
                            <?= h($mat['title'] ?? 'Untitled Material') ?>
                        </h3>

                        <p class="material-description">
                            <?= h(
                                !empty($mat['description'])
                                    ? $mat['description']
                                    : 'No description provided.'
                            ) ?>
                        </p>

                        <div class="material-details">

                            <?php if ($className !== ''): ?>
                                <span>
                                    <strong>Class:</strong>
                                    <?= h($className) ?>
                                </span>
                            <?php endif; ?>

                            <span>
                                <strong>By:</strong>
                                <?= h($staffName) ?>
                            </span>

                            <span>
                                <strong>Type:</strong>
                                <?= h($mat['content_type'] ?? 'Document') ?>
                            </span>

                        </div>

                    </div>

                    <!-- Card Footer -->
                    <div class="material-card-footer">

                        <span class="material-status
                            <?= (int)$mat['is_published'] === 1
                                ? 'status-published'
                                : 'status-draft' ?>">

                            <?= (int)$mat['is_published'] === 1
                                ? '● Published'
                                : '● Draft' ?>

                        </span>

                        <div class="material-actions">

                            <a href="<?= h(url(
                                'materials/view_material.php?id=' .
                                urlencode($id)
                            )) ?>"
                               class="button view-material-btn">
                                View Material
                            </a>

                            <?php if ($role === 'admin' || $canManage): ?>

                                <a href="<?= h(url(
                                    'materials/edit_material.php?id=' .
                                    urlencode($id)
                                )) ?>"
                                   class="button button-outline material-icon-btn"
                                   title="Edit Material">
                                    ✏️
                                </a>

                                <?php if ($role === 'admin'): ?>

                                    <form method="post"
                                          action="<?= h(url('materials/delete_material.php')) ?>"
                                          class="material-delete-form"
                                          onsubmit="return confirm('Are you sure you want to delete this material?');">

                                        <input type="hidden"
                                               name="id"
                                               value="<?= h($id) ?>">

                                        <input type="hidden"
                                               name="csrf"
                                               value="<?= h(csrf()) ?>">

                                        <button type="submit"
                                                class="button button-outline material-icon-btn delete-btn"
                                                title="Delete Material">
                                            🗑️
                                        </button>

                                    </form>

                                <?php endif; ?>

                            <?php endif; ?>

                        </div>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
