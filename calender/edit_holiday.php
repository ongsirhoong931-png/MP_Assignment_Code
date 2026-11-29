<?php
require_once __DIR__ . '/../includes/calendar_functions.php';
cal_require_admin();

$id      = $_GET['id'] ?? '';
$holiday = $id !== '' ? cal_find($id) : null;

if (!$holiday) {
    cal_flash('error', 'Holiday not found.');
    header('Location: index.php');
    exit;
}

$errors = [];
$values = $holiday;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!cal_csrf_check($_POST['csrf'] ?? null)) {
        $errors['form'] = 'Session expired. Please try again.';
    } else {
        [$errors, $clean] = cal_validate($_POST, $holiday['override_id']);
        $values = $clean;

        if (!$errors) {
            try {
                cal_update($holiday['override_id'], $clean);
                cal_flash('success', 'Holiday updated successfully.');
                header('Location: index.php');
                exit;
            } catch (PDOException $e) {
                $errors['form'] = 'Could not update. Please try again.';
            }
        }
    }
}

$pageTitle = 'Edit Holiday';
require __DIR__ . '/../includes/header.php';
?>

<style>
.eh-wrap {
    max-width: 640px;
    margin: 24px auto;
    padding: 0 6px 36px;
    color: #f5f3ff;
    box-sizing: border-box;
}
body.light-theme .eh-wrap {
    color: #0f172a;
}
.eh-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
    margin-bottom: 18px;
}
.eh-eyebrow {
    margin: 0 0 4px;
    font-size: 0.72rem;
    font-weight: 700;
    letter-spacing: 0.14em;
    text-transform: uppercase;
    color: #a78bfa;
}
.eh-top h1 {
    margin: 0;
    font-size: 1.75rem;
    font-weight: 700;
    line-height: 1.2;
}
.eh-id {
    font-size: 1rem;
    font-weight: 500;
    color: #a5a0b8;
}
.eh-card {
    background: #1e1b2e;
    border: 1px solid #342f4d;
    border-radius: 14px;
    padding: 24px;
    box-shadow: 0 10px 26px rgba(0, 0, 0, 0.22);
    box-sizing: border-box;
}
body.light-theme .eh-card {
    background: #ffffff;
    border-color: #e2e8f0;
    box-shadow: 0 8px 20px rgba(15, 23, 42, 0.06);
}
.eh-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
    margin-bottom: 16px;
}
.eh-field {
    display: flex;
    flex-direction: column;
    gap: 6px;
    margin-bottom: 16px;
    min-width: 0;
}
.eh-grid .eh-field {
    margin-bottom: 0;
}
.eh-field label {
    display: block;
    margin: 0;
    font-size: 0.88rem;
    font-weight: 600;
}
.eh-card input[type="date"],
.eh-card input[type="text"],
.eh-card select {
    display: block;
    width: 100%;
    height: 42px;
    padding: 0 12px;
    margin: 0;
    border-radius: 9px;
    border: 1px solid #3b3556;
    background: #14121f;
    color: #f5f3ff;
    font-family: inherit;
    font-size: 0.9rem;
    box-sizing: border-box;
}
body.light-theme .eh-card input[type="date"],
body.light-theme .eh-card input[type="text"],
body.light-theme .eh-card select {
    background: #f8fafc;
    border-color: #cbd5e1;
    color: #0f172a;
}
.eh-card input:focus,
.eh-card select:focus {
    outline: none;
    border-color: #8b6cf0;
    box-shadow: 0 0 0 3px rgba(139, 108, 240, 0.2);
}
.eh-check {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 12px 14px;
    margin-bottom: 20px;
    border-radius: 9px;
    border: 1px solid #342f4d;
    background: #14121f;
    cursor: pointer;
    user-select: none;
}
body.light-theme .eh-check {
    background: #f8fafc;
    border-color: #e2e8f0;
}
.eh-check input[type="checkbox"] {
    display: inline-block;
    width: 18px;
    height: 18px;
    min-width: 18px;
    margin: 0;
    padding: 0;
    accent-color: #8b6cf0;
    cursor: pointer;
    flex-shrink: 0;
}
.eh-check span {
    font-size: 0.88rem;
    font-weight: 500;
}
.eh-error {
    color: #ff8fa1;
    font-size: 0.8rem;
}
.eh-alert {
    padding: 12px 14px;
    border-radius: 9px;
    margin-bottom: 16px;
    background: rgba(229, 84, 107, 0.14);
    border: 1px solid #e5546b;
    color: #ff8fa1;
    font-size: 0.88rem;
}
.eh-actions {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
    padding-top: 16px;
    border-top: 1px solid #342f4d;
}
body.light-theme .eh-actions {
    border-top-color: #e2e8f0;
}
.eh-btn,
a.eh-btn,
button.eh-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: auto;
    height: 40px;
    padding: 0 16px;
    border-radius: 9px;
    border: 1px solid #474066;
    background: #28243a;
    color: #f5f3ff;
    font-family: inherit;
    font-size: 0.88rem;
    font-weight: 600;
    text-decoration: none;
    white-space: nowrap;
    cursor: pointer;
    box-sizing: border-box;
}
body.light-theme .eh-btn,
body.light-theme a.eh-btn,
body.light-theme button.eh-btn {
    background: #f8fafc;
    border-color: #cbd5e1;
    color: #0f172a;
}
.eh-btn:hover,
a.eh-btn:hover,
button.eh-btn:hover {
    border-color: #8b6cf0;
    text-decoration: none;
}
.eh-btn-primary,
button.eh-btn-primary {
    background: #7c5dfa;
    border-color: #7c5dfa;
    color: #ffffff;
}
.eh-btn-primary:hover,
button.eh-btn-primary:hover {
    background: #6949eb;
    border-color: #6949eb;
    color: #ffffff;
}
@media (max-width: 600px) {
    .eh-card {
        padding: 18px 16px;
    }
    .eh-grid {
        grid-template-columns: 1fr;
    }
    .eh-actions {
        flex-direction: column-reverse;
        align-items: stretch;
    }
    .eh-btn,
    a.eh-btn,
    button.eh-btn {
        width: 100%;
    }
}
</style>

