<?php
require_once __DIR__ . '/../includes/attendance_module.php';

allow_roles('admin', 'staff');

$id = trim((string) ($_GET['id'] ?? $_POST['id'] ?? ''));
$record = $id !== '' ? am_record($pdo, $id) : null;

if (!$record || !am_can_manage_class($pdo, $record['class_id'])) {
    am_flash('That attendance record was not found.', 'error');
    go('attendance/view_attendance.php');
}

/* ---------- Delete (POST only, after the confirm page) ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();

    try {
        $pdo->beginTransaction();

        $pdo->prepare(
            'DELETE FROM attendance_records WHERE attendance_id = ?'
        )->execute([$id]);

        am_audit(
            $pdo, 'delete', $id, $record['student_id'],
            $record['class_id'], $record['date'],
            $record['status'], null
        );

        $pdo->commit();

        am_flash('Attendance record deleted.');
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log($e->getMessage());
        am_flash('Could not delete the record. Please try again.', 'error');
    }

    go('attendance/view_attendance.php');
}

$pageTitle = 'Delete Attendance Record';
require __DIR__ . '/../includes/header.php';
am_nav('view');
?>

<div class="edit-page-heading">
    <h1 style="margin: 0;">Delete Attendance Record</h1>
    <p class="section-desc" style="margin: 4px 0 0 0;">Confirm permanent removal of this attendance entry.</p>
</div>

<div class="edit-page-container">
    <p class="error" style="text-align: center; background: rgba(255,107,107,0.1); padding: 12px; border-radius: 8px; margin-bottom: 16px; color: #ff6b6b;">
        This permanently removes the record below. This cannot be undone.
    </p>

    <section class="panel">
        <div class="am-card" style="margin-bottom: 24px;">
            <p style="margin: 8px 0;"><strong>Student:</strong> <?= h($record['student_name']) ?> (<?= h($record['student_id']) ?>)</p>
            <p style="margin: 8px 0;"><strong>Class:</strong> <?= h($record['grade_level'] . ' ' . $record['section']) ?></p>
            <p style="margin: 8px 0;"><strong>Date:</strong> <?= h($record['date']) ?></p>
            <p style="margin: 8px 0;"><strong>Status:</strong> <?= am_badge($record['status']) ?></p>
        </div>

        <form method="post">
            <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
            <input type="hidden" name="id" value="<?= h($id) ?>">
            
            <div class="form-actions" style="display: flex; gap: 12px;">
                <button type="submit" style="flex: 1; background-color: #dc3545; border-color: #dc3545; color: #ffffff;">Yes, delete this record</button>
                <a href="<?= h(url('attendance/view_attendance.php')) ?>" class="button button-outline" style="flex: 1; text-align: center; display: inline-flex; align-items: center; justify-content: center; text-decoration: none;">Cancel</a>
            </div>
        </form>
    </section>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>