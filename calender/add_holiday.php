<?php
require_once __DIR__ . '/../includes/calendar_functions.php';
cal_require_admin();

$errors = [];
$values = ['date' => '', 'day_type' => '', 'description' => '', 'is_tuition_day' => 0];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!cal_csrf_check($_POST['csrf'] ?? null)) {
        $errors['form'] = 'Session expired. Please try again.';
    } else {
        [$errors, $clean] = cal_validate($_POST);
        $values = $clean;

        if (!$errors) {
            try {
                cal_create($clean);
                cal_flash('success', 'Holiday added successfully.');
                header('Location: index.php');
                exit;
            } catch (PDOException $e) {
                $errors['form'] = 'Could not save. Please try again.';
            }
        }
    }
}

$pageTitle = 'Add Holiday';
require __DIR__ . '/../includes/header.php';
?>

<style>
.add-hol-wrap {
    --card-bg: #1e1b2e;
    --card-border: #322e48;
    --input-bg: #15131f;
    --text-main: #f4f2ff;
    --text-muted: #a9a3c7;
    --accent: #8b6cf0;
    --accent-hover: #7655e6;
    --danger: #e5546b;

    max-width: 620px;
    margin: 0 auto;
    padding: 12px 6px 36px;
    color: var(--text-main);
    box-sizing: border-box;
}

body.light-theme .add-hol-wrap {
    --card-bg: #ffffff;
    --card-border: rgba(15, 23, 42, 0.12);
    --input-bg: #f8fafc;
    --text-main: #0f172a;
    --text-muted: #64748b;
    --accent: #7c3aed;
    --accent-hover: #6d28d9;
}

.add-hol-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    flex-wrap: wrap;
    margin-bottom: 20px;
}

.add-hol-eyebrow {
    margin: 0 0 4px;
    font-size: 0.72rem;
    font-weight: 700;
    letter-spacing: 0.14em;
    text-transform: uppercase;
    color: #a78bfa;
}

.add-hol-top h1 {
    margin: 0;
    font-size: 1.85rem;
    font-weight: 700;
    line-height: 1.2;
}

.add-hol-card {
    background: var(--card-bg);
    border: 1px solid var(--card-border);
    border-radius: 16px;
    padding: 26px 28px;
    box-shadow: 0 12px 28px rgba(0, 0, 0, 0.22);
    box-sizing: border-box;
}

.add-hol-row {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
    margin-bottom: 18px;
}

.add-hol-field {
    display: flex;
    flex-direction: column;
    gap: 7px;
    margin-bottom: 18px;
    min-width: 0;
}

.add-hol-row .add-hol-field {
    margin-bottom: 0;
}

.add-hol-field label {
    display: block;
    margin: 0;
    font-size: 0.88rem;
    font-weight: 600;
    color: var(--text-main);
}

.add-hol-card input[type="date"],
.add-hol-card input[type="text"],
.add-hol-card select {
    display: block;
    width: 100%;
    height: 42px;
    padding: 0 13px;
    margin: 0;
    border-radius: 10px;
    border: 1px solid var(--card-border);
    background: var(--input-bg);
    color: var(--text-main);
    font-family: inherit;
    font-size: 0.9rem;
    box-sizing: border-box;
}

.add-hol-card input[type="date"]:focus,
.add-hol-card input[type="text"]:focus,
.add-hol-card select:focus {
    outline: none;
    border-color: var(--accent);
    box-shadow: 0 0 0 3px rgba(139, 108, 240, 0.22);
}

.add-hol-check {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 12px 14px;
    margin-bottom: 22px;
    border-radius: 10px;
    border: 1px solid var(--card-border);
    background: var(--input-bg);
    cursor: pointer;
    user-select: none;
}

.add-hol-check input[type="checkbox"] {
    display: inline-block;
    width: 18px;
    height: 18px;
    min-width: 18px;
    margin: 0;
    padding: 0;
    accent-color: var(--accent);
    cursor: pointer;
    flex-shrink: 0;
}

