<?php
require_once __DIR__ . '/../includes/attendance_module.php';

allow_roles('admin', 'staff', 'student');

$today = am_today();
$counts = [];

if (!am_is_admin()) {
    foreach (AM_STATUSES as $status) {
        $counts[$status] = am_records_count($pdo, [
            'status'    => $status,
            'date_from' => $today,
            'date_to'   => $today,
        ]);
    }
}

$pageTitle = 'Attendance Recording';
require __DIR__ . '/../includes/header.php';
am_nav('index');
?>

<div style="max-width: 900px; margin: 0 auto;">
    <div style="margin-bottom: 24px;">
        <h1 style="margin: 0;">Attendance Recording</h1>
        <?php if (!am_is_admin()): ?>
            <p style="margin: 4px 0 0 0; color: var(--muted, #aaa);">
                Today's Summary (<?= h($today) ?>)
            </p>
        <?php endif; ?>
    </div>

    <?php if (!am_is_admin()): ?>
        <!-- Clean Today's Summary Row -->
        <div class="am-summary" style="margin-bottom: 28px;">
            <?php foreach ($counts as $status => $n): ?>
                <div><b><?= (int) $n ?></b><?= h($status) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (am_is_admin()): ?>
        <!-- ADMIN CLEAN VERTICAL WORKFLOW (Enforces Class -> Timetable) -->
        <div style="display: flex; flex-direction: column; gap: 14px;">

            <div class="panel" style="padding: 18px 22px; display: flex; justify-content: space-between; align-items: center; gap: 16px;">
                <div>
                    <h3 style="margin: 0 0 4px 0; font-size: 16px;">Admin Attendance Overview</h3>
                    <p style="margin: 0; font-size: 13px; color: var(--muted, #aaa);">
                        Filter academy-wide records by Class, Student Name, Date, and Search.
                    </p>
                </div>
                <a href="<?= h(url('attendance/search_attendance.php')) ?>" class="button button-outline" style="white-space: nowrap; height: 38px; display: inline-flex; align-items: center; text-decoration: none; padding: 0 16px;">
                    Open Overview
                </a>
            </div>

            <div class="panel" style="padding: 18px 22px; display: flex; justify-content: space-between; align-items: center; gap: 16px;">
                <div>
                    <h3 style="margin: 0 0 4px 0; font-size: 16px;">View, Update & Delete Records</h3>
                    <p style="margin: 0; font-size: 13px; color: var(--muted, #aaa);">
                        Select Class and Timetable first to browse, edit, or delete student records.
                    </p>
                </div>
                <a href="<?= h(url('attendance/select_timetable.php?action=manage')) ?>" class="button button-outline" style="white-space: nowrap; height: 38px; display: inline-flex; align-items: center; text-decoration: none; padding: 0 16px;">
                    Manage Records
                </a>
            </div>

            <div class="panel" style="padding: 18px 22px; display: flex; justify-content: space-between; align-items: center; gap: 16px;">
                <div>
                    <h3 style="margin: 0 0 4px 0; font-size: 16px;">Bulk Marking</h3>
                    <p style="margin: 0; font-size: 13px; color: var(--muted, #aaa);">
                        Choose Class and Timetable first to apply a status to multiple students at once.
                    </p>
                </div>
                <a href="<?= h(url('attendance/select_timetable.php?action=bulk')) ?>" class="button button-outline" style="white-space: nowrap; height: 38px; display: inline-flex; align-items: center; text-decoration: none; padding: 0 16px;">
                    Bulk Mark
                </a>
            </div>

            <div class="panel" style="padding: 18px 22px; display: flex; justify-content: space-between; align-items: center; gap: 16px;">
                <div>
                    <h3 style="margin: 0 0 4px 0; font-size: 16px;">Student History</h3>
                    <p style="margin: 0; font-size: 13px; color: var(--muted, #aaa);">
                        Choose Class and Timetable first to inspect a student's past attendance statuses.
                    </p>
                </div>
                <a href="<?= h(url('attendance/select_timetable.php?action=history')) ?>" class="button button-outline" style="white-space: nowrap; height: 38px; display: inline-flex; align-items: center; text-decoration: none; padding: 0 16px;">
                    View History
                </a>
            </div>

            <div class="panel" style="padding: 18px 22px; display: flex; justify-content: space-between; align-items: center; gap: 16px;">
                <div>
                    <h3 style="margin: 0 0 4px 0; font-size: 16px;">Student Subject Percentage</h3>
                    <p style="margin: 0; font-size: 13px; color: var(--muted, #aaa);">
                        Choose Class &rarr; Timetable &rarr; Student Name to view subject attendance percentages.
                    </p>
                </div>
                <a href="<?= h(url('attendance/select_timetable.php?action=percentage')) ?>" class="button button-outline" style="white-space: nowrap; height: 38px; display: inline-flex; align-items: center; text-decoration: none; padding: 0 16px;">
                    Check Percentage
                </a>
            </div>

            <div class="panel" style="padding: 18px 22px; display: flex; justify-content: space-between; align-items: center; gap: 16px;">
                <div>
                    <h3 style="margin: 0 0 4px 0; font-size: 16px;">Admin Override</h3>
                    <p style="margin: 0; font-size: 13px; color: var(--muted, #aaa);">
                        Correct any locked or non-tuition day record with an audit reason.
                    </p>
                </div>
                <a href="<?= h(url('attendance/attendance_override.php')) ?>" class="button button-outline" style="white-space: nowrap; height: 38px; display: inline-flex; align-items: center; text-decoration: none; padding: 0 16px;">
                    Override
                </a>
            </div>

        </div>

    <?php else: ?>
        <!-- STUDENT & STAFF SIMPLE CLEAN LIST -->
        <?php
        $tiles = am_is_student()
            ? [
                ['view_attendance.php', 'My Records', 'Every attendance record of yours.'],
                ['search_attendance.php', 'Search', 'Find records by date or status.'],
                ['attendance_history.php', 'My History', 'Full history with your totals.'],
                ['attendance_percentage.php', 'My Percentage', 'Attendance percentage per class.'],
            ]
            : [
                ['mark_attendance.php', 'Mark Attendance', 'Record each student for a class and day.'],
                ['subject_attendance.php', 'Mark by Subject', 'Record attendance for one timetable subject.'],
                ['bulk_attendance.php', 'Bulk Marking', 'Apply one status to many students at once.'],
                ['view_attendance.php', 'View & Edit Records', 'Browse, update, or delete attendance records.'],
                ['search_attendance.php', 'Search Records', 'Search by student, class, status or date.'],
                ['attendance_history.php', 'Student History', 'Full attendance history of one student.'],
                ['attendance_percentage.php', 'Percentage', 'Attendance percentage per student.'],
            ];
        ?>

        <div style="display: flex; flex-direction: column; gap: 14px;">
            <?php foreach ($tiles as [$file, $title, $text]): ?>
                <div class="panel" style="padding: 18px 22px; display: flex; justify-content: space-between; align-items: center; gap: 16px;">
                    <div>
                        <h3 style="margin: 0 0 4px 0; font-size: 16px;"><?= h($title) ?></h3>
                        <p style="margin: 0; font-size: 13px; color: var(--muted, #aaa);"><?= h($text) ?></p>
                    </div>
                    <a href="<?= h(url('attendance/' . $file)) ?>" class="button button-outline" style="white-space: nowrap; height: 38px; display: inline-flex; align-items: center; text-decoration: none; padding: 0 16px;">
                        Open
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>