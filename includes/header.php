
<?php
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/site_language.php';

$role = logged_in() ? (string) me()['role'] : '';

// Determine profile link based on user role
$profileUrl = '#';
if ($role === 'admin') {
    $profileUrl = url('admin/profile.php');
} elseif ($role === 'staff') {
    $profileUrl = url('tutor/profile.php');
} elseif ($role === 'student') {
    $studentId = '';
    if (function_exists('am_student_id') && isset($pdo)) {
        $studentId = (string) am_student_id($pdo);
    }
    if ($studentId === '' && isset(me()['student_id'])) {
        $studentId = (string) me()['student_id'];
    }
    if ($studentId === '' && isset($pdo)) {
        $userId = me()['user_id'] ?? me()['id'] ?? '';
        if ($userId !== '') {
            $stmt = $pdo->prepare("SELECT student_id FROM user_accounts WHERE user_id = ? LIMIT 1");
            $stmt->execute([$userId]);
            $studentId = (string) ($stmt->fetchColumn() ?: '');
        }
    }
    $profileUrl = url('student_management/view_student.php?id=' . urlencode($studentId));
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>
        <?= h($pageTitle ?? APP_NAME) ?>
        - <?= h(APP_NAME) ?>
    </title>

        <link rel="icon" type="image/svg+xml"
          href="<?= h(url('assets/images/favicon.svg')) ?>">

    <link rel="stylesheet"
          href="<?= h(url('assets/css/style.css')) ?>">

    <link rel="stylesheet"
          href="<?= h(url('assets/css/responsive.css')) ?>">
          <?php if (!empty($extraStylesheet)): ?>
    <link rel="stylesheet" href="<?= h($extraStylesheet) ?>">
<?php endif; ?>

    <!-- Academic Calendar CSS -->
    <link rel="stylesheet"
          href="<?= h(url('assets/css/calendar.css')) ?>?v=4">

</head>

<body>

<?php require __DIR__ . '/navbar.php'; ?>

<?php require __DIR__ . '/floating_nav.php'; ?>

<main class="container app-content">

<?php
if (function_exists('show_notice')) {
    show_notice();
}
?>
