<?php
require_once __DIR__ . '/../includes/calendar_functions.php';
cal_require_login();

$id      = $_GET['id'] ?? '';
$holiday = $id !== '' ? cal_find($id) : null;

if (!$holiday) {
    cal_flash('error', 'Holiday not found.');
    header('Location: index.php');
    exit;
}

$canEdit    = cal_can_manage();
$page_title = 'View Holiday';
include __DIR__ . '/../includes/header.php';
?>

<style>
.vh-box {
    max-width: 620px;
    margin: 24px auto;
    padding: 24px;
    background: #1e1b2e;
    border: 1px solid #342f4d;
    border-radius: 12px;
    color: #f5f3ff;
}
body.light-theme .vh-box,
body.light .vh-box,
body.light-mode .vh-box,
[data-theme="light"] .vh-box,
.theme-light .vh-box {
    background: #ffffff;
    border-color: #cbd5e1;
    color: #0f172a;
    box-shadow: 0 8px 24px rgba(15, 23, 42, 0.06);
}
.vh-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    margin-bottom: 20px;
}
.vh-top h1 {
    margin: 0;
    font-size: 1.6rem;
    color: inherit;
}
.vh-list {
    margin: 0 0 20px;
    border: 1px solid #342f4d;
    border-radius: 8px;
    overflow: hidden;
}
body.light-theme .vh-list,
body.light .vh-list,
body.light-mode .vh-list,
[data-theme="light"] .vh-list,
.theme-light .vh-list {
    border-color: #cbd5e1;
    background: #ffffff;
}
.vh-row {
    display: grid;
    grid-template-columns: 140px 1fr;
    gap: 12px;
    padding: 12px 14px;
    border-bottom: 1px solid #342f4d;
}
body.light-theme .vh-row,
body.light .vh-row,
body.light-mode .vh-row,
[data-theme="light"] .vh-row,
.theme-light .vh-row {
    border-bottom-color: #e2e8f0;
    background: #ffffff;
}
.vh-row:last-child {
    border-bottom: 0;
}
.vh-row dt {
    margin: 0;
    color: #a5a0b8;
    font-weight: 600;
}
body.light-theme .vh-row dt,
body.light .vh-row dt,
body.light-mode .vh-row dt,
[data-theme="light"] .vh-row dt,
.theme-light .vh-row dt {
    color: #475569;
}
.vh-row dd {
    margin: 0;
    color: inherit;
}
.vh-actions {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: 10px;
}
.vh-actions form {
    display: inline;
    margin: 0;
}
.vh-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: auto;
    padding: 8px 14px;
    border-radius: 8px;
    border: 1px solid #474066;
    background: #28243a;
    color: #f5f3ff;
    text-decoration: none;
    font-size: 0.9rem;
    font-weight: 600;
    cursor: pointer;
}
body.light-theme .vh-btn,
body.light .vh-btn,
body.light-mode .vh-btn,
[data-theme="light"] .vh-btn,
.theme-light .vh-btn {
    background: #f8fafc;
    border-color: #cbd5e1;
    color: #0f172a;
}
.vh-btn-primary {
    background: #7c5dfa;
    border-color: #7c5dfa;
    color: #ffffff;
}
.vh-btn-danger {
    background: #dc2626;
    border-color: #dc2626;
    color: #ffffff;
}
@media (max-width: 600px) {
    .vh-row {
        grid-template-columns: 1fr;
        gap: 4px;
    }
}
</style>

<div class="vh-box">
    <div class="vh-top">
        <h1>Holiday Details</h1>
    </div>

    <dl class="vh-list">
        <div class="vh-row">
            <dt>ID</dt>
            <dd>#<?= cal_h($holiday['override_id']) ?></dd>
        </div>

        <div class="vh-row">
            <dt>Date</dt>
            <dd><?= cal_h(date('l, d F Y', strtotime($holiday['date']))) ?></dd>
        </div>

        <div class="vh-row">
            <dt>Day type</dt>
            <dd><?= cal_h($holiday['day_type']) ?></dd>
        </div>

        <div class="vh-row">
            <dt>Description</dt>
            <dd><?= cal_h($holiday['description']) ?></dd>
        </div>

        <div class="vh-row">
            <dt>Tuition day</dt>
            <dd><?= $holiday['is_tuition_day'] ? 'Yes, classes still run' : 'No, no classes' ?></dd>
        </div>
    </dl>

    <div class="vh-actions">
        <a href="index.php" class="vh-btn">Back</a>
        <?php if ($canEdit): ?>
            <a href="edit_holiday.php?id=<?= urlencode($holiday['override_id']) ?>" class="vh-btn vh-btn-primary">Edit</a>
            <form method="post" action="delete_holiday.php" onsubmit="return confirm('Delete this holiday?');">
                <input type="hidden" name="csrf" value="<?= cal_h(cal_csrf_token()) ?>">
                <input type="hidden" name="id" value="<?= cal_h($holiday['override_id']) ?>">
                <button type="submit" class="vh-btn vh-btn-danger">Delete</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>