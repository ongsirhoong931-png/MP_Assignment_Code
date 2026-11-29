<?php
require_once __DIR__ . '/../includes/leave_module.php';

allow_roles('admin', 'staff', 'student');

$filters = lv_filters_from_get();
$page = max(1, (int) ($_GET['page'] ?? 1));
$total = lv_count($pdo, $filters);
$rows = lv_list($pdo, $filters, AM_PAGE_SIZE, ($page - 1) * AM_PAGE_SIZE);

$statuses = ['Pending', 'Approved', 'Rejected', 'Cancelled'];
$types = [
    'Medical' => 'Medical Leave',
    'Personal' => 'Personal Leave',
    'Annual' => 'Annual Leave',
    'Emergency' => 'Emergency Leave'
];

$pageTitle = t('lv.view.title');
require __DIR__ . '/../includes/header.php';
lv_nav('view');
?>

<h1><?= h(t('lv.view.title')) ?></h1>

<form method="get" class="am-filters" style="display: flex; gap: 16px; align-items: flex-end; flex-wrap: wrap; margin-bottom: 24px;">
    <div>
        <label style="display: block; margin-bottom: 4px; font-size: 14px;"><?= h(t('lv.f.search')) ?></label>
        <input type="text" name="q" value="<?= h($filters['q']) ?>"
               placeholder="<?= h(t('lv.f.search_hint')) ?>" style="height: 42px; box-sizing: border-box; margin-top: 0;">
    </div>

    <div>
        <label style="display: block; margin-bottom: 4px; font-size: 14px;"><?= h(t('lv.f.status')) ?></label>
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
                <?php foreach ($statuses as $st): ?>
                    <option value="<?= h($st) ?>"></option>
                <?php endforeach; ?>
            </datalist>
        </div>
    </div>

    <div>
        <label style="display: block; margin-bottom: 4px; font-size: 14px;"><?= h(t('lv.f.type')) ?></label>
        <div style="height: 42px; display: flex; align-items: center;">
            <input
                type="text"
                name="type"
                list="type_list"
                placeholder="Search or select type..."
                value="<?= h($filters['type'] ?? '') ?>"
                style="height: 42px; box-sizing: border-box; margin-top: 0;"
            >
            <datalist id="type_list">
                <?php foreach ($types as $k => $v): ?>
                    <option value="<?= h($k) ?>"><?= h($v) ?></option>
                <?php endforeach; ?>
            </datalist>
        </div>
    </div>

    <div>
        <label style="display: block; margin-bottom: 4px; font-size: 14px;"><?= h(t('lv.f.from')) ?></label>
        <input type="date" name="date_from" value="<?= h($filters['date_from']) ?>" style="height: 42px; box-sizing: border-box; margin-top: 0;">
    </div>

    <div>
        <label style="display: block; margin-bottom: 4px; font-size: 14px;"><?= h(t('lv.f.to')) ?></label>
        <input type="date" name="date_to" value="<?= h($filters['date_to']) ?>" style="height: 42px; box-sizing: border-box; margin-top: 0;">
    </div>

    <div style="display: flex; gap: 8px;">
        <button type="submit" style="height: 42px; padding: 0 20px; box-sizing: border-box; display: inline-flex; align-items: center; justify-content: center;"><?= h(t('lv.btn.filter')) ?></button>
        <a href="view_leave.php" class="button button-outline" style="height: 42px; padding: 0 20px; box-sizing: border-box; display: inline-flex; align-items: center; justify-content: center; text-decoration: none;">Clear</a>
    </div>
</form>

<p class="am-note"><?= h(t('lv.view.count', ['n' => $total])) ?></p>

<div class="table-wrap">
<table>
    <thead>
        <tr>
            <th><?= h(t('lv.col.id')) ?></th>
            <th><?= h(t('lv.col.applicant')) ?></th>
            <th><?= h(t('lv.col.type')) ?></th>
            <th><?= h(t('lv.col.dates')) ?></th>
            <th><?= h(t('lv.col.days')) ?></th>
            <th><?= h(t('lv.col.status')) ?></th>
            <th><?= h(t('lv.col.actions')) ?></th>
        </tr>
    </thead>
    <tbody>
    <?php if (!$rows): ?>
        <tr><td colspan="7" class="empty-table"><?= h(t('lv.none')) ?></td></tr>
    <?php endif; ?>
    <?php foreach ($rows as $l): ?>
        <tr>
            <td><?= h($l['leave_id']) ?></td>
            <td>
                <?= h($l['applicant_name'] ?? $l['applicant_id']) ?>
                <br><small><?= h($l['applicant_id']) ?> (<?= h(t('lv.who.' . strtolower($l['applicant_type']))) ?>)</small>
            </td>
            <td><?= h(lv_type_label((string) $l['leave_type'])) ?></td>
            <td><?= h($l['start_date']) ?> &rarr; <?= h($l['end_date']) ?></td>
            <td><?= (int) lv_days($l['start_date'], $l['end_date']) ?></td>
            <td><?= lv_badge($l['status']) ?></td>
            <td class="lv-actions">
                <a href="<?= h(url('leave/leave_status.php?id=' . urlencode($l['leave_id']))) ?>"><?= h(t('lv.btn.details')) ?></a>

                <?php if (lv_can_edit($pdo, $l) || am_is_admin() || lv_can_review($pdo, $l)): ?>
                    | <a href="<?= h(url('leave/edit_leave.php?id=' . urlencode($l['leave_id']))) ?>"><?= h(t('lv.btn.edit')) ?></a>
                <?php endif; ?>

                <?php if (lv_can_upload($pdo, $l)): ?>
                    | <a href="<?= h(url('leave/upload_mc.php?id=' . urlencode($l['leave_id']))) ?>"><?= h(t('lv.btn.mc')) ?></a>
                <?php endif; ?>

                <?php if (lv_can_cancel($pdo, $l)): ?>
                    | <a href="<?= h(url('leave/cancel_leave.php?id=' . urlencode($l['leave_id']))) ?>"><?= h(t('lv.btn.cancel')) ?></a>
                <?php endif; ?>

                <?php if (am_is_admin() || lv_can_review($pdo, $l)): ?>
                    | <a href="<?= h(url('leave/delete_leave.php?id=' . urlencode($l['leave_id']))) ?>" class="delete-link" onclick="return confirm('Are you sure you want to delete this leave record?');">Delete</a>
                <?php endif; ?>

                <?php if ($l['status'] === 'Pending' && lv_can_review($pdo, $l)): ?>
                    <div style="display: inline-flex; gap: 8px; align-items: center; margin-top: 4px;">
                        <form method="post" action="<?= h(url('leave/approve_leave.php')) ?>" style="display:inline;">
                            <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
                            <input type="hidden" name="leave_id" value="<?= h($l['leave_id']) ?>">
                            <button type="submit" style="padding: 4px 12px; font-size: 12px; height: 30px;"><?= h(t('lv.btn.approve')) ?></button>
                        </form>
                        <a href="<?= h(url('leave/reject_leave.php?id=' . urlencode($l['leave_id']))) ?>" class="button button-outline" style="padding: 4px 12px; font-size: 12px; height: 30px; display: inline-flex; align-items: center; justify-content: center; text-decoration: none;"><?= h(t('lv.btn.reject')) ?></a>
                    </div>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>

<?= lv_pager($total, $page, $filters) ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>