.add-hol-check span {
    font-size: 0.88rem;
    font-weight: 500;
    color: var(--text-main);
}

.add-hol-error {
    color: #ff8fa1;
    font-size: 0.82rem;
}

.add-hol-alert {
    padding: 12px 16px;
    border-radius: 10px;
    margin-bottom: 18px;
    background: rgba(229, 84, 107, 0.14);
    border: 1px solid var(--danger);
    color: #ff8fa1;
    font-size: 0.9rem;
}

.add-hol-actions {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 10px;
    flex-wrap: wrap;
    padding-top: 16px;
    border-top: 1px solid var(--card-border);
}

.add-hol-btn,
a.add-hol-btn,
button.add-hol-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: auto;
    height: 40px;
    padding: 0 18px;
    border-radius: 10px;
    border: 1px solid var(--card-border);
    background: var(--input-bg);
    color: var(--text-main);
    font-family: inherit;
    font-size: 0.88rem;
    font-weight: 600;
    text-decoration: none;
    white-space: nowrap;
    cursor: pointer;
    box-sizing: border-box;
}

.add-hol-btn:hover,
a.add-hol-btn:hover,
button.add-hol-btn:hover {
    border-color: var(--accent);
    text-decoration: none;
}

.add-hol-btn-primary,
button.add-hol-btn-primary {
    background: var(--accent);
    border-color: var(--accent);
    color: #ffffff;
}

.add-hol-btn-primary:hover,
button.add-hol-btn-primary:hover {
    background: var(--accent-hover);
    border-color: var(--accent-hover);
    color: #ffffff;
}

@media (max-width: 640px) {
    .add-hol-card {
        padding: 20px 16px;
    }

    .add-hol-row {
        grid-template-columns: 1fr;
    }

    .add-hol-actions {
        flex-direction: column-reverse;
    }

    .add-hol-btn,
    a.add-hol-btn,
    button.add-hol-btn {
        width: 100%;
    }
}
</style>

<section class="add-hol-wrap">
    <div class="add-hol-top">
        <div>
            <p class="add-hol-eyebrow">Academic calendar</p>
            <h1>Add Holiday</h1>
        </div>
        <a href="index.php" class="add-hol-btn">← Back to List</a>
    </div>

    <?php if (isset($errors['form'])): ?>
        <div class="add-hol-alert"><?= cal_h($errors['form']) ?></div>
    <?php endif; ?>

    <div class="add-hol-card">
        <form method="post" novalidate>
            <input type="hidden" name="csrf" value="<?= cal_h(cal_csrf_token()) ?>">

            <div class="add-hol-row">
                <div class="add-hol-field">
                    <label for="date">Date</label>
                    <input type="date" id="date" name="date" value="<?= cal_h($values['date']) ?>" required>
                    <?php if (isset($errors['date'])): ?>
                        <small class="add-hol-error"><?= cal_h($errors['date']) ?></small>
                    <?php endif; ?>
                </div>

                <div class="add-hol-field">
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
                        <small class="add-hol-error"><?= cal_h($errors['day_type']) ?></small>
                    <?php endif; ?>
                </div>
            </div>

            <div class="add-hol-field">
                <label for="description">Description</label>
                <input type="text" id="description" name="description" maxlength="255"
                       placeholder="e.g. National Day, Mid-Term Break..."
                       value="<?= cal_h($values['description']) ?>" required>
                <?php if (isset($errors['description'])): ?>
                    <small class="add-hol-error"><?= cal_h($errors['description']) ?></small>
                <?php endif; ?>
            </div>

            <label class="add-hol-check" for="is_tuition_day">
                <input type="checkbox" id="is_tuition_day" name="is_tuition_day" value="1"
                       <?= !empty($values['is_tuition_day']) ? 'checked' : '' ?>>
                <span>Tuition classes still run on this day</span>
            </label>

            <div class="add-hol-actions">
                <a href="index.php" class="add-hol-btn">Cancel</a>
                <button type="submit" class="add-hol-btn add-hol-btn-primary">Save Holiday</button>
            </div>
        </form>
    </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>