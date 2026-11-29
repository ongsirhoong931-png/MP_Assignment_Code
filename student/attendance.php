<?php
require_once __DIR__ . '/../includes/attendance_functions.php';

if (!logged_in()) {
    $_SESSION['after_login_redirect'] =
        $_SERVER['REQUEST_URI'] ?? url('student/attendance.php');

    att_redirect('auth/login.php');
}

att_require_role('student');

$pageTitle = 'Mark Attendance';

require __DIR__ . '/../includes/header.php';
?>

<link rel="stylesheet"
      href="<?= h(url('assets/css/attendance.css')) ?>">

<div class="att-page att-student">

    <p class="att-kicker">EDUVEX ACADEMY</p>

    <h1>Mark Attendance</h1>

    <p>
        Enter your teacher's six-digit code to mark your attendance.
    </p>

    <?php att_flash(); ?>

    <div class="att-card">

        <h2>Enter Attendance Code</h2>

        <form method="post"
              action="<?= h(url('student/submit_attendance.php')) ?>">

            <input type="hidden"
                   name="csrf"
                   value="<?= h(att_csrf()) ?>">

            <input type="hidden"
                   name="method"
                   value="code">

            <label for="attendance_code">
                6-Digit Attendance Code
            </label>

            <input
                type="text"
                id="attendance_code"
                name="attendance_code"
                inputmode="numeric"
                pattern="[0-9]{6}"
                maxlength="6"
                placeholder="000000"
                autocomplete="off"
                required
                style="margin-bottom: 16px;">

            <button type="submit">
                Submit Attendance
            </button>

        </form>

    </div>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>