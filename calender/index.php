<?php
require_once __DIR__ . '/../includes/calendar_functions.php';
cal_require_login();

$filters = [
    'year' => $_GET['year'] ?? '',
    'type' => $_GET['type'] ?? '',
    'q'    => trim($_GET['q'] ?? ''),
];

$holidays = cal_list($filters);
$years    = cal_years();
$flash    = cal_flash_get();
$today    = date('Y-m-d');
$canEdit  = cal_can_manage();

$pageTitle = 'Holiday List';
require __DIR__ . '/../includes/header.php';
?>
<link rel="stylesheet" href="../assets/css/calendar.css?v=<?= time() ?>">
<link rel="stylesheet" href="../assets/css/calender.css?v=<?= time() ?>">

<style>
main.app-content .cal-page {
    --cal-bg-card: #1e1b2e;
    --cal-bg-input: #15131f;
    --cal-border: #322e48;
    --cal-text: #f4f2ff;
    --cal-muted: #a9a3c7;
    --cal-accent: #8b6cf0;
    --cal-accent-soft: #3d3260;
    --cal-danger: #e5546b;
    --cal-success: #3fb27f;

    max-width: 1180px;
    margin: 0 auto;
    padding: 8px 4px 36px;
    color: var(--cal-text);
}

body.light-theme main.app-content .cal-page,
body.light main.app-content .cal-page,
body.light-mode main.app-content .cal-page,
[data-theme="light"] main.app-content .cal-page,
.theme-light main.app-content .cal-page {
    --cal-bg-card: #ffffff;
    --cal-bg-input: #f8fafc;
    --cal-border: rgba(15, 23, 42, 0.14);
    --cal-text: #0f172a;
    --cal-muted: #475569;
    --cal-accent: #7c3aed;
    --cal-accent-soft: rgba(124, 58, 237, 0.12);
}

main.app-content .cal-head {
    display: flex !important;
    justify-content: space-between;
    align-items: flex-end;
    gap: 16px;
    flex-wrap: wrap;
    margin-bottom: 22px;
}

main.app-content .cal-head h1 {
    margin: 4px 0 0;
    font-size: 2rem;
    font-weight: 700;
    line-height: 1.2;
    color: var(--cal-text);
}

main.app-content .cal-eyebrow {
    margin: 0;
    font-size: 0.75rem;
    letter-spacing: 0.15em;
    text-transform: uppercase;
    color: var(--cal-accent);
    font-weight: 700;
}

main.app-content .cal-page .cal-btn {
    display: inline-flex !important;
    align-items: center;
    justify-content: center;
    gap: 6px;
    width: auto !important;
    height: 40px;
    padding: 0 18px;
    border-radius: 10px;
    border: 1px solid var(--cal-border);
    background: var(--cal-bg-card);
    color: var(--cal-text);
    font: inherit;
    font-size: 0.9rem;
    font-weight: 600;
    text-decoration: none;
    white-space: nowrap;
    cursor: pointer;
    transition: border-color 0.18s ease, background 0.18s ease, filter 0.18s ease;
}

main.app-content .cal-page .cal-btn:hover {
    border-color: var(--cal-accent);
    text-decoration: none;
}

main.app-content .cal-page .cal-btn-primary {
    background: var(--cal-accent) !important;
    border-color: var(--cal-accent) !important;
    color: #ffffff !important;
}

main.app-content .cal-page .cal-btn-primary:hover {
    filter: brightness(1.1);
}

main.app-content .cal-page .cal-btn-danger {
    color: var(--cal-danger) !important;
    border-color: rgba(229, 84, 107, 0.5) !important;
    background: rgba(229, 84, 107, 0.1) !important;
}

main.app-content .cal-page .cal-btn-danger:hover {
    background: var(--cal-danger) !important;
    color: #ffffff !important;
}

main.app-content .cal-page .cal-btn-sm {
    height: 32px;
    padding: 0 12px;
    font-size: 0.82rem;
    border-radius: 8px;
}

main.app-content .cal-inline {
    display: inline-block !important;
    margin: 0;
}

main.app-content .cal-alert {
    padding: 12px 16px;
    border-radius: 12px;
    margin-bottom: 18px;
    font-size: 0.92rem;
    font-weight: 500;
    border: 1px solid;
}

main.app-content .cal-alert-success {
    background: rgba(63, 178, 127, 0.14);
    border-color: var(--cal-success);
    color: #7be0b3;
}

