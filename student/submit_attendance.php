<?php
require_once __DIR__ . '/../includes/attendance_functions.php';
require_once __DIR__ . '/../includes/attendance_module.php';

att_require_role('student');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

att_check_csrf();

// Retrieve the correct student_id string (e.g. STU002) for this user account
$studentId = att_student_id();
if (empty($studentId)) {
    $stmtAcc = $pdo->prepare("SELECT student_id FROM user_accounts WHERE user_id = ? LIMIT 1");
    $stmtAcc->execute([att_user_id()]);
    $studentId = (string) ($stmtAcc->fetchColumn() ?: '');
}

$code = $_POST['attendance_code'] ?? '';

try {

    if (!is_string($code) ||
        !preg_match('/^[0-9]{6}$/D', $code)) {
        throw new RuntimeException(
            'Please enter a valid six-digit code.'
        );
    }

    // Allow no more than 5 code attempts per 15 minutes.
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM attendance_attempts
        WHERE student_id = ?
          AND attempted_at >= DATE_SUB(
              NOW(), INTERVAL 15 MINUTE
          )
    ");
    $stmt->execute([$studentId]);

    if ((int) $stmt->fetchColumn() >= 5) {
        throw new RuntimeException(
            'Too many attempts. Please try again later.'
        );
    }

    // Find the open session matching the 6-digit attendance code
    $stmt = $pdo->prepare("
        SELECT s.session_id, s.status, l.starts_at, l.ends_at, l.class_id, l.lesson_date, l.schedule_id, s.generated_by_staff_id
        FROM attendance_sessions s
        JOIN attendance_lessons l
            ON l.lesson_id = s.lesson_id
        WHERE s.attendance_code = ? AND s.status = 'open'
        LIMIT 1
    ");
    $stmt->execute([$code]);
    $session = $stmt->fetch(PDO::FETCH_ASSOC);

    // Record the attempt
    $attLogStmt = $pdo->prepare("
        INSERT INTO attendance_attempts (student_id, session_id, attendance_method)
        VALUES (?, ?, 'code')
    ");
    $attLogStmt->execute([$studentId, $session ? $session['session_id'] : null]);

    if (!$session) {
        throw new RuntimeException(
            'Incorrect attendance code or session is not open.'
        );
    }

    $sessionId = (int) $session['session_id'];

    // Verify that the student is enrolled in the class.
    $studentSessionCheck = att_student_session(
        $pdo,
        $sessionId,
        $studentId
    );

    if (!$studentSessionCheck) {
        throw new RuntimeException(
            'You are not enrolled in this class.'
        );
    }

    if (!att_within_window($session)) {
        throw new RuntimeException(
            'Attendance submission window has expired.'
        );
    }

    $pdo->beginTransaction();

    // 1. Insert or update attendance_submissions safely using ON DUPLICATE KEY
    $stmt = $pdo->prepare("
        INSERT INTO attendance_submissions
            (session_id, student_id, attendance_status, attendance_method)
        VALUES (?, ?, 'Present', 'code')
        ON DUPLICATE KEY UPDATE attendance_status = 'Present', attendance_method = 'code'
    ");
    $stmt->execute([$sessionId, $studentId]);

    // 2. Synchronize and Upsert directly into attendance_records as 'Present'
    $classId = $session['class_id'];
    $date = date('Y-m-d', strtotime($session['lesson_date'] ?? $session['starts_at']));
    $scheduleId = $session['schedule_id'] ?? null;
    $staffId = $session['generated_by_staff_id'] ?? null;

    am_upsert(
        $pdo,
        $studentId,
        $classId,
        $date,
        'Present',
        $scheduleId,
        $staffId
    );

    $pdo->commit();

    att_message(
        'Attendance marked successfully!',
        'success'
    );

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Attendance submission: ' . $e->getMessage());

    att_message(
        $e instanceof RuntimeException
            ? $e->getMessage()
            : 'Unable to mark attendance.',
        'error'
    );
}

att_redirect('student/attendance.php');