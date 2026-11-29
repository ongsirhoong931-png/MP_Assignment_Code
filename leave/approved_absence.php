<?php
require_once __DIR__ . '/../includes/leave_module.php';

allow_roles('admin', 'staff');

$classId = trim((string) ($_GET['class_id'] ?? $_POST['class_id'] ?? ''));

// Load classes based on role: Admins see all classes, Tutors only see their assigned classes
if (am_is_admin()) {
    $classes = $pdo->query("
        SELECT class_id, grade_level, section
        FROM classes
        ORDER BY class_id
    ")->fetchAll(PDO::FETCH_ASSOC);
} else {
    $staffClasses = am_classes($pdo);
    $classes = [];
    foreach ($staffClasses as $cId => $cName) {
        $stmt = $pdo->prepare("SELECT class_id, grade_level, section FROM classes WHERE class_id = ?");
        $stmt->execute([$cId]);
        if ($cls = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $classes[] = $cls;
        }
    }
}

// Validate class selection access for tutors
if ($classId !== '' && !am_is_admin() && !isset(am_classes($pdo)[$classId])) {
    $classId = '';
    am_flash('You do not have permission to manage this class.', 'error');
} elseif ($classId !== '' && am_is_admin()) {
    $check = $pdo->prepare("SELECT 1 FROM classes WHERE class_id = ?");
    $check->execute([$classId]);
    if (!$check->fetchColumn()) {
        $classId = '';
    }
}

$students = $classId !== '' ? am_students_in_class($pdo, $classId) : [];

/* ---------- Actions ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();
    $action = (string) ($_POST['action'] ?? '');

    // Security check for staff trying to post to an unassigned class
    if (am_is_staff() && $classId !== '' && !isset(am_classes($pdo)[$classId])) {
        am_flash('Unauthorized action for this class.', 'error');
        go('leave/approved_absence.php');
    }

    if ($action === 'sync_all' && am_is_admin()) {
        $sum = ['added' => 0, 'changed' => 0, 'kept' => 0];

        try {
            foreach (lv_list($pdo, ['status' => 'Approved']) as $l) {
                if ($l['applicant_type'] !== 'Student' || $l['start_date'] > am_today()) {
                    continue;
                }
                foreach (lv_sync_attendance($pdo, $l) as $k => $n) {
                    $sum[$k] += $n;
                }
            }
            am_flash(lv_sync_message($sum));
        } catch (Throwable $e) {
            error_log($e->getMessage());
            am_flash(t('lv.err.save'), 'error');
        }

        go('leave/approved_absence.php');
    }

    $picked = array_values(array_unique(array_map('strval', (array) ($_POST['student_ids'] ?? []))));
    $inClass = array_column($students, 'student_name', 'student_id');
    $start = am_parse_date($_POST['start_date'] ?? '');
    $end = am_parse_date($_POST['end_date'] ?? '');
    $note = trim((string) ($_POST['reason'] ?? ''));
    $error = null;

    if ($classId === '' || !$picked) {
        $error = t('lv.err.pick_students');
    } elseif (array_diff($picked, array_keys($inClass))) {
        $error = t('lv.err.student_not_in_class');
    } else {
        $error = lv_check_reason($note);
    }

    $made = 0;
    $skipped = [];
    $added = 0;

    if ($error === null) {
        $by = lv_reviewer_id($pdo);

        foreach ($picked as $studentId) {
            if (lv_check_dates($pdo, 'Student', $studentId, $start, $end) !== null) {
                $skipped[] = $inClass[$studentId];
                continue;
            }

            try {
                $pdo->beginTransaction();
                $leaveId = lv_new_id($pdo);

                $pdo->prepare(
                    "INSERT INTO leave_applications
                        (leave_id, applicant_id, applicant_type, leave_type,
                         start_date, end_date, reason, status, approved_by_id)
                     VALUES (?, ?, 'Student', ?, ?, ?, ?, 'Approved', ?)"
                )->execute([$leaveId, $studentId, LV_PRE_APPROVED, $start, $end, $note, $by]);

                $leave = [
                    'leave_id' => $leaveId, 'applicant_id' => $studentId,
                    'applicant_type' => 'Student', 'start_date' => $start,
                    'end_date' => $end, 'status' => 'Approved',
                ];
                lv_log($pdo, $leaveId, 'pre_approve', $leave, $note);
                $sync = lv_sync_attendance($pdo, $leave);
                $pdo->commit();

                $made++;
                $added += $sync['added'] + $sync['changed'];
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log($e->getMessage());
                $skipped[] = $inClass[$studentId];
            }
        }

        if ($made > 0) {
            $message = t('lv.pre.done', ['n' => $made, 'rows' => $added]);
            if ($skipped) {
                $message .= ' ' . t('lv.pre.skipped', ['names' => implode(', ', $skipped)]);
            }
            am_flash($message);
        } else {
            $error = t('lv.pre.none_made') . ' ' . implode(', ', $skipped);
        }
    }

    if ($error !== null) {
        am_flash($error, 'error');
    }

    go('leave/approved_absence.php?' . http_build_query(['class_id' => $classId]));
}

$recent = lv_list($pdo, ['type' => LV_PRE_APPROVED], 15);

$pageTitle = t('lv.pre.title');
require __DIR__ . '/../includes/header.php';
lv_nav('absence');

$min = date('Y-m-d', strtotime('-' . LV_LATE_DAYS . ' days'));
$max = date('Y-m-d', strtotime('+' . LV_AHEAD_DAYS . ' days'));
?>

<h1><?= h(t('lv.pre.title')) ?></h1>
<p class="am-note"><?= h(t('lv.pre.note')) ?></p>

<form method="get" class="am-filters" style="display: flex; gap: 16px; align-items: flex-end; flex-wrap: wrap; margin-bottom: 24px;">
    <div>
        <label style="display: block; margin-bottom: 4px; font-size: 14px;"><?= h(t('lv.f.class')) ?></label>
        <div style="height: 42px; display: flex; align-items: center;">
            <input
                type="text"
                name="class_id"
                list="classes_list"
                placeholder="Search or select class..."
                value="<?= h($classId) ?>"
                style="height: 42px; box-sizing: border-box; margin-top: 0;"
                required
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
    <div style="display: flex; gap: 8px;">
        <button type="submit" style="height: 42px; padding: 0 20px; box-sizing: border-box; display: inline-flex; align-items: center; justify-content: center;"><?= h(t('lv.btn.load')) ?></button>
        <?php if ($classId !== ''): ?>
            <a href="approved_absence.php" class="button button-outline" style="height: 42px; padding: 0 20px; box-sizing: border-box; display: inline-flex; align-items: center; justify-content: center; text-decoration: none;">Clear</a>
        <?php endif; ?>
    </div>
</form>

<?php if ($classId !== '' && $students): ?>
<form method="post" class="am-card lv-form" style="margin-bottom: 24px; padding: 20px;">
    <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
    <input type="hidden" name="class_id" value="<?= h($classId) ?>">

    <p style="margin-bottom: 12px;"><b><?= h(t('lv.pre.students')) ?></b></p>
    <div class="lv-students" style="max-height: 200px; overflow-y: auto; border: 1px solid var(--border-color, #333); padding: 12px; border-radius: 6px; margin-bottom: 16px;">
        <?php foreach ($students as $s): ?>
            <label style="display: flex; align-items: center; gap: 8px; margin-bottom: 6px; cursor: pointer;">
                <input type="checkbox" name="student_ids[]" value="<?= h($s['student_id']) ?>">
                <?= h($s['student_id'] . ' - ' . $s['student_name']) ?>
            </label>
        <?php endforeach; ?>
    </div>

    <div style="display: flex; gap: 16px; flex-wrap: wrap; margin-bottom: 16px;">
        <div>
            <label style="display: block; margin-bottom: 4px; font-size: 14px;"><?= h(t('lv.f.start')) ?></label>
            <input type="date" name="start_date" required min="<?= h($min) ?>" max="<?= h($max) ?>" style="height: 42px; box-sizing: border-box; margin-top: 0;">
        </div>
        <div>
            <label style="display: block; margin-bottom: 4px; font-size: 14px;"><?= h(t('lv.f.end')) ?></label>
            <input type="date" name="end_date" required min="<?= h($min) ?>" max="<?= h($max) ?>" style="height: 42px; box-sizing: border-box; margin-top: 0;">
        </div>
    </div>

    <div style="margin-bottom: 16px;">
        <label style="display: block; margin-bottom: 4px; font-size: 14px;"><?= h(t('lv.f.reason')) ?></label>
        <textarea name="reason" required minlength="5" maxlength="500"
                  placeholder="<?= h(t('lv.pre.placeholder')) ?>" style="width: 100%; height: 80px; box-sizing: border-box; padding: 8px; background: inherit; color: inherit; border: 1px solid var(--border-color, #333); border-radius: 6px;"></textarea>
    </div>

    <button type="submit" name="action" value="record" style="height: 42px; padding: 0 24px; box-sizing: border-box; display: inline-flex; align-items: center; justify-content: center;"><?= h(t('lv.pre.submit')) ?></button>
</form>
<?php elseif ($classId !== ''): ?>
    <p><?= h(t('lv.pre.no_students')) ?></p>
<?php endif; ?>

<?php if (am_is_admin()): ?>
<h2><?= h(t('lv.sync.title')) ?></h2>
<p class="am-note"><?= h(t('lv.sync.note')) ?></p>
<form method="post" style="margin-bottom: 24px;">
    <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
    <button type="submit" name="action" value="sync_all" style="height: 42px; padding: 0 24px; box-sizing: border-box; display: inline-flex; align-items: center; justify-content: center;"><?= h(t('lv.sync.button')) ?></button>
</form>
<?php endif; ?>

<h2><?= h(t('lv.pre.recent')) ?></h2>
<div class="table-wrap">
<table>
    <thead>
        <tr><th><?= h(t('lv.col.id')) ?></th><th><?= h(t('lv.col.applicant')) ?></th>
            <th><?= h(t('lv.col.dates')) ?></th><th><?= h(t('lv.f.reason')) ?></th></tr>
    </thead>
    <tbody>
    <?php if (!$recent): ?>
        <tr><td colspan="4" class="empty-table"><?= h(t('lv.none')) ?></td></tr>
    <?php endif; ?>
    <?php foreach ($recent as $l): ?>
        <tr>
            <td><a href="<?= h(url('leave/leave_status.php?id=' . urlencode($l['leave_id']))) ?>"><?= h($l['leave_id']) ?></a></td>
            <td><?= h(($l['applicant_name'] ?? '') . ' (' . $l['applicant_id'] . ')') ?></td>
            <td><?= h($l['start_date']) ?> &rarr; <?= h($l['end_date']) ?></td>
            <td><?= h(mb_strimwidth((string) $l['reason'], 0, 80, '...')) ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>