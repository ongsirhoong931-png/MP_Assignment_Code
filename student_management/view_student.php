<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/role_check.php';

allow_roles('admin', 'staff', 'student');

// Compatibility helper functions if not already defined
if (!function_exists('am_flash')) {
    function am_flash($message, $type = 'success') {
        $_SESSION['flash'] = ['message' => $message, 'type' => $type];
    }
}

if (!function_exists('go')) {
    function go($url) {
        header('Location: ' . $url);
        exit;
    }
}

$id = trim($_GET['id'] ?? '');

// If no ID is provided in the URL and a student is logged in, automatically load their student ID
if ($id === '' && function_exists('am_is_student') && am_is_student() && function_exists('am_student_id')) {
    $id = (string) am_student_id($pdo);
}

if ($id === '' && logged_in() && (me()['role'] ?? '') === 'student') {
    $stmt = $pdo->prepare("
        SELECT student_id
        FROM user_accounts
        WHERE user_id = ?
          AND role = 'student'
        LIMIT 1
    ");
    $stmt->execute([me()['id']]);
    $id = (string) ($stmt->fetchColumn() ?: '');
}

if ($id === '') {
    http_response_code(400);
    exit('Student ID is required.');
}

if (me()['role'] === 'student') {
    $stmt = $pdo->prepare("
        SELECT student_id
        FROM user_accounts
        WHERE user_id = ?
          AND role = 'student'
    ");
    $stmt->execute([me()['id']]);

    if ($stmt->fetchColumn() !== $id) {
        http_response_code(403);
        exit('Access denied.');
    }
}

// JSON Avatar Storage helper functions
$avatarFileJson = __DIR__ . '/../uploads/avatars/student_avatars.json';
function get_student_avatars() {
    global $avatarFileJson;
    if (file_exists($avatarFileJson)) {
        $data = json_decode(file_get_contents($avatarFileJson), true);
        if (is_array($data)) return $data;
    }
    return [];
}
function save_student_avatars($avatars) {
    global $avatarFileJson;
    $dir = dirname($avatarFileJson);
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    file_put_contents($avatarFileJson, json_encode($avatars, JSON_PRETTY_PRINT));
}

// Handle Form Actions (Avatar Upload, Delete, and Contact Info Update)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('require_post')) {
        require_post();
    }
    $action = $_POST['action'] ?? '';

    $avatars = get_student_avatars();

    if ($action === 'upload_avatar' && isset($_FILES['avatar'])) {
        $file = $_FILES['avatar'];
        if ($file['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'webp'];
            if (in_array($ext, $allowed, true)) {
                $dir = __DIR__ . '/../uploads/avatars/';
                if (!is_dir($dir)) {
                    mkdir($dir, 0755, true);
                }
                $fileName = 'student_' . $id . '_' . time() . '.' . $ext;
                if (move_uploaded_file($file['tmp_name'], $dir . $fileName)) {
                    if (!empty($avatars[$id]) && file_exists(__DIR__ . '/../' . $avatars[$id])) {
                        @unlink(__DIR__ . '/../' . $avatars[$id]);
                    }
                    $avatars[$id] = 'uploads/avatars/' . $fileName;
                    save_student_avatars($avatars);
                    am_flash('Profile picture updated successfully.');
                } else {
                    am_flash('Failed to move uploaded file.', 'error');
                }
            } else {
                am_flash('Invalid image format. Allowed: JPG, PNG, WEBP.', 'error');
            }
        } else {
            am_flash('Please select a valid image file.', 'error');
        }
        go(url('student_management/view_student.php?id=' . urlencode($id)));
    } elseif ($action === 'delete_avatar') {
        if (!empty($avatars[$id]) && file_exists(__DIR__ . '/../' . $avatars[$id])) {
            @unlink(__DIR__ . '/../' . $avatars[$id]);
        }
        unset($avatars[$id]);
        save_student_avatars($avatars);
        am_flash('Profile picture removed.');
        go(url('student_management/view_student.php?id=' . urlencode($id)));
    } elseif ($action === 'update_profile') {
        $email = trim((string) ($_POST['student_email'] ?? ''));
        $phone = trim((string) ($_POST['student_phone_number'] ?? ''));

        $stmt = $pdo->prepare("UPDATE students SET student_email = ?, student_phone_number = ? WHERE student_id = ?");
        $stmt->execute([$email, $phone, $id]);
        am_flash('Profile updated successfully.');
        go(url('student_management/view_student.php?id=' . urlencode($id) . (isset($_GET['edit']) ? '&edit=1' : '')));
    }
}

$stmt = $pdo->prepare("
    SELECT s.*, 
           c.grade_level, 
           c.section,
           u.username, u.is_active
    FROM students s
    LEFT JOIN classes c ON s.student_class = c.class_id
    LEFT JOIN user_accounts u ON u.student_id = s.student_id
    WHERE s.student_id = ?
");

$stmt->execute([$id]);
$student = $stmt->fetch();

if (!$student) {
    http_response_code(404);
    exit('Student not found.');
}

// Retrieve avatar from JSON
$allAvatars = get_student_avatars();
$studentAvatar = $allAvatars[$id] ?? null;

$isEditing = isset($_GET['edit']) && $_GET['edit'] === '1';

$pageTitle = 'Student Profile - ' . ($student['student_name'] ?? $id);
require __DIR__ . '/../includes/header.php';
?>
<link rel="stylesheet" href="<?= h(url('assets/css/student.css')) ?>?v=<?= time() ?>">

<style>
.vs-wrap {
    --vs-card-bg: rgba(25, 20, 35, 0.95);
    --vs-card-border: rgba(139, 124, 246, 0.25);
    --vs-card-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
    --vs-text: #ffffff;
    --vs-muted: #9a94b2;
    --vs-role: #a29bfe;
    --vs-divider: rgba(255, 255, 255, 0.08);
    --vs-row-border: rgba(255, 255, 255, 0.06);
    --vs-badge-border: #191423;
    --vs-input-bg: rgba(255, 255, 255, 0.05);
    --vs-input-border: rgba(255, 255, 255, 0.2);
    --vs-active: #00b894;
    --vs-inactive: #ff7675;

    max-width: 600px;
    margin: 0 auto;
    padding-bottom: 40px;
}

body.light .vs-wrap,
body.light-mode .vs-wrap,
body.light-theme .vs-wrap,
[data-theme="light"] .vs-wrap,
.theme-light .vs-wrap {
    --vs-card-bg: #ffffff;
    --vs-card-border: #cbd5e1;
    --vs-card-shadow: 0 10px 28px rgba(15, 23, 42, 0.08);
    --vs-text: #0f172a;
    --vs-muted: #475569;
    --vs-role: #553c9a;
    --vs-divider: #e2e8f0;
    --vs-row-border: #f1f5f9;
    --vs-badge-border: #ffffff;
    --vs-input-bg: #f8fafc;
    --vs-input-border: #cbd5e1;
    --vs-active: #15803d;
    --vs-inactive: #dc2626;
}

.vs-wrap .vs-card {
    background: var(--vs-card-bg) !important;
    border: 1px solid var(--vs-card-border) !important;
    border-radius: 16px;
    padding: 36px;
    text-align: center;
    box-shadow: var(--vs-card-shadow) !important;
    color: var(--vs-text) !important;
}

.vs-wrap .vs-avatar-box {
    position: relative;
    width: 110px;
    height: 110px;
    margin: 0 auto 20px auto;
}

.vs-wrap .vs-avatar-img,
.vs-wrap .vs-avatar-placeholder {
    width: 110px;
    height: 110px;
    border-radius: 50%;
    border: 3px solid rgba(139, 124, 246, 0.5);
}

.vs-wrap .vs-avatar-img {
    object-fit: cover;
}

.vs-wrap .vs-avatar-placeholder {
    background: rgba(139, 124, 246, 0.16);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 42px;
    font-weight: bold;
    color: var(--vs-role);
}

.vs-wrap .vs-camera-btn {
    position: absolute;
    bottom: 0;
    right: 0;
    width: 34px;
    height: 34px;
    background: #6c5ce7;
    color: #ffffff;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    border: 2px solid var(--vs-badge-border) !important;
    font-size: 14px;
    margin: 0;
}

.vs-wrap .vs-name {
    margin: 0 0 6px 0;
    font-size: 24px;
    color: var(--vs-text) !important;
}

.vs-wrap .vs-role {
    margin: 0 0 28px 0;
    font-size: 14px;
    color: var(--vs-role) !important;
    font-weight: 600;
}

.vs-wrap .vs-rows {
    text-align: left;
    display: flex;
    flex-direction: column;
    gap: 14px;
    border-top: 1px solid var(--vs-divider) !important;
    padding-top: 24px;
    font-size: 14px;
}

.vs-wrap .vs-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    border-bottom: 1px solid var(--vs-row-border) !important;
    padding-bottom: 10px;
}

.vs-wrap .vs-row-last {
    border-bottom: 0 !important;
    padding-bottom: 4px;
}

.vs-wrap .vs-label {
    color: var(--vs-muted) !important;
}

.vs-wrap .vs-value {
    color: var(--vs-text) !important;
    font-weight: 500;
    text-align: right;
}

.vs-wrap .vs-input {
    background: var(--vs-input-bg) !important;
    border: 1px solid var(--vs-input-border) !important;
    color: var(--vs-text) !important;
    padding: 6px 10px !important;
    border-radius: 6px;
    width: 220px;
    margin: 0 !important;
}

.vs-wrap .vs-status-active {
    color: var(--vs-active) !important;
    font-weight: 600;
}

.vs-wrap .vs-status-inactive {
    color: var(--vs-inactive) !important;
    font-weight: 600;
}

.vs-wrap .vs-actions {
    display: flex;
    gap: 12px;
    margin-top: 30px;
    flex-wrap: wrap;
}
</style>

<div class="vs-wrap">
    <div class="am-card vs-card">
        <!-- Avatar Section with Camera Upload Badge -->
        <div class="vs-avatar-box">
            <?php if (!empty($studentAvatar) && file_exists(__DIR__ . '/../' . $studentAvatar)): ?>
                <img src="<?= h(url($studentAvatar)) ?>" alt="Avatar" class="vs-avatar-img">
            <?php else: ?>
                <div class="vs-avatar-placeholder">
                    <?= h(strtoupper(substr($student['student_name'] ?? 'S', 0, 1))) ?>
                </div>
            <?php endif; ?>

            <label for="avatar-input" class="vs-camera-btn" title="Upload Avatar">
                📷
            </label>
        </div>

        <form id="avatar-form" method="post" enctype="multipart/form-data" style="display: none;">
            <input type="hidden" name="csrf" value="<?= h(function_exists('csrf') ? csrf() : '') ?>">
            <input type="hidden" name="action" value="upload_avatar">
            <input type="file" id="avatar-input" name="avatar" accept="image/png, image/jpeg, image/webp" onchange="document.getElementById('avatar-form').submit();">
        </form>

        <h2 class="vs-name"><?= h($student['student_name']) ?></h2>
        <p class="vs-role">Student</p>

        <?php if ($isEditing): ?>
            <!-- Edit Mode Form for Email & Phone -->
            <form method="post" action="<?= h(url('student_management/view_student.php?id=' . urlencode($id) . '&edit=1')) ?>">
                <input type="hidden" name="csrf" value="<?= h(function_exists('csrf') ? csrf() : '') ?>">
                <input type="hidden" name="action" value="update_profile">

                <div class="vs-rows">
                    <div class="vs-row">
                        <span class="vs-label">Student ID:</span>
                        <span class="vs-value"><?= h($student['student_id']) ?></span>
                    </div>
                    <div class="vs-row">
                        <span class="vs-label">Email:</span>
                        <input type="email" name="student_email" value="<?= h($student['student_email'] ?? '') ?>" required class="vs-input">
                    </div>
                    <div class="vs-row">
                        <span class="vs-label">Phone:</span>
                        <input type="text" name="student_phone_number" value="<?= h($student['student_phone_number'] ?? '') ?>" class="vs-input">
                    </div>
                    <div class="vs-row">
                        <span class="vs-label">Primary Class:</span>
                        <span class="vs-value"><?= h(!empty($student['grade_level']) ? $student['grade_level'] . ' - ' . $student['section'] : 'Not Assigned') ?></span>
                    </div>
                    <div class="vs-row">
                        <span class="vs-label">Username:</span>
                        <span class="vs-value"><?= h($student['username'] ?? 'No Login Account') ?></span>
                    </div>
                    <div class="vs-row vs-row-last">
                        <span class="vs-label">Status:</span>
                        <span class="<?= ($student['is_active'] ?? 1) ? 'vs-status-active' : 'vs-status-inactive' ?>">
                            <?= ($student['is_active'] ?? 1) ? 'Active' : 'Inactive' ?>
                        </span>
                    </div>
                </div>

                <div class="vs-actions">
                    <button type="submit" class="button" style="flex: 1; height: 42px; display: inline-flex; align-items: center; justify-content: center;">Save Changes</button>
                    <a href="<?= h(url('student_management/view_student.php?id=' . urlencode($id))) ?>" class="button button-outline" style="flex: 1; height: 42px; display: inline-flex; align-items: center; justify-content: center; text-decoration: none;">Cancel</a>
                </div>
            </form>
        <?php else: ?>
            <!-- View Mode Details Grid -->
            <div class="vs-rows">
                <div class="vs-row">
                    <span class="vs-label">Student ID:</span>
                    <span class="vs-value"><?= h($student['student_id']) ?></span>
                </div>
                <div class="vs-row">
                    <span class="vs-label">Email:</span>
                    <span class="vs-value"><?= h($student['student_email'] ?? '-') ?></span>
                </div>
                <div class="vs-row">
                    <span class="vs-label">Phone:</span>
                    <span class="vs-value"><?= h($student['student_phone_number'] ?? '-') ?></span>
                </div>
                <div class="vs-row">
                    <span class="vs-label">Primary Class:</span>
                    <span class="vs-value"><?= h(!empty($student['grade_level']) ? $student['grade_level'] . ' - ' . $student['section'] : 'Not Assigned') ?></span>
                </div>
                <div class="vs-row">
                    <span class="vs-label">Username:</span>
                    <span class="vs-value"><?= h($student['username'] ?? 'No Login Account') ?></span>
                </div>
                <div class="vs-row vs-row-last">
                    <span class="vs-label">Status:</span>
                    <span class="<?= ($student['is_active'] ?? 1) ? 'vs-status-active' : 'vs-status-inactive' ?>">
                        <?= ($student['is_active'] ?? 1) ? 'Active' : 'Inactive' ?>
                    </span>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="vs-actions">
                <?php if (!empty($studentAvatar)): ?>
                    <form method="post" style="flex: 1;">
                        <input type="hidden" name="csrf" value="<?= h(function_exists('csrf') ? csrf() : '') ?>">
                        <input type="hidden" name="action" value="delete_avatar">
                        <button type="submit" class="button button-outline" style="width: 100%; height: 42px; border-color: #ff7675; color: #ff7675; display: inline-flex; align-items: center; justify-content: center;" onclick="return confirm('Remove profile picture?');">Delete Photo</button>
                    </form>
                <?php endif; ?>

                <a href="<?= h(url('student_management/view_student.php?id=' . urlencode($id) . '&edit=1')) ?>" class="button" style="flex: 1; height: 42px; display: inline-flex; align-items: center; justify-content: center; text-decoration: none;">Edit Profile</a>

                <a href="<?= h(url('index.php')) ?>" class="button button-outline" style="flex: 1; height: 42px; display: inline-flex; align-items: center; justify-content: center; text-decoration: none;">Dashboard</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>