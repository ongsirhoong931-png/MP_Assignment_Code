<?php
require_once __DIR__ . '/../includes/leave_module.php';

allow_roles('admin', 'staff', 'student');

$counts = [];
foreach (LV_STATUSES as $status) {
    $counts[$status] = lv_count($pdo, ['status' => $status]);
}

$tiles = [];

if (am_is_admin()) {
    $tiles[] = ['view_leave.php', 'View & Manage Leave', 'Browse, filter, update, or cancel leave applications.'];
    $tiles[] = ['approved_absence.php', 'Pre-Approved Absences & Attendance', 'Record advance absences and update approved leave days as Excused.'];
    $tiles[] = ['leave_status.php', 'Check Status', 'Look up an application by its ID.'];
} else {
    $tiles[] = ['apply_leave.php', 'Submit Leave', 'Apply for leave with a reason and dates.'];
    
    if (am_is_staff()) {
        $tiles[] = ['approved_absence.php', 'Pre-Approved Absences & Attendance', 'Record advance absences and update approved leave days as Excused.'];
    }

    $tiles[] = ['leave_status.php', 'Check Status', 'Look up an application by its ID.'];
}

$pageTitle = t('lv.title');
require __DIR__ . '/../includes/header.php';
lv_nav('index');
?>

<div style="max-width: 900px; margin: 0 auto;">
    <div style="margin-bottom: 24px;">
        <h1 style="margin: 0;"><?= h(t('lv.title')) ?></h1>
    </div>

    <!-- Clean Status Summary Row -->
    <div class="am-summary" style="margin-bottom: 28px;">
        <?php foreach ($counts as $status => $n): ?>
            <div><b><?= (int) $n ?></b><?= h(lv_status_label($status)) ?></div>
        <?php endforeach; ?>
    </div>

    <!-- Clean Vertical Workflow List -->
    <div style="display: flex; flex-direction: column; gap: 14px;">
        <?php foreach ($tiles as [$file, $title, $text]): ?>
            <div class="panel" style="padding: 18px 22px; display: flex; justify-content: space-between; align-items: center; gap: 16px;">
                <div>
                    <h3 style="margin: 0 0 4px 0; font-size: 16px;"><?= h($title) ?></h3>
                    <p style="margin: 0; font-size: 13px; color: var(--muted, #aaa);"><?= h($text) ?></p>
                </div>
                <a href="<?= h(url('leave/' . $file)) ?>" class="button button-outline" style="white-space: nowrap; height: 38px; display: inline-flex; align-items: center; text-decoration: none; padding: 0 16px;">
                    Open
                </a>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>