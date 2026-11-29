<?php
require_once __DIR__ . '/functions.php';

$role = logged_in() ? (string) (me()['role'] ?? '') : '';
?>

<aside class="sidebar">

    <?php if ($role === 'student'): ?>
        <a href="<?= h(url('class_management/timetable.php')) ?>">
            Timetable Management
        </a>
    <?php else: ?>
        <a href="<?= h(url('student_management/index.php')) ?>">
            Students
        </a>

        <?php if ($role === 'admin'): ?>
            <a href="<?= h(url('admin_management/index.php')) ?>">
                Admin Management
            </a>
            <a href="<?= h(url('tutor_management/index.php')) ?>">
                Tutor Management
            </a>
            <!-- Account Approvals formatted to match your exact CSS structure -->
            <a href="<?= h(url('admin/approve_accounts.php')) ?>">
                Account Approvals
            </a>
        <?php endif; ?>

        <a href="<?= h(url('class_management/index.php')) ?>">
            Classes
        </a>

        <a href="<?= h(url('class_management/subjects.php')) ?>">
            Subjects
        </a>

        <a href="<?= h(url('class_management/timetable.php')) ?>">
            Timetable
        </a>
    <?php endif; ?>

    <a href="<?= h(url('calender/index.php')) ?>">
        Holiday List
    </a>

</aside>