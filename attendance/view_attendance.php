<?php
require_once __DIR__ . '/../includes/attendance_module.php';

allow_roles('admin', 'staff', 'student');

$filters = am_filters_from_get();
$filters['q'] = trim($_GET['q'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));

// Students automatically show all records by default; staff/admin require a filter
$hasSearched = am_is_student() || !empty($filters['class_id']) || !empty($filters['status']) || !empty($filters['date_from']) || !empty($filters['date_to']) || !empty($filters['q']);

// Load classes for searchable datalist (safely handling errors if query fails)
try {
    $classes = $pdo->query("
        SELECT class_id, grade_level, section
        FROM classes
        ORDER BY class_id
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $classes = [];
}

$total = $hasSearched ? am_records_count($pdo, $filters) : 0;
$rows = $hasSearched ? am_records($pdo, $filters, AM_PAGE_SIZE, ($page - 1) * AM_PAGE_SIZE) : [];
$canManage = !am_is_student();

$pageTitle = am_is_student() ? 'My Attendance Records' : 'Attendance Records';
require __DIR__ . '/../includes/header.php';
am_nav('view');
?>

<h1><?= h($pageTitle) ?></h1>

<!-- Filter Form with Searchable Class, Status, Uniform Heights & Aligned Buttons -->
<form method="get" class="am-filters" style="display: flex; gap: 16px; align-items: flex-end; flex-wrap: wrap; margin-bottom: 24px;">
    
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
        <button type="submit" style="height: 42px; padding: 0 20px; box-sizing: border-box; display: inline-flex; align-items: center; justify-content: center;">Filter</button>
        <a href="view_attendance.php" class="button button-outline" style="height: 42px; padding: 0 20px; box-sizing: border-box; display: inline-flex; align-items: center; justify-content: center; text-decoration: none;">Clear</a>
    </div>
</form>

<?php if (!$hasSearched): ?>
    <p class="am-note">Please select a class or date filter above to view attendance records.</p>
<?php else: ?>
    <p class="am-note"><?= (int) $total ?> record(s) found.</p>

    <div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Student</th>
                <th>Class</th>
                <th>Subject</th>
                <th>Tutor</th>
                <th>Status</th>
                <?php if ($canManage): ?><th>Actions</th><?php endif; ?>
            </tr>
        </thead>
        <tbody>
        <?php if (!$rows): ?>
            <tr><td colspan="<?= $canManage ? 7 : 6 ?>" class="empty-table">No attendance records found.</td></tr>
        <?php endif; ?>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td><?= h($r['date']) ?></td>
                <td><?= h($r['student_name']) ?>
                    <span class="am-note">(<?= h($r['student_id']) ?>)</span></td>
                <td><?= h(($r['grade_level'] ?? '') . ' ' . ($r['section'] ?? '')) ?></td>
                <td><?= h($r['subject_name'] ?? '-') ?></td>
                <td><?= h($r['tutor_name'] ?? '-') ?></td>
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