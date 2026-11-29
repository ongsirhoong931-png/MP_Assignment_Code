<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_post();

const MAX_FAILED_ATTEMPTS = 5;   // Lock after more than 5 wrong attempts (on the 6th wrong attempt)
const LOCKOUT_SECONDS     = 180; // 3 minutes

function fail_login_with_red_banner(string $message, ?int $lockedUntil = null): never
{
    $_SESSION['login_error_message'] = $message;

    if ($lockedUntil !== null && $lockedUntil > time()) {
        $_SESSION['login_locked_until'] = $lockedUntil;
    } else {
        unset($_SESSION['login_locked_until']);
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }

    go('auth/login.php');
}

function format_remaining_duration(int $seconds): string
{
    $seconds = max(1, $seconds);
    $minutes = intdiv($seconds, 60);
    $remSec  = $seconds % 60;

    if ($minutes > 0 && $remSec > 0) {
        return "{$minutes} minute(s) and {$remSec} second(s)";
    }
    if ($minutes > 0) {
        return "{$minutes} minute(s)";
    }
    return "{$remSec} second(s)";
}

$login     = trim($_POST['login'] ?? '');
$password  = (string)($_POST['password'] ?? '');
$ipAddress = (string)($_SERVER['REMOTE_ADDR'] ?? 'default');

if (!isset($_SESSION['login_throttle_by_ip']) || !is_array($_SESSION['login_throttle_by_ip'])) {
    $_SESSION['login_throttle_by_ip'] = [];
}

$now = time();

$record = $_SESSION['login_throttle_by_ip'][$ipAddress] ?? [
    'attempts'     => 0,
    'locked_until' => 0,
];

// If 3-minute lock has expired, reset so user can retry again
if (!empty($record['locked_until']) && $now >= (int) $record['locked_until']) {
    $record = [
        'attempts'     => 0,
        'locked_until' => 0,
    ];
    $_SESSION['login_throttle_by_ip'][$ipAddress] = $record;
    unset($_SESSION['login_locked_until']);
}

// Block login while locked out
if (!empty($record['locked_until']) && $now < (int) $record['locked_until']) {
    $lockedUntil = (int) $record['locked_until'];
    $remaining   = format_remaining_duration($lockedUntil - $now);
    fail_login_with_red_banner(
        "Too many failed login attempts. Account locked for 3 minutes. Please try again in {$remaining}.",
        $lockedUntil
    );
}

$stmt = $pdo->prepare(
    'SELECT *
     FROM user_accounts
     WHERE (username = ? OR email = ?)
       AND is_active = 1
     LIMIT 1'
);

$stmt->execute([$login, $login]);
$user = $stmt->fetch();

if (
    !$user ||
    !password_verify($password, $user['password_hash'])
) {
    $currentAttempts = (int) ($record['attempts'] ?? 0) + 1;
    $record['attempts'] = $currentAttempts;

    if ($currentAttempts > MAX_FAILED_ATTEMPTS) {
        $lockedUntil = $now + LOCKOUT_SECONDS;
        $record['locked_until'] = $lockedUntil;
        $_SESSION['login_throttle_by_ip'][$ipAddress] = $record;

        fail_login_with_red_banner(
            'Too many failed login attempts. Locked for 3 minutes. Please try again after 3 minutes.',
            $lockedUntil
        );
    }

    $_SESSION['login_throttle_by_ip'][$ipAddress] = $record;
    $attemptsLeft = (MAX_FAILED_ATTEMPTS + 1) - $currentAttempts;

    fail_login_with_red_banner(
        "Invalid username or password. ({$attemptsLeft} attempt(s) left before a 3-minute lock.)"
    );
}

// Clear failed login counter on successful login
unset(
    $_SESSION['login_throttle_by_ip'][$ipAddress],
    $_SESSION['login_error_message'],
    $_SESSION['login_locked_until']
);

session_regenerate_id(true);

$_SESSION['user_id'] = $user['user_id'];
$_SESSION['username'] = $user['username'];
$_SESSION['role'] = $user['role'];

go('index.php');