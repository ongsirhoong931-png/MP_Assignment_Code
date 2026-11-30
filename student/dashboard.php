<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/role_check.php';

allow_roles('student');

$pageTitle = 'Student Dashboard';
$extraCss = ['assets/css/student-dashboard.css'];

$user = function_exists('me') ? (me() ?? []) : [];
$username = (string) ($user['username'] ?? ($_SESSION['username'] ?? 'Student'));
$userId   = $user['user_id'] ?? $user['id'] ?? ($_SESSION['user_id'] ?? null);

// Resolve student_id
$studentId = (string) ($user['student_id'] ?? '');
if ($studentId === '' && $userId !== null && $userId !== '') {
    try {
        $st = $pdo->prepare('SELECT student_id FROM user_accounts WHERE user_id = ? LIMIT 1');
        $st->execute([$userId]);
        $studentId = (string) ($st->fetchColumn() ?: '');
    } catch (Throwable $e) {
        error_log('Dashboard student_id lookup error: ' . $e->getMessage());
    }
}

$studentInfo = [
    'student_name'  => $username,
    'student_class' => '',
];

$enrolledClasses = [];
$attendanceStats = ['total' => 0, 'present_like' => 0, 'rate' => null];
$recentMaterials = [];
$announcements   = [];
$upcomingDays    = [];
$todaySchedule   = [];

