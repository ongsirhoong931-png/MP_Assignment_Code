<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/role_check.php';
require_once __DIR__ . '/../includes/attendance_module.php';

allow_roles('admin', 'staff');

$keyword = trim($_GET['keyword'] ?? '');

$query = "
    SELECT DISTINCT sub.* 
    FROM subjects sub
";

$params = [];
$whereClauses = [];

// If the user is staff/tutor, show subjects assigned to them via timetable or their classes
if (!am_is_admin()) {
    $staffId = am_staff_id($pdo);
    $query .= " 
        LEFT JOIN timetable_schedules ts ON ts.subject_id = sub.subject_id 
        LEFT JOIN classes c ON c.class_id = ts.class_id 
    ";
    $whereClauses[] = "(ts.assigned_staff_id = ? OR c.class_teacher_id = ?)";
    array_push($params, $staffId, $staffId);
}

if ($keyword !== '') {
    $whereClauses[] = "(
        sub.subject_id LIKE ?
        OR sub.subject_code LIKE ?
        OR sub.subject_name LIKE ?
        OR sub.department LIKE ?
    )";

    $kw = '%' . $keyword . '%';
    array_push($params, $kw, $kw, $kw, $kw);
}

if (!empty($whereClauses)) {
    $query .= " WHERE " . implode(" AND ", $whereClauses);
}

$query .= " ORDER BY sub.subject_name";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$subjects = $stmt->fetchAll();

$pageTitle = 'Subject Management';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>Subject Management</h1>
    </div>

    <?php if (me()['role'] === 'admin'): ?>
        <a class="button" href="<?= h(url('class_management/add_subject.php')) ?>">
            Add Subject
        </a>
    <?php endif; ?>
</div>

<div class="page-toolbar">
    <div>
        <a href="<?= h(url('class_management/index.php')) ?>">Classes</a> |
        <a href="<?= h(url('class_management/timetable.php')) ?>">Timetable</a>
    </div>

    <form method="get" class="search-form">
        <input
            type="text"
            name="keyword"
            value="<?= h($keyword) ?>"
            placeholder="Search Subject Name, Code..."
            class="search-input"
        >

        <button type="submit" title="Search" class="search-button">
            <svg width="18" height="18" viewBox="0 0 24 24"
                 fill="none" stroke="currentColor"
                 stroke-width="2.5" stroke-linecap="round"
                 stroke-linejoin="round">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
            </svg>
        </button>

        <?php if ($keyword !== ''): ?>
            <a href="<?= h(url('class_management/subjects.php')) ?>"
               class="button button-outline search-reset">
                Reset
            </a>
        <?php endif; ?>
    </form>
</div>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Subject ID</th>
                <th>Subject Code</th>
                <th>Subject Name</th>
                <th>Department</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>
            <?php if (empty($subjects)): ?>
                <tr>
                    <td colspan="5" class="empty-table">
                        No subjects found.
                    </td>
                </tr>
            <?php else: ?>

                <?php foreach ($subjects as $s): ?>
                    <tr>
                        <td><?= h($s['subject_id']) ?></td>
                        <td><?= h($s['subject_code'] ?? '') ?></td>
                        <td><?= h($s['subject_name']) ?></td>
                        <td><?= h($s['department'] ?? '') ?></td>

                        <td>
                            <?php if (me()['role'] === 'admin'): ?>
                                <a href="<?= h(url(
                                    'class_management/edit_subject.php?id=' .
                                    urlencode($s['subject_id'])
                                )) ?>">Edit</a>

                                |

                                <a href="<?= h(url(
                                    'class_management/delete_subject.php?id=' .
                                    urlencode($s['subject_id'])
                                )) ?>"
                                   class="delete-link"
                                   onclick="return confirm('Are you sure you want to delete this subject?');">
                                    Delete
                                </a>
                            <?php else: ?>
                                View Only
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>

            <?php endif; ?>
        </tbody>
    </table>
</div>

<p>
    <a href="<?= h(url('class_management/index.php')) ?>">Back</a>
</p>

<?php require __DIR__ . '/../includes/footer.php'; ?>