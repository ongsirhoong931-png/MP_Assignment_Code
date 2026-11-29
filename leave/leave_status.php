<?php
require_once __DIR__ . '/../includes/leave_module.php';

allow_roles('admin', 'staff', 'student');

$lookup = trim((string) ($_GET['id'] ?? ''));
$leave = $lookup !== '' ? lv_find($pdo, $lookup) : null;
$recent = [];

if ($lookup === '') {
    // lv_list automatically respects student/staff role scoping
    $recent = lv_list($pdo, [], 10);
}

$pageTitle = t('lv.status.title');
require __DIR__ . '/../includes/header.php';
lv_nav('status');
?>

<h1><?= h(t('lv.status.title')) ?></h1>

<form method="get" class="am-filters" style="display: flex; gap: 16px; align-items: flex-end; flex-wrap: wrap; margin-bottom: 24px;">
    <div>
        <label style="display: block; margin-bottom: 4px; font-size: 14px;"><?= h(t('lv.status.enter')) ?></label>
        <input type="text" name="id" value="<?= h($lookup) ?>"
               maxlength="12" placeholder="LV1A2B3C4D5E" style="height: 42px; box-sizing: border-box; margin-top: 0;">
    </div>
    <div style="display: flex; gap: 8px;">
        <button type="submit" style="height: 42px; padding: 0 20px; box-sizing: border-box; display: inline-flex; align-items: center; justify-content: center;"><?= h(t('lv.btn.check')) ?></button>
        <?php if ($lookup !== ''): ?>
            <a href="leave_status.php" class="button button-outline" style="height: 42px; padding: 0 20px; box-sizing: border-box; display: inline-flex; align-items: center; justify-content: center; text-decoration: none;">Clear</a>
        <?php endif; ?>
    </div>
</form>

<?php if ($lookup !== '' && $leave === null): ?>
    <p class="am-error"><?= h(t('lv.status.not_found')) ?></p>

<?php elseif ($leave !== null):
    $reviewer = $leave['status'] === 'Pending' ? '-' : lv_person_name($pdo, $leave['approved_by_id']);
    $rejectWhy = $leave['status'] === 'Rejected' ? lv_reject_reason($pdo, $leave['leave_id']) : null;
    $mcFullPath = lv_mc_path($leave['attachment_path']);
