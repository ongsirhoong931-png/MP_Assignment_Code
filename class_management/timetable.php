<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/role_check.php';

allow_roles('admin', 'staff', 'student');

$role = (string) (me()['role'] ?? '');

// ONLY admins can manage/add schedules. Staff are now view-only.
$canManage = ($role === 'admin');
$keyword = trim($_GET['keyword'] ?? '');

$sql = "
    SELECT
        t.*,
        c.grade_level,
        c.section,
        sub.subject_name,
        st.staff_name
    FROM timetable_schedules t
    JOIN classes c
        ON c.class_id = t.class_id
    JOIN subjects sub
        ON sub.subject_id = t.subject_id
    LEFT JOIN staff st
        ON st.staff_id = t.assigned_staff_id
";

$params = [];
$where = [];

if ($role === 'student') {
    $sql .= "
        JOIN student_enrolments e
            ON e.class_id = t.class_id
        JOIN user_accounts u
            ON u.student_id = e.student_id
    ";
    $where[] = "u.user_id = ? AND u.role = 'student'";
    $params[] = (int) (me()['user_id'] ?? me()['id'] ?? 0);
} elseif ($role === 'staff') {
    $user = me();
    $staffId = $user['staff_id'] ?? '';
    if (!$staffId) {
        $stmtS = $pdo->prepare("SELECT staff_id FROM user_accounts WHERE user_id = ? LIMIT 1");
        $stmtS->execute([$user['user_id'] ?? $user['id'] ?? 0]);
        $staffId = $stmtS->fetchColumn() ?: '';
    }
    $where[] = "t.assigned_staff_id = ?";
    $params[] = $staffId;
}

if ($keyword !== '') {
    $where[] = "(
        t.schedule_id LIKE ?
        OR c.grade_level LIKE ?
        OR c.section LIKE ?
        OR sub.subject_name LIKE ?
        OR t.day_of_week LIKE ?
        OR t.room_number LIKE ?
        OR st.staff_name LIKE ?
    )";
    $kw = '%' . $keyword . '%';
    array_push($params, $kw, $kw, $kw, $kw, $kw, $kw, $kw);
}

if (!empty($where)) {
    $sql .= " WHERE " . implode(' AND ', $where);
}

$sql .= "
    ORDER BY FIELD(
        t.day_of_week,
        'Monday',
        'Tuesday',
        'Wednesday',
        'Thursday',
        'Friday',
        'Saturday',
        'Sunday'
    ), t.start_time
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Tuition Timetable';
require __DIR__ . '/../includes/header.php';
?>

<div class="class-page-heading">
    <div>
        <h1 style="margin: 0;">Tuition Timetable</h1>
    </div>

    <?php if ($canManage): ?>
        <a class="button"
           href="<?= h(url('class_management/add_timetable.php')) ?>">
            + Add Schedule
        </a>
    <?php endif; ?>
</div>

<!-- Toolbar with Search Bar -->
<div class="class-page-toolbar">
    <div></div>

    <form method="get" class="class-search-form">
        <input
            type="text"
            name="keyword"
            value="<?= h($keyword) ?>"
            placeholder="Search Schedule, Class, Subject..."
            aria-label="Search timetable"
            class="class-search-input"
        >

        <button
            type="submit"
            class="class-search-button"
            title="Search"
            aria-label="Search timetable"
        >
            <svg
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2.5"
                stroke-linecap="round"
                stroke-linejoin="round"
            >
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
            </svg>
        </button>

        <?php if ($keyword !== ''): ?>
            <a
                href="<?= h(url('class_management/timetable.php')) ?>"
                class="button button-outline class-search-reset"
            >
                Reset
            </a>
        <?php endif; ?>
    </form>
</div>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Schedule ID</th>
                <th>Class</th>
                <th>Subject</th>
                <th>Day</th>
                <th>Time</th>
                <th>Room</th>
                <th>Tutor</th>

                <?php if ($role === 'admin' || $role === 'staff'): ?>
                    <th>Actions</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($schedules)): ?>
                <tr>
                    <td colspan="<?= ($role === 'admin' || $role === 'staff') ? 8 : 7 ?>" class="empty-table">
                        No timetable schedules found.
                    </td>
                </tr>
            <?php endif; ?>

            <?php foreach ($schedules as $s): ?>
                <tr>
                    <td>
                        <?= h($s['schedule_id']) ?>
                    </td>

                    <td>
                        <?= h($s['class_id']) ?> -
                        <?= h($s['grade_level']) ?>
                        <?= h($s['section']) ?>
                    </td>

                    <td>
                        <?= h($s['subject_name']) ?>
                    </td>

                    <td>
                        <?= h($s['day_of_week']) ?>
                    </td>

                    <td>
                        <?= h(substr($s['start_time'], 0, 5)) ?>
                        -
                        <?= h(substr($s['end_time'], 0, 5)) ?>
                    </td>

                    <td>
                        <?= h($s['room_number'] ?? '') ?>
                    </td>

                    <td>
                        <?= h($s['staff_name'] ?? 'Unassigned') ?>
                    </td>

                    <?php if ($role === 'admin'): ?>
                        <td class="class-actions">
                            <a href="<?= h(url(
                                'class_management/edit_timetable.php?id=' .
                                urlencode($s['schedule_id'])
                            )) ?>">
                                Edit
                            </a>

                            |

                            <a href="<?= h(url(
                                'class_management/delete_timetable.php?id=' .
                                urlencode($s['schedule_id'])
                            )) ?>" class="delete-link" onclick="return confirm('Are you sure you want to delete this schedule?');">
                                Delete
                            </a>
                        </td>

                    <?php elseif ($role === 'staff'): ?>
                        <td>
                            View Only
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php
require __DIR__ . '/../includes/footer.php';
?>