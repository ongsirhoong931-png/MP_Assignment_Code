<?php
require_once __DIR__ . '/../includes/attendance_module.php';

allow_roles('admin', 'staff', 'student');

$filters = am_filters_from_get();
$page = max(1, (int) ($_GET['page'] ?? 1));

// Load classes for searchable datalist
$classes = $pdo->query("
    SELECT class_id, grade_level, section
    FROM classes
    ORDER BY class_id
")->fetchAll(PDO::FETCH_ASSOC);

// Only run the search once the form has been submitted.
$searched = ($_GET !== []) && array_filter(
    array_diff_key($filters, ['student_id' => 1]),
    'strlen'
) !== [];

$total = 0;
$rows = [];

if ($searched) {
    $total = am_records_count($pdo, $filters);
    $rows = am_records($pdo, $filters, AM_PAGE_SIZE, ($page - 1) * AM_PAGE_SIZE);
}

$canManage = !am_is_student();

$pageTitle = 'Search Attendance Records';
require __DIR__ . '/../includes/header.php';
am_nav('search');
?>

<h1>Search Attendance Records</h1>

<form method="get" class="am-filters" style="display: flex; gap: 16px; align-items: flex-end; flex-wrap: wrap; margin-bottom: 24px;">
    <div>
        <label style="display: block; margin-bottom: 4px; font-size: 14px;">Student name, student ID or record ID</label>
        <input type="search" name="q" value="<?= h($filters['q']) ?>"
               maxlength="80" placeholder="e.g. STU001 or Aisyah" style="height: 42px; box-sizing: border-box; margin-top: 0;">
    </div>

    <div>
        <label style="display: block; margin-bottom: 4px; font-size: 14px;">Class</label>
        <div style="height: 42px; display: flex; align-items: center;">
            <input
                type="text"
                name="class_id"
                list="classes_list"
                placeholder="Search or select class..."
                value="<?= h($filters['class_id'] ?? '') ?>"
                style="height: 42px; box-sizing: border-box; margin-top: 0;"
            >
            <datalist id="classes_list">
                <?php foreach ($classes as $c): ?>
                    <option value="<?= h($c['class_id']) ?>">
                        <?= h($c['grade_level'] . ' - ' . $c['section']) ?>
                    </option>
                <?php endforeach; ?>
            </datalist>
        </div>
    </div>

    <div>
        <label style="display: block; margin-bottom: 4px; font-size: 14px;">Status</label>
        <div style="height: 42px; display: flex; align-items: center;">
            <input
                type="text"
                name="status"
                list="status_list"
                placeholder="Search or select status..."
                value="<?= h($filters['status'] ?? '') ?>"
                style="height: 42px; box-sizing: border-box; margin-top: 0;"
            >
            <datalist id="status_list">
                <?php foreach (AM_STATUSES as $st): ?>
                    <option value="<?= h($st) ?>"></option>
                <?php endforeach; ?>
            </datalist>
        </div>
    </div>

    <div>
        <label style="display: block; margin-bottom: 4px; font-size: 14px;">From</label>
        <input type="date" name="date_from" value="<?= h($filters['date_from']) ?>" style="height: 42px; box-sizing: border-box; margin-top: 0;">
    </div>

    <div>
        <label style="display: block; margin-bottom: 4px; font-size: 14px;">To</label>
        <input type="date" name="date_to" value="<?= h($filters['date_to']) ?>" style="height: 42px; box-sizing: border-box; margin-top: 0;">
    </div>

    <div style="display: flex; gap: 8px;">
        <button type="submit" style="height: 42px; padding: 0 20px; box-sizing: border-box; display: inline-flex; align-items: center; justify-content: center;">Search</button>
        <a href="search_attendance.php" class="button button-outline" style="height: 42px; padding: 0 20px; box-sizing: border-box; display: inline-flex; align-items: center; justify-content: center; text-decoration: none;">Clear</a>
    </div>
</form>

<?php if (!$searched): ?>
    <p class="am-note">Enter a keyword or pick a filter, then press Search.</p>
<?php else: ?>
    <p class="am-note"><?= (int) $total ?> record(s) found.</p>

    <div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Record ID</th>
                <th>Date</th>
                <th>Student</th>
                <th>Class</th>
                <th>Subject</th>
                <th>Status</th>
                <?php if ($canManage): ?><th>Actions</th><?php endif; ?>
            </tr>
        </thead>
        <tbody>
        <?php if (!$rows): ?>
            <tr><td colspan="<?= $canManage ? 7 : 6 ?>">No matching records.</td></tr>
        <?php endif; ?>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td><?= h($r['attendance_id']) ?></td>
                <td><?= h($r['date']) ?></td>
                <td>
                    <?php if ($canManage): ?>
                        <a href="<?= h(url('attendance/attendance_history.php?student_id=' . urlencode($r['student_id']))) ?>">
                            <?= h($r['student_name']) ?></a>
                    <?php else: ?>
                        <?= h($r['student_name']) ?>
                    <?php endif; ?>
                    <span class="am-note">(<?= h($r['student_id']) ?>)</span>
                </td>
                <td><?= h($r['grade_level'] . ' ' . $r['section']) ?></td>
                <td><?= h($r['subject_name'] ?? '-') ?></td>
                <td><?= am_badge($r['status']) ?></td>
                <?php if ($canManage): ?>
                <td class="class-actions">
                    <a href="<?= h(url('attendance/edit_attendance.php?id=' . urlencode($r['attendance_id']))) ?>">Edit</a>
                    |
                    <a href="<?= h(url('attendance/delete_attendance.php?id=' . urlencode($r['attendance_id']))) ?>" class="delete-link" onclick="return confirm('Are you sure you want to delete this record?');">Delete</a>
                </td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>

    <?= am_pager($total, $page, array_filter($filters, 'strlen')) ?>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>