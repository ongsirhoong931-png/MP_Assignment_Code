<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/role_check.php';
require_once __DIR__ . '/../includes/material_functions.php';

allow_roles('admin', 'staff', 'student');

$role = (string) (me()['role'] ?? '');
$isAdmin = ($role === 'admin');
$isTutor = ($role === 'staff');
$isStudent = ($role === 'student');

// Resolve current tutor's staff_id
$currentStaffId = '';
if ($isTutor) {
    if (!empty(me()['staff_id'])) {
        $currentStaffId = (string) me()['staff_id'];
    }
    if ($currentStaffId === '') {
        $userId = me()['user_id'] ?? me()['id'] ?? $_SESSION['user_id'] ?? '';
        if ($userId !== '') {
            $stmtStaff = $pdo->prepare('SELECT staff_id FROM user_accounts WHERE user_id = ? LIMIT 1');
            $stmtStaff->execute([$userId]);
            $currentStaffId = (string) ($stmtStaff->fetchColumn() ?: '');
        }
    }
}

// Resolve current student's student_id
$currentStudentId = '';
if ($isStudent) {
    if (!empty(me()['student_id'])) {
        $currentStudentId = (string) me()['student_id'];
    }
    if ($currentStudentId === '') {
        $userId = me()['user_id'] ?? me()['id'] ?? $_SESSION['user_id'] ?? '';
        if ($userId !== '') {
            $stmtStudent = $pdo->prepare('SELECT student_id FROM user_accounts WHERE user_id = ? LIMIT 1');
            $stmtStudent->execute([$userId]);
            $currentStudentId = (string) ($stmtStudent->fetchColumn() ?: '');
        }
    }
}

$canManageMaterial = function (array $material) use ($isAdmin, $isTutor, $currentStaffId): bool {
    if ($isAdmin) {
        return true;
    }
    if ($isTutor && $currentStaffId !== '') {
        return (string) ($material['created_by_staff_id'] ?? '') === $currentStaffId;
    }
    return false;
};

$pageTitle = 'Study Materials';
$extraCss = ['assets/css/material-pages.css'];

$materials = [];
$loadError = false;

try {
    $sql = "
        SELECT
            m.*,
            s.subject_name,
            c.grade_level,
            c.section
        FROM study_materials m
        LEFT JOIN subjects s
            ON s.subject_id = m.subject_id
        LEFT JOIN classes c
            ON c.class_id = m.class_id
    ";

    $whereClauses = [];
    $params = [];

    if ($isStudent) {
        $whereClauses[] = "m.is_published = 1";
        if ($currentStudentId === '') {
            $whereClauses[] = "1 = 0";
        } else {
            $whereClauses[] = "EXISTS (
                SELECT 1
                FROM student_enrolments se
                WHERE se.class_id = m.class_id
                  AND se.student_id = ?
            )";
            $params[] = $currentStudentId;
        }
    } elseif ($isTutor) {
        if ($currentStaffId !== '') {
            $whereClauses[] = "(m.is_published = 1 OR m.created_by_staff_id = ?)";
            $params[] = $currentStaffId;
        } else {
            $whereClauses[] = "m.is_published = 1";
        }
    }

    if (!empty($whereClauses)) {
        $sql .= " WHERE " . implode(" AND ", $whereClauses);
    }

    $sql .= "
        ORDER BY m.release_date DESC, m.material_id DESC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $materials = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Throwable $e) {
    error_log('Study Materials Error: ' . $e->getMessage());
    $loadError = true;
}

