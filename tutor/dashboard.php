<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/role_check.php';

allow_roles('staff');

$userId = me()['id'] ?? null;
$staffId = me()['staff_id'] ?? null;

if (!$staffId && $userId) {
    $stmt = $pdo->prepare("SELECT staff_id FROM user_accounts WHERE user_id = ?");
    $stmt->execute([$userId]);
    $staffId = $stmt->fetchColumn();
}

// Fetch tutor statistics & metrics
$stats = [
    'classes' => 0,
    'students' => 0,
    'pending_leaves' => 0
];

if ($staffId) {
    // Count classes assigned or taught by this staff
    $clsStmt = $pdo->prepare("
        SELECT COUNT(DISTINCT c.class_id) 
        FROM classes c 
        LEFT JOIN timetable_schedules ts ON ts.class_id = c.class_id 
        WHERE c.class_teacher_id = ? OR ts.assigned_staff_id = ?
    ");
    $clsStmt->execute([$staffId, $staffId]);
    $stats['classes'] = (int) $clsStmt->fetchColumn();

    // Count students in those classes
    $stuStmt = $pdo->prepare("
        SELECT COUNT(DISTINCT s.student_id) 
        FROM students s
        INNER JOIN classes c ON s.student_class = c.class_id OR s.student_id IN (
            SELECT e.student_id FROM student_enrolments e WHERE e.class_id = c.class_id
        )
        LEFT JOIN timetable_schedules ts ON ts.class_id = c.class_id
        WHERE c.class_teacher_id = ? OR ts.assigned_staff_id = ?
    ");
    $stuStmt->execute([$staffId, $staffId]);
    $stats['students'] = (int) $stuStmt->fetchColumn();

    // Count pending leave requests awaiting review
    $leaveStmt = $pdo->query("SELECT COUNT(*) FROM leave_applications WHERE status = 'Pending'");
    $stats['pending_leaves'] = (int) $leaveStmt->fetchColumn();
}

$pageTitle = 'Tutor Dashboard';
require __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-header" style="margin-bottom: 24px;">
    <h1>Tutor Dashboard</h1>
    <p style="color: var(--am-note, #aaa); margin-top: 4px;">Welcome back, <strong><?= h(me()['username']) ?></strong>! Here is an overview of your academic activities today.</p>
</div>

<!-- Quick Stat Cards Grid -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 28px;">
    <div class="am-card" style="padding: 20px; background: var(--surface2, #1e1e2f); border: 1px solid var(--line, #333); border-radius: 12px;">
        <div style="font-size: 13px; color: var(--am-note, #aaa); text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px;">Assigned Classes</div>
        <div style="font-size: 28px; font-weight: bold; color: var(--accent, #a78bfa);"><?= $stats['classes'] ?></div>
    </div>
    <div class="am-card" style="padding: 20px; background: var(--surface2, #1e1e2f); border: 1px solid var(--line, #333); border-radius: 12px;">
        <div style="font-size: 13px; color: var(--am-note, #aaa); text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px;">Managed Students</div>
        <div style="font-size: 28px; font-weight: bold; color: #6EE7B7;"><?= $stats['students'] ?></div>
    </div>
    <div class="am-card" style="padding: 20px; background: var(--surface2, #1e1e2f); border: 1px solid var(--line, #333); border-radius: 12px;">
        <div style="font-size: 13px; color: var(--am-note, #aaa); text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px;">Pending Leaves</div>
        <div style="font-size: 28px; font-weight: bold; color: #FBBF24;"><?= $stats['pending_leaves'] ?></div>
    </div>
    <div class="am-card" style="padding: 20px; background: var(--surface2, #1e1e2f); border: 1px solid var(--line, #333); border-radius: 12px;">
        <div style="font-size: 13px; color: var(--am-note, #aaa); text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px;">Today's Date</div>
        <div style="font-size: 18px; font-weight: bold; margin-top: 6px;"><?= date('D, M j, Y') ?></div>
    </div>
</div>

<!-- Quick Action Shortcuts -->
<div class="am-card" style="padding: 24px; background: var(--surface2, #1e1e2f); border: 1px solid var(--line, #333); border-radius: 12px; margin-bottom: 28px;">
    <h3 style="margin-top: 0; margin-bottom: 16px; font-size: 18px;">Quick Actions</h3>
    <div style="display: flex; gap: 12px; flex-wrap: wrap;">
        <a href="<?= h(url('attendance/mark_attendance.php')) ?>" class="button" style="height: 42px; padding: 0 20px; display: inline-flex; align-items: center; justify-content: center; text-decoration: none;">Mark Attendance</a>
        <a href="<?= h(url('attendance/subject_attendance.php')) ?>" class="button button-outline" style="height: 42px; padding: 0 20px; display: inline-flex; align-items: center; justify-content: center; text-decoration: none;">Mark by Subject</a>
        <a href="<?= h(url('attendance/bulk_attendance.php')) ?>" class="button button-outline" style="height: 42px; padding: 0 20px; display: inline-flex; align-items: center; justify-content: center; text-decoration: none;">Bulk Attendance</a>
        <a href="<?= h(url('leave/approve_leave.php')) ?>" class="button button-outline" style="height: 42px; padding: 0 20px; display: inline-flex; align-items: center; justify-content: center; text-decoration: none;">Review Leaves</a>
        <a href="<?= h(url('tutor/profile.php')) ?>" class="button button-outline" style="height: 42px; padding: 0 20px; display: inline-flex; align-items: center; justify-content: center; text-decoration: none;">View Profile</a>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>