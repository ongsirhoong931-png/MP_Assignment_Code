<?php
require_once __DIR__ . '/../includes/attendance_functions.php';
require_once __DIR__ . '/../includes/attendance_module.php';

att_require_role('student');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

att_check_csrf();

// Retrieve and validate the student_id string (e.g. STU002) for this user account
$studentId = trim((string) (att_student_id() ?? ''));
if ($studentId === '') {
    $stmtAcc = $pdo->prepare("SELECT student_id FROM user_accounts WHERE user_id = ? LIMIT 1");
    $stmtAcc->execute([att_user_id()]);
    $studentId = trim((string) ($stmtAcc->fetchColumn() ?: ''));
}

$rawCode = $_POST['attendance_code'] ?? '';
$code = is_string($rawCode) ? trim($rawCode) : '';

try {
    if ($studentId === '' || !preg_match('/^[A-Za-z0-9_-]{1,12}$/', $studentId)) {
        throw new RuntimeException(
            'Unable to verify your Student ID. Please log in again or contact support.'
        );
    }

    if ($code === '') {
        throw new RuntimeException(
            'Please enter the 6-digit attendance code.'
        );
    }

    if (!preg_match('/^[0-9]{6}$/D', $code)) {
        throw new RuntimeException(
            'Attendance code must be 6 digits only (numbers 0-9).'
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
            'Too many attendance attempts. Please wait 15 minutes and try again.'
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
            'Invalid or expired attendance code, or the session is not currently open.'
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
            'You are not enrolled in class "' . $session['class_id'] . '".'
        );
    }

    if (!att_within_window($session)) {
        throw new RuntimeException(
            'Attendance submission window has closed for this session.'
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
        'Attendance marked as Present for class "' . $classId . '" (' . $date . ').',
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
            : 'Unable to mark attendance due to a database error.',
        'error'
    );
}

att_redirect('student/attendance.php');