try {
    if ($studentId !== '') {
        $stInfo = $pdo->prepare('SELECT * FROM students WHERE student_id = ? LIMIT 1');
        $stInfo->execute([$studentId]);
        if ($row = $stInfo->fetch(PDO::FETCH_ASSOC)) {
            $studentInfo = array_merge($studentInfo, $row);
        }

        // Enrolled classes
        $stEnrol = $pdo->prepare('
            SELECT c.class_id, c.grade_level, c.section, c.academic_year
            FROM student_enrolments se
            INNER JOIN classes c ON c.class_id = se.class_id
            WHERE se.student_id = ?
            ORDER BY c.grade_level ASC, c.section ASC
        ');
        $stEnrol->execute([$studentId]);
        $enrolledClasses = $stEnrol->fetchAll(PDO::FETCH_ASSOC);
    }

    $classIds = array_values(array_filter(array_map(
        static fn(array $c): string => (string) ($c['class_id'] ?? ''),
        $enrolledClasses
    )));
    if (empty($classIds) && !empty($studentInfo['student_class'])) {
        $classIds = [(string) $studentInfo['student_class']];
    }

    // Attendance summary
    if ($studentId !== '') {
        try {
            $stAtt = $pdo->prepare("
                SELECT
                    COUNT(*) AS total_cnt,
                    SUM(CASE WHEN LOWER(status) IN ('present', 'late', 'excused') THEN 1 ELSE 0 END) AS ok_cnt
                FROM attendance_records
                WHERE student_id = ?
            ");
            $stAtt->execute([$studentId]);
            $attRow = $stAtt->fetch(PDO::FETCH_ASSOC);
            $total = (int) ($attRow['total_cnt'] ?? 0);
            $ok    = (int) ($attRow['ok_cnt'] ?? 0);
            $attendanceStats = [
                'total'        => $total,
                'present_like' => $ok,
                'rate'         => $total > 0 ? round(($ok / $total) * 100) : null,
            ];
        } catch (Throwable $e) {
            try {
                $stAtt2 = $pdo->prepare("
                    SELECT
                        COUNT(*) AS total_cnt,
                        SUM(CASE WHEN LOWER(status) IN ('present', 'late', 'excused') THEN 1 ELSE 0 END) AS ok_cnt
                    FROM attendance
                    WHERE student_id = ?
                ");
                $stAtt2->execute([$studentId]);
                $attRow2 = $stAtt2->fetch(PDO::FETCH_ASSOC);
                $total = (int) ($attRow2['total_cnt'] ?? 0);
                $ok    = (int) ($attRow2['ok_cnt'] ?? 0);
                $attendanceStats = [
                    'total'        => $total,
                    'present_like' => $ok,
                    'rate'         => $total > 0 ? round(($ok / $total) * 100) : null,
                ];
            } catch (Throwable $ignored) {
            }
        }
    }

    // Published study materials for enrolled classes
    if (!empty($classIds)) {
        $placeholders = implode(',', array_fill(0, count($classIds), '?'));
        $stMat = $pdo->prepare("
            SELECT m.material_id, m.title, m.content_type, m.class_id, m.release_date, s.subject_name
            FROM study_materials m
            LEFT JOIN subjects s ON s.subject_id = m.subject_id
            WHERE m.is_published = 1
              AND m.class_id IN ($placeholders)
            ORDER BY m.release_date DESC, m.material_id DESC
            LIMIT 5
        ");
        $stMat->execute($classIds);
        $recentMaterials = $stMat->fetchAll(PDO::FETCH_ASSOC);

        // Today's timetable
        $todayName = date('l');
        $paramsSched = array_merge([$todayName], $classIds);
        $stSched = $pdo->prepare("
            SELECT t.schedule_id, t.class_id, t.day_of_week, t.start_time, t.end_time, t.room_number, s.subject_name
            FROM timetable_schedules t
            LEFT JOIN subjects s ON s.subject_id = t.subject_id
            WHERE t.day_of_week = ?
              AND t.class_id IN ($placeholders)
            ORDER BY t.start_time ASC
        ");
        $stSched->execute($paramsSched);
        $todaySchedule = $stSched->fetchAll(PDO::FETCH_ASSOC);
    }

    // Announcements for all or students
    $stAnn = $pdo->query("
        SELECT announcement_id, title, body, audience, published_at
        FROM announcements
        WHERE audience IN ('all', 'student')
          AND (expires_at IS NULL OR expires_at >= NOW())
        ORDER BY published_at DESC
        LIMIT 4
    ");
    $announcements = $stAnn->fetchAll(PDO::FETCH_ASSOC);

    // Upcoming calendar overrides (if table exists)
    try {
        $stCal = $pdo->query("
            SELECT `date`, day_type, description
            FROM calendar_overrides
            WHERE `date` >= CURDATE()
            ORDER BY `date` ASC
            LIMIT 3
        ");
        $upcomingDays = $stCal->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $ignored) {
    }
} catch (Throwable $e) {
    error_log('Student Dashboard Error: ' . $e->getMessage());
}

$displayName = trim((string) ($studentInfo['student_name'] ?? '')) ?: $username;

require __DIR__ . '/../includes/header.php';
?>

<link rel="stylesheet" href="<?= h(url('assets/css/student-dashboard.css')) ?>">

<div class="sd-wrap">

    <!-- Hero Greeting & Quick Actions -->
    <section class="sd-hero">
        <div>
            <h1>Welcome back, <?= h($displayName) ?></h1>
            <p class="sd-sub">
                <?= h(date('l, d F Y')) ?> — Track your attendance, classes, and study resources in one place.
            </p>
            <div class="sd-badges">
                <?php if ($studentId !== ''): ?>
                    <span class="sd-pill">ID: <?= h($studentId) ?></span>
                <?php endif; ?>
                <?php if (!empty($enrolledClasses)): ?>
                    <?php foreach ($enrolledClasses as $cls): ?>
                        <span class="sd-pill">
                            <?= h(trim(($cls['class_id'] ?? '') . ' · ' . ($cls['grade_level'] ?? '') . ' ' . ($cls['section'] ?? ''))) ?>
                        </span>
                    <?php endforeach; ?>
                <?php elseif (!empty($studentInfo['student_class'])): ?>
                    <span class="sd-pill">Class: <?= h($studentInfo['student_class']) ?></span>
                <?php endif; ?>
            </div>
        </div>

        <div class="sd-actions">
            <a class="sd-btn sd-btn-primary" href="<?= h(url('student/attendance.php')) ?>">
                ✓ Mark Attendance
            </a>
            <a class="sd-btn sd-btn-ghost" href="<?= h(url('materials/index.php')) ?>">
                📚 Study Materials
            </a>
            <a class="sd-btn sd-btn-ghost" href="<?= h(url('leave/index.php')) ?>">
                ✉️ Apply Leave
            </a>
        </div>
    </section>

    <!-- Key Metrics -->
    <section class="sd-stats">
        <div class="sd-stat-card">
            <div class="sd-stat-label">Attendance Rate</div>
            <div class="sd-stat-value">
                <?= $attendanceStats['rate'] !== null ? h($attendanceStats['rate'] . '%') : '—' ?>
            </div>
            <div class="sd-stat-meta">
                <?= $attendanceStats['total'] > 0
                    ? h($attendanceStats['present_like'] . ' of ' . $attendanceStats['total'] . ' sessions recorded')
                    : 'No attendance records yet' ?>
            </div>
        </div>

        <div class="sd-stat-card">
            <div class="sd-stat-label">Enrolled Classes</div>
            <div class="sd-stat-value"><?= count($classIds) ?></div>
            <div class="sd-stat-meta">Active academic classes</div>
        </div>

        <div class="sd-stat-card">
            <div class="sd-stat-label">Recent Study Materials</div>
            <div class="sd-stat-value"><?= count($recentMaterials) ?></div>
            <div class="sd-stat-meta">Published for your classes</div>
        </div>

        <div class="sd-stat-card">
            <div class="sd-stat-label">Announcements</div>
            <div class="sd-stat-value"><?= count($announcements) ?></div>
            <div class="sd-stat-meta">Latest campus & class updates</div>
        </div>
    </section>

    <!-- Main 2-Column Content -->
    <div class="sd-grid-2">

        <!-- Today's Schedule -->
        <section class="sd-card">
            <div class="sd-card-head">
                <h2>Today's Classes (<?= h(date('D')) ?>)</h2>
                <a class="sd-link" href="<?= h(url('timetable/index.php')) ?>">Full Timetable →</a>
            </div>

            <?php if (empty($todaySchedule)): ?>
                <div class="sd-empty">No scheduled classes for today.</div>
            <?php else: ?>
                <ul class="sd-list">
                    <?php foreach ($todaySchedule as $sch): ?>
                        <li class="sd-item">
                            <div>
                                <div class="sd-item-title"><?= h($sch['subject_name'] ?? $sch['class_id']) ?></div>
                                <div class="sd-item-sub">
                                    Class <?= h($sch['class_id']) ?>
                                    <?php if (!empty($sch['room_number'])): ?>
                                        · Room <?= h($sch['room_number']) ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <span class="sd-tag">
                                <?= h(substr((string) $sch['start_time'], 0, 5) . ' – ' . substr((string) $sch['end_time'], 0, 5)) ?>
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>

        <!-- Latest Study Materials -->
        <section class="sd-card">
            <div class="sd-card-head">
                <h2>Latest Study Materials</h2>
                <a class="sd-link" href="<?= h(url('materials/index.php')) ?>">View All →</a>
            </div>

            <?php if (empty($recentMaterials)): ?>
                <div class="sd-empty">No published materials for your enrolled classes yet.</div>
            <?php else: ?>
                <ul class="sd-list">
                    <?php foreach ($recentMaterials as $mat): ?>
                        <li class="sd-item">
                            <div>
                                <div class="sd-item-title">
                                    <a class="sd-item-link"
                                       href="<?= h(url('materials/view_material.php?id=' . urlencode((string) $mat['material_id']))) ?>">
                                        <?= h($mat['title']) ?>
                                    </a>
                                </div>
                                <div class="sd-item-sub">
                                    <?= h($mat['subject_name'] ?? 'General') ?> · <?= h($mat['class_id']) ?>
                                </div>
                            </div>
                            <span class="sd-tag"><?= h($mat['content_type'] ?? 'Material') ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>

        <!-- Announcements -->
        <section class="sd-card">
            <div class="sd-card-head">
                <h2>Announcements</h2>
            </div>

            <?php if (empty($announcements)): ?>
                <div class="sd-empty">No announcements posted right now.</div>
            <?php else: ?>
                <ul class="sd-list">
                    <?php foreach ($announcements as $ann): ?>
                        <li class="sd-item">
                            <div>
                                <div class="sd-item-title"><?= h($ann['title']) ?></div>
                                <div class="sd-item-sub"><?= h(mb_strimwidth((string) ($ann['body'] ?? ''), 0, 120, '...')) ?></div>
                            </div>
                            <span class="sd-tag">
                                <?= h(!empty($ann['published_at']) ? date('d M', strtotime((string) $ann['published_at'])) : 'Notice') ?>
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>

        <!-- Upcoming Calendar / Holidays -->
        <section class="sd-card">
            <div class="sd-card-head">
                <h2>Upcoming Calendar</h2>
                <a class="sd-link" href="<?= h(url('calender/index.php')) ?>">Open Calendar →</a>
            </div>

            <?php if (empty($upcomingDays)): ?>
                <div class="sd-empty">No upcoming special calendar dates.</div>
            <?php else: ?>
                <ul class="sd-list">
                    <?php foreach ($upcomingDays as $day): ?>
                        <li class="sd-item">
                            <div>
                                <div class="sd-item-title"><?= h($day['description']) ?></div>
                                <div class="sd-item-sub"><?= h($day['day_type']) ?></div>
                            </div>
                            <span class="sd-tag">
                                <?= h(date('d M Y', strtotime((string) $day['date']))) ?>
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>

    </div>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>