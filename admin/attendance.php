<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/role_check.php';
require_once __DIR__ . '/../includes/attendance_module.php';

allow_roles('admin');

$pageTitle = 'Admin Attendance Overview';

$selectedClassId = trim($_GET['class_id'] ?? '');
$selectedScheduleId = trim($_GET['schedule_id'] ?? '');
$searchQuery = trim($_GET['q'] ?? '');

// 1. Fetch all classes for the searchable class list
$classes = $pdo->query("
    SELECT class_id, grade_level, section, academic_year 
    FROM classes 
    ORDER BY academic_year DESC, grade_level, section
")->fetchAll(PDO::FETCH_ASSOC);

// 2. Fetch timetable slots for the selected class
$timetables = [];
if ($selectedClassId !== '') {
    $stmtTt = $pdo->prepare("
        SELECT ts.schedule_id, ts.day_of_week, ts.start_time, ts.end_time, 
               sub.subject_name, st.staff_name
        FROM timetable_schedules ts
        LEFT JOIN subjects sub ON sub.subject_id = ts.subject_id
        LEFT JOIN staff st ON st.staff_id = ts.assigned_staff_id
        WHERE ts.class_id = ?
        ORDER BY FIELD(ts.day_of_week, 'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'), ts.start_time
    ");
    $stmtTt->execute([$selectedClassId]);
    $timetables = $stmtTt->fetchAll(PDO::FETCH_ASSOC);
}

// 3. Fetch student attendance overview & percentages only when BOTH class and timetable are selected
$overviewRows = [];
if ($selectedClassId !== '' && $selectedScheduleId !== '') {
    $searchSql = '';
    $execParams = [
        $selectedClassId,
        $selectedScheduleId,
        $selectedScheduleId,
        $selectedScheduleId,
        $selectedClassId,
        $selectedClassId
    ];

    if ($searchQuery !== '') {
        $searchSql = " AND (s.student_name LIKE ? OR s.student_id LIKE ? OR latest.status LIKE ?)";
        $like = '%' . $searchQuery . '%';
        array_push($execParams, $like, $like, $like);
    }

    $sql = "
        SELECT 
            s.student_id,
            s.student_name,
            c.grade_level,
            c.section,
            latest.date AS latest_date,
            latest.status AS latest_status,
            COALESCE(stats.present_cnt, 0) AS present_cnt,
            COALESCE(stats.late_cnt, 0) AS late_cnt,
            COALESCE(stats.absent_cnt, 0) AS absent_cnt,
            COALESCE(stats.excused_cnt, 0) AS excused_cnt
        FROM students s
        JOIN classes c ON c.class_id = ?
        LEFT JOIN (
            SELECT ar1.student_id, ar1.date, ar1.status
            FROM attendance_records ar1
            INNER JOIN (
                SELECT student_id, MAX(date) AS max_date
                FROM attendance_records
                WHERE schedule_id = ?
                GROUP BY student_id
            ) ar2 ON ar1.student_id = ar2.student_id AND ar1.date = ar2.max_date
            WHERE ar1.schedule_id = ?
        ) latest ON latest.student_id = s.student_id
        LEFT JOIN (
            SELECT 
                student_id,
                SUM(status = 'Present') AS present_cnt,
                SUM(status = 'Late') AS late_cnt,
                SUM(status = 'Absent') AS absent_cnt,
                SUM(status = 'Excused') AS excused_cnt
            FROM attendance_records
            WHERE schedule_id = ?
            GROUP BY student_id
        ) stats ON stats.student_id = s.student_id
        WHERE (
            s.student_id IN (SELECT student_id FROM student_enrolments WHERE class_id = ?)
            OR s.student_class = ?
        )
        $searchSql
        ORDER BY s.student_name ASC
    ";

    $stmtOverview = $pdo->prepare($sql);
    $stmtOverview->execute($execParams);
    $overviewRows = $stmtOverview->fetchAll(PDO::FETCH_ASSOC);
}

require __DIR__ . '/../includes/header.php';
?>

<link rel="stylesheet" href="<?= h(url('assets/css/attendance_module.css')) ?>">

<div style="max-width: 1100px; margin: 0 auto;">
    <div style="margin-bottom: 24px;">
        <h1 style="margin: 0;">Admin Attendance Overview</h1>
        <p style="margin: 4px 0 0 0; color: var(--muted, #aaa);">
            Search and select a class and timetable schedule to monitor student attendance status and percentages.
        </p>
    </div>

    <!-- Searchable Filter Panel -->
    <section class="panel" style="padding: 20px; margin-bottom: 24px;">
        <form method="get" id="filterForm" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 16px; align-items: end;">
            
            <!-- Step 1: Searchable Class Input -->
            <label style="margin: 0; font-size: 13px;">
                1. Search & Select Class
                <input type="text" id="classSearchInput" list="classList" placeholder="Type to search class..." value="<?= h($selectedClassId) ?>" style="height: 42px; width: 100%; box-sizing: border-box; margin-top: 6px;" autocomplete="off">
                <input type="hidden" name="class_id" id="classIdHidden" value="<?= h($selectedClassId) ?>">
                <datalist id="classList">
                    <?php foreach ($classes as $c): ?>
                        <?php $label = $c['class_id'] . ' - ' . $c['grade_level'] . ' ' . $c['section'] . ' (' . $c['academic_year'] . ')'; ?>
                        <option value="<?= h($c['class_id']) ?>" data-label="<?= h($label) ?>"><?= h($label) ?></option>
                    <?php endforeach; ?>
                </datalist>
            </label>

            <!-- Step 2: Searchable Timetable Input -->
            <label style="margin: 0; font-size: 13px;">
                2. Search & Select Timetable
                <input type="text" id="ttSearchInput" list="ttList" placeholder="<?= $selectedClassId === '' ? 'Select class first...' : 'Type to search timetable...' ?>" value="<?= h($selectedScheduleId) ?>" <?= $selectedClassId === '' ? 'disabled' : '' ?> style="height: 42px; width: 100%; box-sizing: border-box; margin-top: 6px;" autocomplete="off">
                <input type="hidden" name="schedule_id" id="ttIdHidden" value="<?= h($selectedScheduleId) ?>">
                <datalist id="ttList">
                    <?php foreach ($timetables as $tt): ?>
                        <?php $ttLabel = $tt['day_of_week'] . ' (' . substr($tt['start_time'], 0, 5) . ' - ' . substr($tt['end_time'], 0, 5) . ') - ' . ($tt['subject_name'] ?? 'Subject'); ?>
                        <option value="<?= h($tt['schedule_id']) ?>" data-label="<?= h($ttLabel) ?>"><?= h($ttLabel) ?></option>
                    <?php endforeach; ?>
                </datalist>
            </label>

            <!-- Student Search -->
            <label style="margin: 0; font-size: 13px;">
                Search Student / Status
                <div style="display: flex; gap: 8px; margin-top: 6px;">
                    <input type="text" name="q" value="<?= h($searchQuery) ?>" placeholder="Name, ID, Status..." style="height: 42px; flex: 1; box-sizing: border-box; margin: 0;" <?= $selectedScheduleId === '' ? 'disabled' : '' ?>>
                    <button type="submit" style="height: 42px; padding: 0 16px;" <?= $selectedScheduleId === '' ? 'disabled' : '' ?>>🔍</button>
                </div>
            </label>

        </form>
    </section>

    <!-- JavaScript to handle datalist selection & auto-submit -->
    <script>
    document.getElementById('classSearchInput').addEventListener('change', function() {
        var val = this.value;
        var options = document.querySelectorAll('#classList option');
        var matchedId = '';
        options.forEach(function(opt) {
            if (opt.value === val || opt.getAttribute('data-label') === val) {
                matchedId = opt.value;
            }
        });
        document.getElementById('classIdHidden').value = matchedId;
        // Reset timetable when class changes and submit
        document.getElementById('ttIdHidden').value = '';
        document.getElementById('filterForm').submit();
    });

    document.getElementById('ttSearchInput').addEventListener('change', function() {
        var val = this.value;
        var options = document.querySelectorAll('#ttList option');
        var matchedId = '';
        options.forEach(function(opt) {
            if (opt.value === val || opt.getAttribute('data-label') === val) {
                matchedId = opt.value;
            }
        });
        document.getElementById('ttIdHidden').value = matchedId;
        document.getElementById('filterForm').submit();
    });
    </script>

    <!-- Results Table -->
    <?php if ($selectedClassId === '' || $selectedScheduleId === ''): ?>
        <section class="panel" style="padding: 40px 20px; text-align: center; color: var(--muted, #aaa);">
            <p style="margin: 0; font-size: 15px;">
                Please search and select a <strong>Class</strong> and a <strong>Timetable</strong> above to view the student attendance overview.
            </p>
        </section>
    <?php elseif (!$overviewRows): ?>
        <section class="panel" style="padding: 40px 20px; text-align: center; color: var(--muted, #aaa);">
            <p style="margin: 0; font-size: 15px;">
                No students or attendance records found for this class and timetable.
            </p>
        </section>
    <?php else: ?>
        <section class="panel" style="padding: 0; overflow: hidden;">
            <div class="table-wrap">
                <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr>
                            <th>Latest Date</th>
                            <th>Student ID</th>
                            <th>Student Name</th>
                            <th>Class</th>
                            <th>Latest Status</th>
                            <th>Attendance Percentage</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($overviewRows as $row): 
                            $pct = am_percent(
                                (int) $row['present_cnt'],
                                (int) $row['late_cnt'],
                                (int) $row['absent_cnt']
                            );
                            $isLow = ($pct !== null && $pct < AM_LOW_ATTENDANCE);
                        ?>
                            <tr>
                                <td><?= h($row['latest_date'] ?: 'No records yet') ?></td>
                                <td><code><?= h($row['student_id']) ?></code></td>
                                <td><?= h($row['student_name']) ?></td>
                                <td><?= h($row['grade_level'] . ' - ' . $row['section']) ?></td>
                                <td>
                                    <?php if (!empty($row['latest_status'])): ?>
                                        <?= am_badge($row['latest_status']) ?>
                                    <?php else: ?>
                                        <span style="color: var(--muted, #888); font-size: 13px;">Pending</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong style="<?= $isLow ? 'color: #ff6b6b;' : 'color: #6EE7B7;' ?>">
                                        <?= h(am_percent_text($pct)) ?>
                                    </strong>
                                    <small style="color: var(--muted, #888); display: block; font-size: 11px;">
                                        (P: <?= (int)$row['present_cnt'] ?>, L: <?= (int)$row['late_cnt'] ?>, A: <?= (int)$row['absent_cnt'] ?>, E: <?= (int)$row['excused_cnt'] ?>)
                                    </small>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>