<section class="eh-wrap">
    <div class="eh-top">
        <div>
            <p class="eh-eyebrow">Academic calendar</p>
            <h1>Edit Holiday <span class="eh-id">#<?= cal_h($holiday['override_id']) ?></span></h1>
        </div>
        <a href="index.php" class="eh-btn">← Back to List</a>
    </div>

    <?php if (isset($errors['form'])): ?>
        <div class="eh-alert"><?= cal_h($errors['form']) ?></div>
    <?php endif; ?>

    <div class="eh-card">
        <form method="post" novalidate>
            <input type="hidden" name="csrf" value="<?= cal_h(cal_csrf_token()) ?>">

            <div class="eh-grid">
                <div class="eh-field">
                    <label for="date">Date</label>
                    <input type="date" id="date" name="date" value="<?= cal_h($values['date']) ?>" required>
                    <?php if (isset($errors['date'])): ?>
                        <small class="eh-error"><?= cal_h($errors['date']) ?></small>
                    <?php endif; ?>
                </div>

                <div class="eh-field">
                    <label for="day_type">Day type</label>
                    <select id="day_type" name="day_type" required>
                        <option value="">-- Select type --</option>
                        <?php foreach (CAL_DAY_TYPES as $t): ?>
                            <option value="<?= cal_h($t) ?>" <?= $values['day_type'] === $t ? 'selected' : '' ?>>
                                <?= cal_h($t) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['day_type'])): ?>
                        <small class="eh-error"><?= cal_h($errors['day_type']) ?></small>
                    <?php endif; ?>
                </div>
            </div>

            <div class="eh-field">
                <label for="description">Description</label>
                <input type="text" id="description" name="description" maxlength="255"
                       value="<?= cal_h($values['description']) ?>" required>
                <?php if (isset($errors['description'])): ?>
                    <small class="eh-error"><?= cal_h($errors['description']) ?></small>
                <?php endif; ?>
            </div>

            <label class="eh-check" for="is_tuition_day">
                <input type="checkbox" id="is_tuition_day" name="is_tuition_day" value="1"
                       <?= !empty($values['is_tuition_day']) ? 'checked' : '' ?>>
                <span>Tuition classes still run on this day</span>
            </label>

            <div class="eh-actions">
                <a href="index.php" class="eh-btn">Cancel</a>
                <button type="submit" class="eh-btn eh-btn-primary">Update Holiday</button>
            </div>
        </form>
    </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>