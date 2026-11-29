<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/role_check.php';
require_once __DIR__ . '/../includes/attendance_module.php';

allow_roles('admin', 'staff', 'student');

$currentRole = logged_in() ? (string) (me()['role'] ?? '') : '';
$keyword = trim($_GET['keyword'] ?? '');

$studentId = '';
if ($currentRole === 'student') {
    if (function_exists('am_student_id')) {
        $studentId = (string) am_student_id($pdo);
    }
    if ($studentId === '' && isset(me()['student_id'])) {
        $studentId = (string) me()['student_id'];
    }
    if ($studentId === '') {
        $userId = me()['user_id'] ?? me()['id'] ?? '';
        if ($userId !== '') {
            $stmtStudent = $pdo->prepare("SELECT student_id FROM user_accounts WHERE user_id = ? LIMIT 1");
            $stmtStudent->execute([$userId]);
            $studentId = (string) ($stmtStudent->fetchColumn() ?: '');
        }
    }
}

$allowedClasses = ($currentRole === 'admin' || $currentRole === 'staff') ? am_classes($pdo) : [];
$classIds = array_keys($allowedClasses);

$query = "
    SELECT c.*, s.staff_name,
        (
            SELECT COUNT(*)
            FROM student_enrolments e
            WHERE e.class_id = c.class_id
        ) AS total_students
    FROM classes c
    LEFT JOIN staff s
        ON s.staff_id = c.class_teacher_id
";

$params = [];
$whereClauses = [];

if ($currentRole === 'student') {
    if ($studentId === '') {
        $whereClauses[] = "1 = 0";
    } else {
        $whereClauses[] = "EXISTS (
            SELECT 1
            FROM student_enrolments se
            WHERE se.class_id = c.class_id
              AND se.student_id = ?
        )";
        $params[] = $studentId;
    }
} elseif (!am_is_admin()) {
    if (empty($classIds)) {
        $whereClauses[] = "1 = 0";
    } else {
        $placeholders = implode(',', array_fill(0, count($classIds), '?'));
        $whereClauses[] = "c.class_id IN ($placeholders)";
        $params = array_merge($params, $classIds);
    }
}

if ($keyword !== '') {
    $whereClauses[] = "(
        c.class_id LIKE ?
        OR c.grade_level LIKE ?
        OR c.section LIKE ?
        OR c.academic_year LIKE ?
        OR s.staff_name LIKE ?
    )";
    $kw = '%' . $keyword . '%';
    array_push($params, $kw, $kw, $kw, $kw, $kw);
}

if (!empty($whereClauses)) {
    $query .= " WHERE " . implode(" AND ", $whereClauses);
}

$query .= "
    ORDER BY
        c.academic_year DESC,
        c.grade_level,
        c.section
";

$stmt = $pdo->prepare($query);
$stmt->execute($params);

$classes = $stmt->fetchAll();

$pageTitle = $currentRole === 'student' ? 'My Classes' : 'Class Management';

require __DIR__ . '/../includes/header.php';
?>


<!-- ==============================
     PAGE HEADING
============================== -->

<div class="class-page-heading">

    <div>
        <h1 style="margin: 0;">
            <?= h($pageTitle) ?>
        </h1>
    </div>

    <?php if ($currentRole === 'admin'): ?>

        <a
            class="button"
            href="<?= h(url('class_management/add_class.php')) ?>"
        >
            Add Class
        </a>

    <?php endif; ?>

</div>


<!-- ==============================
     TOOLBAR
============================== -->

<div class="class-page-toolbar">

    <!-- Subjects and Timetable -->

    <div>
        <?php if ($currentRole !== 'student'): ?>
            <a href="<?= h(url('class_management/subjects.php')) ?>">
                Subjects
            </a>

            |
        <?php endif; ?>

        <a href="<?= h(url('class_management/timetable.php')) ?>">
            Timetable
        </a>
    </div>


    <!-- Search Form -->

    <form
        method="get"
        class="class-search-form"
    >

        <input
            type="text"
            name="keyword"
            value="<?= h($keyword) ?>"
            placeholder="Search Class ID or Group"
            aria-label="Search classes"
            class="class-search-input"
        >


        <!-- Search Button -->

        <button
            type="submit"
            class="class-search-button"
            title="Search"
            aria-label="Search classes"
        >

            <svg
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2.5"
                stroke-linecap="round"
                stroke-linejoin="round"
            >

                <circle cx="11" cy="11" r="8"></circle>

                <line
                    x1="21"
                    y1="21"
                    x2="16.65"
                    y2="16.65"
                ></line>

            </svg>

        </button>


        <!-- Reset Button -->

        <?php if ($keyword !== ''): ?>

            <a
                href="<?= h(url('class_management/index.php')) ?>"
                class="button button-outline class-search-reset"
            >
                Reset
            </a>

        <?php endif; ?>

    </form>

</div>


<!-- ==============================
     CLASS TABLE
============================== -->

<div class="table-wrap">

    <table>

        <thead>

            <tr>
                <th>Class ID</th>
                <th>Grade</th>
                <th>Group</th>
                <th>Academic Year</th>
                <th>Assigned Tutor</th>
                <th>Students</th>
                <th>Actions</th>
            </tr>

        </thead>


        <tbody>

            <?php if (empty($classes)): ?>

                <tr>

                    <td
                        colspan="7"
                        style="text-align: center; padding: 20px;"
                    >
                        <?= $currentRole === 'student' ? 'No assigned classes found.' : 'No classes found.' ?>
                    </td>

                </tr>

            <?php else: ?>

                <?php foreach ($classes as $c): ?>

                    <tr>

                        <td>
                            <?= h($c['class_id']) ?>
                        </td>

                        <td>
                            <?= h($c['grade_level']) ?>
                        </td>

                        <td>
                            <?= h($c['section'] ?? '-') ?>
                        </td>

                        <td>
                            <?= h($c['academic_year']) ?>
                        </td>

                        <td>
                            <?= h($c['staff_name'] ?? 'Unassigned') ?>
                        </td>

                        <td>
                            <?= h($c['total_students']) ?>
                        </td>

                        <td class="class-actions">

                            <a href="<?= h(url('class_management/view_class.php?id=' . urlencode($c['class_id']))) ?>">
                                View
                            </a>

                            <?php if ($currentRole === 'admin'): ?>

                                |

                                <a href="<?= h(url('class_management/edit_class.php?id=' . urlencode($c['class_id']))) ?>">
                                    Edit
                                </a>

                                |

                                <a href="<?= h(url('class_management/assign_student.php?id=' . urlencode($c['class_id']))) ?>">
                                    Students
                                </a>

                                |

                                <a href="<?= h(url('class_management/assign_tutor.php?id=' . urlencode($c['class_id']))) ?>">
                                    Tutor
                                </a>

                                |

                                <a
                                    href="<?= h(url('class_management/delete_class.php?id=' . urlencode($c['class_id']))) ?>"
                                    style="color: #ff6b6b;"
                                    onclick="return confirm('Are you sure you want to delete this class?');"
                                >
                                    Delete
                                </a>

                            <?php endif; ?>

                        </td>

                    </tr>

                <?php endforeach; ?>

            <?php endif; ?>

        </tbody>

    </table>

</div>


<?php require __DIR__ . '/../includes/footer.php'; ?>