main.app-content .cal-alert-error,
main.app-content .cal-alert-danger {
    background: rgba(229, 84, 107, 0.14);
    border-color: var(--cal-danger);
    color: #ff8fa1;
}

body.light-theme main.app-content .cal-alert-success,
body.light main.app-content .cal-alert-success,
body.light-mode main.app-content .cal-alert-success,
[data-theme="light"] main.app-content .cal-alert-success,
.theme-light main.app-content .cal-alert-success {
    color: #15803d;
}

body.light-theme main.app-content .cal-alert-error,
body.light-theme main.app-content .cal-alert-danger,
body.light main.app-content .cal-alert-error,
body.light main.app-content .cal-alert-danger,
body.light-mode main.app-content .cal-alert-error,
body.light-mode main.app-content .cal-alert-danger,
[data-theme="light"] main.app-content .cal-alert-error,
[data-theme="light"] main.app-content .cal-alert-danger,
.theme-light main.app-content .cal-alert-error,
.theme-light main.app-content .cal-alert-danger {
    color: #b91c1c;
}

main.app-content .cal-page .cal-filters {
    display: flex !important;
    flex-wrap: wrap;
    align-items: center;
    gap: 12px;
    padding: 16px;
    margin-bottom: 20px;
    border-radius: 16px;
    background: var(--cal-bg-card);
    border: 1px solid var(--cal-border);
}

main.app-content .cal-page .cal-filters select {
    width: auto !important;
    min-width: 165px;
    flex: 0 0 auto;
    height: 40px;
    padding: 0 12px;
    margin: 0 !important;
    border-radius: 10px;
    border: 1px solid var(--cal-border);
    background: var(--cal-bg-input);
    color: var(--cal-text);
}

main.app-content .cal-page .cal-filters input[type="text"] {
    width: auto !important;
    min-width: 220px;
    flex: 1 1 240px;
    height: 40px;
    padding: 0 12px;
    margin: 0 !important;
    border-radius: 10px;
    border: 1px solid var(--cal-border);
    background: var(--cal-bg-input);
    color: var(--cal-text);
}

main.app-content .cal-table-wrap {
    overflow-x: auto;
    background: var(--cal-bg-card);
    border: 1px solid var(--cal-border);
    border-radius: 16px;
    box-shadow: 0 10px 28px rgba(0, 0, 0, 0.18);
}

main.app-content .cal-table {
    width: 100%;
    border-collapse: collapse;
    margin: 0;
}

main.app-content .cal-table th,
main.app-content .cal-table td {
    padding: 14px 16px;
    text-align: left;
    border-bottom: 1px solid var(--cal-border);
    vertical-align: middle;
}

main.app-content .cal-table th {
    color: var(--cal-muted);
    font-size: 0.78rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    background: rgba(255, 255, 255, 0.02);
}

main.app-content .cal-table td {
    color: var(--cal-text);
}

main.app-content .cal-table tbody tr:last-child td {
    border-bottom: 0;
}

main.app-content .cal-table tbody tr:hover {
    background: rgba(139, 108, 240, 0.07);
}

main.app-content .cal-past {
    opacity: 0.55;
}

body.light-theme main.app-content .cal-past,
body.light main.app-content .cal-past,
body.light-mode main.app-content .cal-past,
[data-theme="light"] main.app-content .cal-past,
.theme-light main.app-content .cal-past {
    opacity: 0.82;
}

main.app-content .cal-empty {
    text-align: center !important;
    color: var(--cal-muted);
    padding: 40px 16px !important;
}

main.app-content .cal-col-actions {
    white-space: nowrap;
    text-align: right !important;
}

main.app-content .cal-col-actions .cal-btn,
main.app-content .cal-col-actions .cal-inline {
    margin-left: 6px;
}

main.app-content .cal-badge {
    display: inline-flex;
    align-items: center;
    padding: 4px 11px;
    border-radius: 999px;
    font-size: 0.8rem;
    font-weight: 600;
    background: var(--cal-accent-soft);
    color: #d8ccff;
    white-space: nowrap;
}

main.app-content .cal-badge-yes {
    background: rgba(63, 178, 127, 0.18);
    color: #7be0b3;
}

main.app-content .cal-badge-no {
    background: rgba(229, 84, 107, 0.15);
    color: #ff8fa1;
}

body.light-theme main.app-content .cal-badge,
body.light main.app-content .cal-badge,
body.light-mode main.app-content .cal-badge,
[data-theme="light"] main.app-content .cal-badge,
.theme-light main.app-content .cal-badge {
    color: #5b21b6;
}

