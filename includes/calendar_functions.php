<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/role_check.php';

if (!defined('CAL_DAY_TYPES')) {
    define('CAL_DAY_TYPES', [
        'Public Holiday',
        'School Holiday',
        'Replacement Day',
        'Special Event',
        'Exam Day',
    ]);
}

if (!defined('CAL_BLOCK_PAST_DATES')) {
    define('CAL_BLOCK_PAST_DATES', true); // set false if past holidays must be recorded
}

function cal_pdo(): PDO
{
    global $pdo;
    if (!($pdo instanceof PDO)) {
        throw new RuntimeException('Database connection ($pdo) is not initialized.');
    }
    return $pdo;
}

function cal_h(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function cal_require_login(): void
{
    if (!logged_in()) {
        $loginUrl = function_exists('url') ? url('auth/login.php') : '../auth/login.php';
        header('Location: ' . $loginUrl);
        exit;
    }
}

function cal_can_manage(): bool
{
    if (!logged_in()) {
        return false;
    }
    $role = strtolower(trim((string) (me()['role'] ?? '')));
    return $role === 'admin';
}

function cal_require_admin(): void
{
    cal_require_login();
    if (!cal_can_manage()) {
        cal_flash('error', 'Only admin accounts can perform this action.');
        header('Location: index.php');
        exit;
    }
}

function cal_csrf_token(): string
{
    if (function_exists('csrf')) {
        return (string) csrf();
    }
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function cal_csrf_check(?string $token): bool
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $expected = cal_csrf_token();
    return $token !== null && $token !== '' && hash_equals($expected, $token);
}

function cal_flash(string $type, string $message): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['cal_flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

function cal_flash_set(string $type, string $message): void
{
    cal_flash($type, $message);
}

function cal_flash_get(): ?array
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (!empty($_SESSION['cal_flash'])) {
        $flash = $_SESSION['cal_flash'];
        unset($_SESSION['cal_flash']);
        return $flash;
    }
    return null;
}

function cal_validate(array $input, int|string|null $ignoreId = null, ?string $originalDate = null): array
{
    $pdo = cal_pdo();

    $clean = [
        'date'           => trim((string) ($input['date'] ?? '')),
        'day_type'       => trim((string) ($input['day_type'] ?? '')),
        'description'    => trim((string) ($input['description'] ?? '')),
        'is_tuition_day' => !empty($input['is_tuition_day']) ? 1 : 0,
    ];

    $errors = [];

    if ($clean['date'] === '') {
        $errors['date'] = 'Please select a date.';
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $clean['date']) || !strtotime($clean['date'])) {
        $errors['date'] = 'Invalid date format.';
    } else {
        if ($ignoreId !== null) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM calendar_overrides WHERE `date` = ? AND override_id <> ?");
            $stmt->execute([$clean['date'], $ignoreId]);
        } else {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM calendar_overrides WHERE `date` = ?");
            $stmt->execute([$clean['date']]);
        }
        if ((int) $stmt->fetchColumn() > 0) {
            $errors['date'] = 'A holiday or calendar entry already exists for this date.';
        }
    }

    if ($clean['day_type'] === '' || !in_array($clean['day_type'], CAL_DAY_TYPES, true)) {
        $errors['day_type'] = 'Please select a valid day type.';
    }

    if ($clean['description'] === '') {
        $errors['description'] = 'Please enter a description.';
    } elseif (mb_strlen($clean['description']) > 255) {
        $errors['description'] = 'Description must be 255 characters or less.';
    }

     if ($clean['date'] === '') {
        $errors['date'] = 'Please select a date.';
    } else {
        $d = DateTime::createFromFormat('Y-m-d', $clean['date']);
        if (!$d || $d->format('Y-m-d') !== $clean['date']) {
            $errors['date'] = 'Invalid date format.';
        } elseif (CAL_BLOCK_PAST_DATES && $clean['date'] < date('Y-m-d') && $clean['date'] !== $originalDate) {
            $errors['date'] = 'Holiday date cannot be in the past.';
        } else {
            // existing duplicate check stays here, unchanged
        }
    }

    return [$errors, $clean];
}

