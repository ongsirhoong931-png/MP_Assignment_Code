<?php
// ==========================================
// EDUVEX ACADEMY - LOGIN PAGE
// ==========================================

// Load existing functions first
require_once __DIR__ . '/../includes/functions.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect users who are already logged in
if (logged_in()) {

    $role = (string) (me()['role'] ?? '');

    // Handle attendance QR redirect
    if (
        $role === 'student' &&
        !empty($_SESSION['after_login_redirect'])
    ) {

        $destination = $_SESSION['after_login_redirect'];

        unset($_SESSION['after_login_redirect']);

        // Validate destination
        $path = parse_url($destination, PHP_URL_PATH);
        $allowedPath = parse_url(
            url('student/attendance.php'),
            PHP_URL_PATH
        );

        if (
            is_string($destination) &&
            is_string($path) &&
            $path === $allowedPath &&
            !str_starts_with($destination, '//') &&
            !preg_match('/[\r\n\\\\]/', $destination) &&
            parse_url($destination, PHP_URL_SCHEME) === null &&
            parse_url($destination, PHP_URL_HOST) === null
        ) {
            header('Location: ' . $destination);
            exit;
        }
    }

    // Default dashboard redirect
    $dashboard = match ($role) {
        'admin'   => 'admin/dashboard.php',
        'staff'   => 'tutor/dashboard.php',
        'student' => 'student/dashboard.php',
        default   => 'index.php'
    };

    go($dashboard);
}

$loginError = '';
if (!empty($_SESSION['login_error_message'])) {
    $loginError = (string) $_SESSION['login_error_message'];
    unset($_SESSION['login_error_message']);
}

$lockedUntil = (int) ($_SESSION['login_locked_until'] ?? 0);
$now = time();
if ($lockedUntil > 0 && $now >= $lockedUntil) {
    $lockedUntil = 0;
    unset($_SESSION['login_locked_until']);
}

// ==========================================
// PAGE SETTINGS
// ==========================================

$pageTitle = 'Login';

// Load header
require __DIR__ . '/../includes/header.php';
?>

<?php if ($loginError !== '' || $lockedUntil > $now): ?>
    <div
        id="login-error-banner"
        role="alert"
        style="
            background: rgba(220, 38, 38, 0.16);
            border: 1px solid rgba(248, 113, 113, 0.65);
            color: #fca5a5;
            padding: 14px 18px;
            border-radius: 10px;
            margin-bottom: 18px;
            font-weight: 500;
        "
    >
        <span id="login-error-text"><?= h($loginError) ?></span>
        <?php if ($lockedUntil > $now): ?>
            <div style="margin-top: 6px; font-size: 14px; color: #fecaca;">
                Time remaining to unlock: <strong id="lock-countdown">--:--</strong>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<!-- ========================================
     LOGIN FORM
========================================= -->

<section class="panel narrow">

    <h1>Login</h1>

    <p>
        Welcome to EDUVEX Academy.
        Please sign in to continue.
    </p>

    <form
        method="post"
        action="<?= h(url('auth/login_process.php')) ?>"
    >

        <!-- CSRF Protection -->
        <input
            type="hidden"
            name="csrf"
            value="<?= h(csrf()) ?>"
        >

        <!-- Username / Email -->
        <label for="login">

            Username or Email

            <input
                type="text"
                id="login"
                name="login"
                required
                autocomplete="username"
                placeholder="Enter username or email"
            >

        </label>

        <!-- Password -->
        <label for="password">

            Password

            <input
                type="password"
                id="password"
                name="password"
                required
                autocomplete="current-password"
                placeholder="Enter password"
            >

        </label>

        <!-- Login Button -->
        <button type="submit">
            Sign In
        </button>

    </form>

    <!-- Additional Authentication Links (Swapped Order) -->
    <div style="margin-top: 15px; display: flex; justify-content: space-between; align-items: center;">
        <p style="margin: 0;">
            <a href="<?= h(url('auth/register.php')) ?>">
                Register Account
            </a>
        </p>
        <p style="margin: 0;">
            <a href="<?= h(url('auth/forgot_password.php')) ?>">
                Forgot Password?
            </a>
        </p>
    </div>

</section>

<?php if ($lockedUntil > $now): ?>
<script>
(function () {
    const lockedUntilMs = <?= $lockedUntil * 1000 ?>;
    const countdownEl = document.getElementById('lock-countdown');
    const errorTextEl = document.getElementById('login-error-text');

    function updateCountdown() {
        const remainingSec = Math.max(0, Math.ceil((lockedUntilMs - Date.now()) / 1000));
        const mins = String(Math.floor(remainingSec / 60)).padStart(2, '0');
        const secs = String(remainingSec % 60).padStart(2, '0');

        if (countdownEl) {
            countdownEl.textContent = `${mins}:${secs}`;
        }

        if (remainingSec <= 0) {
            clearInterval(timer);
            if (countdownEl && countdownEl.parentElement) {
                countdownEl.parentElement.textContent = 'Lockout expired. You can try signing in again now.';
            }
            if (errorTextEl) {
                errorTextEl.textContent = 'Account unlocked. Please enter your credentials to retry.';
            }
        }
    }

    updateCountdown();
    const timer = setInterval(updateCountdown, 1000);
})();
</script>
<?php endif; ?>

<?php
// Load footer
require __DIR__ . '/../includes/footer.php';
?>