body.light-theme main.app-content .cal-badge-yes,
body.light main.app-content .cal-badge-yes,
body.light-mode main.app-content .cal-badge-yes,
[data-theme="light"] main.app-content .cal-badge-yes,
.theme-light main.app-content .cal-badge-yes {
    color: #15803d;
}

body.light-theme main.app-content .cal-badge-no,
body.light main.app-content .cal-badge-no,
body.light-mode main.app-content .cal-badge-no,
[data-theme="light"] main.app-content .cal-badge-no,
.theme-light main.app-content .cal-badge-no {
    color: #be123c;
}

@media (max-width: 640px) {
    main.app-content .cal-head {
        flex-direction: column;
        align-items: flex-start;
    }
    main.app-content .cal-page .cal-filters select,
    main.app-content .cal-page .cal-filters input[type="text"],
    main.app-content .cal-page .cal-filters .cal-btn {
        width: 100% !important;
    }
}
</style>

<section class="cal-page">
    <div class="cal-head">
        <div>
            <p class="cal-eyebrow">Academic calendar</p>
            <h1>Holiday List</h1>
        </div>
        <?php if ($canEdit): ?>
            <a href="add_holiday.php" class="cal-btn cal-btn-primary">+ Add Holiday</a>
        <?php endif; ?>
    </div>

    <?php if ($flash): ?>
        <div class="cal-alert cal-alert-<?= cal_h($flash['type']) ?>"><?= cal_h($flash['message']) ?></div>
    <?php endif; ?>

    <form method="get" class="cal-filters">
        <select name="year">
            <option value="">All years</option>
            <?php foreach ($years as $y): ?>
                <option value="<?= (int)$y ?>" <?= (string)$filters['year'] === (string)$y ? 'selected' : '' ?>><?= (int)$y ?></option>
            <?php endforeach; ?>
        </select>

        <select name="type">
            <option value="">All types</option>
            <?php foreach (CAL_DAY_TYPES as $t): ?>
                <option value="<?= cal_h($t) ?>" <?= $filters['type'] === $t ? 'selected' : '' ?>><?= cal_h($t) ?></option>
            <?php endforeach; ?>
        </select>

        <input type="text" name="q" placeholder="Search description..." value="<?= cal_h($filters['q']) ?>">

        <button type="submit" class="cal-btn cal-btn-primary">Filter</button>
        <a href="index.php" class="cal-btn">Reset</a>
    </form>

    <div class="cal-table-wrap">
        <table class="cal-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Day</th>
                    <th>Type</th>
                    <th>Description</th>
                    <th>Tuition day</th>
                    <th class="cal-col-actions">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$holidays): ?>
                <tr>
                    <td colspan="6" class="cal-empty">
                        No holidays found.
                        <?php if ($canEdit): ?>Click <strong>Add Holiday</strong> to create one.<?php endif; ?>
                    </td>
                </tr>
            <?php endif; ?>

            <?php foreach ($holidays as $h): ?>
                <tr class="<?= $h['date'] < $today ? 'cal-past' : '' ?>">
                    <td><?= cal_h(date('d M Y', strtotime($h['date']))) ?></td>
                    <td><?= cal_h(date('l', strtotime($h['date']))) ?></td>
                    <td><span class="cal-badge"><?= cal_h($h['day_type']) ?></span></td>
                    <td><?= cal_h($h['description']) ?></td>
                    <td>
                        <span class="cal-badge <?= $h['is_tuition_day'] ? 'cal-badge-yes' : 'cal-badge-no' ?>">
                            <?= $h['is_tuition_day'] ? 'Yes' : 'No' ?>
                        </span>
                    </td>
                    <td class="cal-col-actions">
                        <a class="cal-btn cal-btn-sm" href="view_holiday.php?id=<?= urlencode($h['override_id']) ?>">View</a>
                        <?php if ($canEdit): ?>
                            <a class="cal-btn cal-btn-sm" href="edit_holiday.php?id=<?= urlencode($h['override_id']) ?>">Edit</a>
                            <form method="post" action="delete_holiday.php" class="cal-inline"
                                  onsubmit="return confirm('Delete this holiday?');">
                                <input type="hidden" name="csrf" value="<?= cal_h(cal_csrf_token()) ?>">
                                <input type="hidden" name="id" value="<?= cal_h($h['override_id']) ?>">
                                <button type="submit" class="cal-btn cal-btn-sm cal-btn-danger">Delete</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>