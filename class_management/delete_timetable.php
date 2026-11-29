<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/role_check.php';

allow_roles('admin');

$id = trim($_GET['id'] ?? $_POST['schedule_id'] ?? '');

$stmt = $pdo->prepare("
    SELECT t.*, sub.subject_name
    FROM timetable_schedules t
    JOIN subjects sub ON sub.subject_id = t.subject_id
    WHERE t.schedule_id = ?
");
$stmt->execute([$id]);
$schedule = $stmt->fetch();

if (!$schedule) {
    http_response_code(404);
    exit('Schedule not found.');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    if (($_POST['confirm'] ?? '') !== 'DELETE') {
        $error = 'Type DELETE to confirm.';
    } else {
        try {
            $stmt = $pdo->prepare("
                DELETE FROM timetable_schedules
                WHERE schedule_id = ?
            ");
            $stmt->execute([$id]);

            notice('Timetable schedule deleted successfully.');
            go('class_management/timetable.php');

        } catch (PDOException $e) {
            $error = 'Unable to delete schedule.';
        }
    }
}

$pageTitle = 'Delete Timetable';
require __DIR__ . '/../includes/header.php';
?>

<div style="max-width: 650px; margin: 0 auto;">
    <div style="margin-bottom: 24px;">
        <h1 style="margin: 0;">Delete Timetable Schedule</h1>
        <p style="margin: 4px 0 0 0; color: var(--muted, #aaa);">Review schedule details before permanent removal.</p>
    </div>

    <?php if ($error): ?>
        <p class="error" style="text-align: center; background: rgba(255,107,107,0.1); padding: 12px; border-radius: 8px; margin-bottom: 16px; color: #ff6b6b;"><?= h($error) ?></p>
    <?php endif; ?>

    <section class="panel" style="padding: 28px;">
        <div style="display: flex; flex-direction: column; gap: 10px; margin-bottom: 20px; font-size: 14px;">
            <div><strong>Schedule ID:</strong> <code><?= h($schedule['schedule_id']) ?></code></div>
            <div><strong>Class:</strong> <?= h($schedule['class_id']) ?></div>
            <div><strong>Subject:</strong> <?= h($schedule['subject_name']) ?></div>
            <div><strong>Day:</strong> <?= h($schedule['day_of_week']) ?></div>
        </div>

        <div style="background: rgba(255, 107, 107, 0.08); border: 1px solid rgba(255, 107, 107, 0.2); padding: 14px 16px; border-radius: 8px; margin-bottom: 20px; color: #ff6b6b; font-size: 13px;">
            ⚠️ This action removes the schedule. Existing attendance records will no longer reference this schedule.
        </div>

        <form method="post">
            <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
            <input type="hidden" name="schedule_id" value="<?= h($id) ?>">

            <label style="display: block; margin-bottom: 20px; font-size: 13px;">
                Type <strong>DELETE</strong> to confirm:
                <input type="text" name="confirm" placeholder="DELETE" style="height: 42px; width: 100%; box-sizing: border-box; margin-top: 6px;" required autocomplete="off">
            </label>

            <!-- Responsive Button Group -->
            <div style="display: flex; gap: 12px; flex-wrap: wrap;">
                <button type="submit" style="flex: 1; height: 42px; background-color: #dc2626; color: white; border: none; border-radius: 6px; cursor: pointer; font-weight: 600;">Delete Schedule</button>
                <a href="<?= h(url('class_management/timetable.php')) ?>" class="button button-outline" style="flex: 1; height: 42px; text-align: center; display: inline-flex; align-items: center; justify-content: center; text-decoration: none;">Cancel</a>
            </div>
        </form>
    </section>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>