?>
    <div class="am-card" style="margin-bottom: 24px; padding: 20px;">
        <p style="margin-bottom: 12px;"><?= lv_badge($leave['status']) ?></p>
        <dl class="lv-detail">
            <dt><?= h(t('lv.col.id')) ?></dt><dd><?= h($leave['leave_id']) ?></dd>
            <dt><?= h(t('lv.col.applicant')) ?></dt>
            <dd><?= h(($leave['applicant_name'] ?? '-') . ' (' . $leave['applicant_id'] . ', '
                . t('lv.who.' . strtolower($leave['applicant_type'])) . ')') ?></dd>
            <dt><?= h(t('lv.f.type')) ?></dt><dd><?= h(lv_type_label((string) $leave['leave_type'])) ?></dd>
            <dt><?= h(t('lv.col.dates')) ?></dt>
            <dd><?= h($leave['start_date']) ?> &rarr; <?= h($leave['end_date']) ?>
                (<?= h(t('lv.days', ['n' => lv_days($leave['start_date'], $leave['end_date'])])) ?>)</dd>
            <dt><?= h(t('lv.f.reason')) ?></dt><dd><?= nl2br(h((string) $leave['reason'])) ?></dd>
            <dt><?= h(t('lv.status.submitted_on')) ?></dt><dd><?= h($leave['created_at']) ?></dd>
            <dt><?= h(t('lv.status.reviewed_by')) ?></dt><dd><?= h($reviewer) ?></dd>
            <?php if ($rejectWhy !== null): ?>
                <dt><?= h(t('lv.reject.reason')) ?></dt><dd><?= nl2br(h($rejectWhy)) ?></dd>
            <?php endif; ?>
            <dt><?= h(t('lv.f.mc')) ?></dt>
            <dd>
                <?php if ($mcFullPath !== null):
                    $ext = strtoupper(pathinfo((string) $leave['attachment_path'], PATHINFO_EXTENSION));
                    $fileName = basename((string) $leave['attachment_path']);
                ?>
                    <a href="<?= h(url('leave/mc_file.php?id=' . urlencode($leave['leave_id']))) ?>"
                       target="_blank"
                       rel="noopener"
                       style="display: inline-flex; align-items: center; justify-content: space-between; gap: 14px; padding: 10px 14px; border-radius: 10px; border: 1px solid rgba(139, 124, 246, 0.45); background: rgba(139, 124, 246, 0.12); text-decoration: none; color: inherit; min-width: 260px; max-width: 100%;">
                        <span style="display: flex; align-items: center; gap: 10px; min-width: 0;">
                            <span style="display: inline-flex; align-items: center; justify-content: center; width: 34px; height: 34px; border-radius: 8px; background: rgba(139, 124, 246, 0.25); font-size: 16px; flex-shrink: 0;">
                                &#128196;
                            </span>
                            <span style="display: flex; flex-direction: column; min-width: 0;">
                                <strong style="font-size: 13px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                    <?= h($fileName) ?>
                                </strong>
                                <small style="font-size: 11px; opacity: 0.75;">
                                    <?= h($ext ?: 'FILE') ?> Document
                                </small>
                            </span>
                        </span>
                        <span class="button" style="height: 30px; padding: 0 12px; font-size: 12px; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;">
                            <?= h(t('lv.btn.open_mc')) ?> &nearr;
                        </span>
                    </a>
                <?php else: ?>
                    <span style="opacity: 0.65;"><?= h(t('lv.status.no_mc')) ?></span>
                <?php endif; ?>
            </dd>
        </dl>

        <div class="lv-actions" style="margin-top: 20px; display: flex; gap: 8px; flex-wrap: wrap;">
            <?php if (lv_can_edit($pdo, $leave)): ?>
                <a href="<?= h(url('leave/edit_leave.php?id=' . urlencode($leave['leave_id']))) ?>" class="button" style="height: 36px; padding: 0 16px; display: inline-flex; align-items: center; justify-content: center; text-decoration: none;"><?= h(t('lv.btn.edit')) ?></a>
            <?php endif; ?>
            <?php if (lv_can_upload($pdo, $leave)): ?>
                <a href="<?= h(url('leave/upload_mc.php?id=' . urlencode($leave['leave_id']))) ?>" class="button button-outline" style="height: 36px; padding: 0 16px; display: inline-flex; align-items: center; justify-content: center; text-decoration: none;"><?= h(t('lv.btn.mc')) ?></a>
            <?php endif; ?>
            <?php if (lv_can_cancel($pdo, $leave)): ?>
                <a href="<?= h(url('leave/cancel_leave.php?id=' . urlencode($leave['leave_id']))) ?>" class="button button-outline" style="height: 36px; padding: 0 16px; display: inline-flex; align-items: center; justify-content: center; text-decoration: none; color: #dc3545; border-color: #dc3545;"><?= h(t('lv.btn.cancel')) ?></a>
            <?php endif; ?>
        </div>
    </div>

    <?php $timeline = lv_timeline($pdo, $leave['leave_id']); ?>
    <?php if ($timeline): ?>
    <h2><?= h(t('lv.status.history')) ?></h2>
    <ul class="lv-timeline">
        <?php foreach ($timeline as $line): ?>
            <li>
                <?= h(lv_action_label($line['action'])) ?>
                <?= $line['note'] ? ' - ' . h($line['note']) : '' ?>
                <small><?= h($line['acted_at']) ?> (<?= h($line['acted_by_role']) ?>)</small>
            </li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>

<?php else: ?>
    <h2><?= h(t('lv.status.recent')) ?></h2>
    <div class="table-wrap">
    <table>
        <thead>
            <tr><th><?= h(t('lv.col.id')) ?></th><th><?= h(t('lv.col.applicant')) ?></th>
                <th><?= h(t('lv.col.dates')) ?></th><th><?= h(t('lv.col.status')) ?></th><th></th></tr>
        </thead>
        <tbody>
        <?php if (!$recent): ?>
            <tr><td colspan="5" class="empty-table"><?= h(t('lv.none')) ?></td></tr>
        <?php endif; ?>
        <?php foreach ($recent as $l): ?>
            <tr>
                <td><?= h($l['leave_id']) ?></td>
                <td><?= h($l['applicant_name'] ?? $l['applicant_id']) ?></td>
                <td><?= h($l['start_date']) ?> &rarr; <?= h($l['end_date']) ?></td>
                <td><?= lv_badge($l['status']) ?></td>
                <td><a href="?id=<?= h(urlencode($l['leave_id'])) ?>"><?= h(t('lv.btn.details')) ?></a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>