function cal_find(int|string $id): ?array
{
    $pdo = cal_pdo();
    $stmt = $pdo->prepare("SELECT * FROM calendar_overrides WHERE override_id = ? LIMIT 1");
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function cal_create(array $data): int
{
    $pdo = cal_pdo();
    $stmt = $pdo->prepare("
        INSERT INTO calendar_overrides (`date`, day_type, description, is_tuition_day)
        VALUES (?, ?, ?, ?)
    ");
    $stmt->execute([
        $data['date'],
        $data['day_type'],
        $data['description'],
        !empty($data['is_tuition_day']) ? 1 : 0,
    ]);
    return (int) $pdo->lastInsertId();
}

function cal_update(int|string $id, array $data): bool
{
    $pdo = cal_pdo();
    $stmt = $pdo->prepare("
        UPDATE calendar_overrides
        SET `date` = ?, day_type = ?, description = ?, is_tuition_day = ?
        WHERE override_id = ?
    ");
    return $stmt->execute([
        $data['date'],
        $data['day_type'],
        $data['description'],
        !empty($data['is_tuition_day']) ? 1 : 0,
        $id,
    ]);
}

function cal_delete(int|string $id): bool
{
    $pdo = cal_pdo();
    $stmt = $pdo->prepare("DELETE FROM calendar_overrides WHERE override_id = ?");
    return $stmt->execute([$id]);
}

function cal_list(array $filters = []): array
{
    $pdo = cal_pdo();

    $sql = "SELECT * FROM calendar_overrides WHERE 1=1";
    $params = [];

    if (!empty($filters['year'])) {
        $sql .= " AND YEAR(`date`) = ?";
        $params[] = (int) $filters['year'];
    }

    if (!empty($filters['type'])) {
        $sql .= " AND day_type = ?";
        $params[] = (string) $filters['type'];
    }

    if (!empty($filters['q'])) {
        $sql .= " AND description LIKE ?";
        $params[] = '%' . $filters['q'] . '%';
    }

    $sql .= " ORDER BY `date` ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function cal_years(): array
{
    $pdo = cal_pdo();
    $rows = $pdo->query("
        SELECT DISTINCT YEAR(`date`) AS y
        FROM calendar_overrides
        ORDER BY y DESC
    ")->fetchAll(PDO::FETCH_COLUMN);

    $years = array_map('intval', array_filter($rows));
    $currentYear = (int) date('Y');
    if (!in_array($currentYear, $years, true)) {
        array_unshift($years, $currentYear);
    }
    return $years;
}

/* =====================================================================
 * SUCCESS / ERROR MESSAGE POPUP (added)
 * Works on any page that includes this file, no other page needs editing.
 * ===================================================================== */
function cal_toast_inject(string $buffer): string
{
    $flash = $GLOBALS['cal_pending_toast'] ?? null;
    if (!is_array($flash) || empty($flash['message'])) {
        return $buffer;
    }

    $isError = (($flash['type'] ?? '') === 'error');
    $bg      = $isError ? '#dc2626' : '#16a34a';
    $icon    = $isError ? '&#10006;' : '&#10004;';
    $safe    = htmlspecialchars((string) $flash['message'], ENT_QUOTES, 'UTF-8');

    $html = '<style>
#cal-toast{position:fixed;top:20px;right:20px;z-index:99999;max-width:360px;
padding:14px 18px;border-radius:10px;background:' . $bg . ';color:#fff;font-size:0.95rem;
font-weight:600;box-shadow:0 10px 25px rgba(0,0,0,.3);opacity:1;transition:opacity .5s,transform .5s;}
#cal-toast.cal-toast-hide{opacity:0;transform:translateY(-10px);}
</style>
<div id="cal-toast" role="alert">' . $icon . ' ' . $safe . '</div>
<script>
setTimeout(function(){var t=document.getElementById("cal-toast");if(t){t.classList.add("cal-toast-hide");setTimeout(function(){t.remove();},600);}},4000);
</script>';

    $pos = strripos($buffer, '</body>');
    if ($pos === false) {
        return $buffer . $html;
    }
    return substr($buffer, 0, $pos) . $html . substr($buffer, $pos);
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (!empty($_SESSION['cal_flash']) && is_array($_SESSION['cal_flash'])) {
        $GLOBALS['cal_pending_toast'] = $_SESSION['cal_flash'];
        unset($_SESSION['cal_flash']);
        ob_start('cal_toast_inject');
    }
}