require __DIR__ . '/../includes/header.php';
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

        <?php if ($isAdmin || $isTutor): ?>
            <a href="<?= h(url('materials/create_material.php')) ?>"
               class="material-add-btn">
                <span>+</span> Add Material
            </a>
        <?php endif; ?>

    </div>

    <!-- Database Error -->
    <?php if ($loadError): ?>

        <div class="materials-alert">
            <strong>Unable to load study materials.</strong>
            <p>Please check your database configuration and study_materials table.</p>
        </div>

    <!-- Empty State -->
    <?php elseif (empty($materials)): ?>

        <div class="materials-empty">

            <div class="materials-empty-icon">📚</div>

            <h2>No study materials available yet</h2>

            <p>
                <?php if ($isAdmin || $isTutor): ?>
                    Click the Add Material button to upload your first document.
                <?php else: ?>
                    Check back later when new learning resources are published.
                <?php endif; ?>
            </p>

        </div>

    <!-- Material List -->
    <?php else: ?>

        <div class="materials-toolbar">
            <div>
                <h2>Available Resources</h2>
                <p>
                    <?= count($materials) ?>
                    <?= count($materials) === 1 ? 'material' : 'materials' ?> found
                </p>
            </div>
        </div>

        <div class="materials-grid">

            <?php foreach ($materials as $mat): ?>

                <?php
                    $materialId = $mat['material_id'];

                    $title = $mat['title'] ?? 'Untitled Material';

                    $description = $mat['description']
                        ?? 'No description provided.';

                    $subject = $mat['subject_name']
                        ?? 'General';

                    $date = !empty($mat['release_date'])
                        ? date('d M Y', strtotime($mat['release_date']))
                        : 'No release date';

                    $isPublished = (int)($mat['is_published'] ?? 0) === 1;

                    $canManage = $canManageMaterial($mat);

                    $classLabel = !empty($mat['class_id'])
                        ? trim(($mat['class_id'] ?? '') . (!empty($mat['grade_level']) ? ' - ' . $mat['grade_level'] : '') . (!empty($mat['section']) ? ' ' . $mat['section'] : ''))
                        : '';
                ?>

                <article class="material-card">

                    <!-- Card Header -->
                    <div class="material-card-top">

                        <span class="material-subject">
                            <?= h($subject) ?>
                        </span>

                        <span class="material-date">
                            <?= h($date) ?>
                        </span>

                    </div>

                    <!-- Card Content -->
                    <div class="material-card-content">

                        <h3><?= h($title) ?></h3>

                        <p class="material-description">
                            <?= h($description) ?>
                        </p>

                        <div class="material-type">
                            📄 <?= h($mat['content_type'] ?? 'Document') ?>
                            <?php if ($classLabel !== ''): ?>
                                 •  🏫 <?= h($classLabel) ?>
                            <?php endif; ?>
                        </div>

                    </div>

                    <!-- Card Footer -->
                    <div class="material-card-bottom">

                        <span class="material-status <?= $isPublished ? 'published' : 'draft' ?>">
                            <span class="status-dot"></span>
                            <?= $isPublished ? 'Published' : 'Draft' ?>
                        </span>

                        <div class="material-actions">

                            <a href="<?= h(url(
                                'materials/view_material.php?id=' . urlencode((string)$materialId)
                            )) ?>"
                               class="material-view-btn">
                                View Material
                            </a>

                            <?php if ($canManage): ?>

                                <a href="<?= h(url(
                                    'materials/edit_material.php?id=' . urlencode((string)$materialId)
                                )) ?>"
                                   class="material-icon-btn"
                                   title="Edit Material">
                                    ✏️
                                </a>

                                <form method="post"
                                      action="<?= h(url('materials/delete_material.php')) ?>"
                                      class="material-delete-form"
                                      onsubmit="return confirm('Are you sure you want to delete this material?');">

                                    <input type="hidden"
                                           name="id"
                                           value="<?= h($materialId) ?>">

                                    <input type="hidden"
                                           name="csrf"
                                           value="<?= h(csrf()) ?>">

                                    <button type="submit"
                                            class="material-icon-btn delete-btn"
                                            title="Delete Material">
                                        🗑️
                                    </button>

                                </form>

                            <?php endif; ?>

                        </div>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>