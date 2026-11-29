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

<div style="max-width: 600px; margin: 0 auto; padding-bottom: 40px;">
    
    <!-- Profile Card Container -->
    <div class="am-card" style="background: rgba(25, 20, 35, 0.95); border: 1px solid rgba(139, 124, 246, 0.2); border-radius: 16px; padding: 36px; text-align: center; box-shadow: 0 8px 32px rgba(0,0,0,0.3);">
        
        <!-- Avatar Section with Camera Upload Badge -->
        <div style="position: relative; width: 110px; height: 110px; margin: 0 auto 20px auto;">
            <?php if (!empty($studentAvatar) && file_exists(__DIR__ . '/../' . $studentAvatar)): ?>
                <img src="<?= h(url($studentAvatar)) ?>" alt="Avatar" style="width: 110px; height: 110px; border-radius: 50%; object-fit: cover; border: 3px solid rgba(139, 124, 246, 0.5);">
            <?php else: ?>
                <div style="width: 110px; height: 110px; border-radius: 50%; background: rgba(139, 124, 246, 0.2); display: flex; align-items: center; justify-content: center; font-size: 42px; font-weight: bold; color: #8bf6c6; border: 3px solid rgba(139, 124, 246, 0.5);">
                    <?= h(strtoupper(substr($student['student_name'] ?? 'S', 0, 1))) ?>
                </div>
            <?php endif; ?>

            <label for="avatar-input" style="position: absolute; bottom: 0; right: 0; width: 34px; height: 34px; background: #6c5ce7; border-radius: 50%; display: flex; align-items: center; justify-content: center; cursor: pointer; border: 2px solid #191423; font-size: 14px;" title="Upload Avatar">
                &#128247;
            </label>
        </div>

        <form id="avatar-form" method="post" enctype="multipart/form-data" style="display: none;">
            <input type="hidden" name="csrf" value="<?= h(function_exists('csrf') ? csrf() : '') ?>">
            <input type="hidden" name="action" value="upload_avatar">
            <input type="file" id="avatar-input" name="avatar" accept="image/png, image/jpeg, image/webp" onchange="document.getElementById('avatar-form').submit();">
        </form>

        <h2 style="margin: 0 0 6px 0; font-size: 24px; color: #fff;"><?= h($student['student_name']) ?></h2>
        <p style="margin: 0 0 28px 0; font-size: 14px; color: #a29bfe; font-weight: 500;">Student</p>

        <?php if ($isEditing): ?>
            <!-- Edit Mode Form for Email & Phone -->
            <form method="post" action="<?= h(url('student_management/view_student.php?id=' . urlencode($id) . '&edit=1')) ?>">
                <input type="hidden" name="csrf" value="<?= h(function_exists('csrf') ? csrf() : '') ?>">
                <input type="hidden" name="action" value="update_profile">

                <div style="text-align: left; display: flex; flex-direction: column; gap: 14px; border-top: 1px solid rgba(255,255,255,0.08); padding-top: 24px; font-size: 14px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 10px;">
                        <span style="color: #8c8c9e;">Student ID:</span>
                        <span style="color: #fff; font-weight: 500;"><?= h($student['student_id']) ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 10px;">
                        <span style="color: #8c8c9e;">Email:</span>
                        <input type="email" name="student_email" value="<?= h($student['student_email'] ?? '') ?>" required style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.2); color: #fff; padding: 6px 10px; border-radius: 6px; width: 220px;">
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 10px;">
                        <span style="color: #8c8c9e;">Phone:</span>
                        <input type="text" name="student_phone_number" value="<?= h($student['student_phone_number'] ?? '') ?>" style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.2); color: #fff; padding: 6px 10px; border-radius: 6px; width: 220px;">
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 10px;">
                        <span style="color: #8c8c9e;">Primary Class:</span>
                        <span style="color: #fff; font-weight: 500;"><?= h(!empty($student['grade_level']) ? $student['grade_level'] . ' - ' . $student['section'] : 'Not Assigned') ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 10px;">
                        <span style="color: #8c8c9e;">Username:</span>
                        <span style="color: #fff; font-weight: 500;"><?= h($student['username'] ?? 'No Login Account') ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 4px;">
                        <span style="color: #8c8c9e;">Status:</span>
                        <span style="color: <?= ($student['is_active'] ?? 1) ? '#00b894' : '#ff7675' ?>; font-weight: 600;">
                            <?= ($student['is_active'] ?? 1) ? 'Active' : 'Inactive' ?>
                        </span>
                    </div>
                </div>

                <div style="display: flex; gap: 12px; margin-top: 30px;">
                    <button type="submit" class="button" style="flex: 1; height: 42px; display: inline-flex; align-items: center; justify-content: center;">Save Changes</button>
                    <a href="<?= h(url('student_management/view_student.php?id=' . urlencode($id))) ?>" class="button button-outline" style="flex: 1; height: 42px; display: inline-flex; align-items: center; justify-content: center; text-decoration: none;">Cancel</a>
                </div>
            </form>
        <?php else: ?>
            <!-- View Mode Details Grid -->
            <div style="text-align: left; display: flex; flex-direction: column; gap: 14px; border-top: 1px solid rgba(255,255,255,0.08); padding-top: 24px; font-size: 14px;">
                <div style="display: flex; justify-content: space-between; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 10px;">
                    <span style="color: #8c8c9e;">Student ID:</span>
                    <span style="color: #fff; font-weight: 500;"><?= h($student['student_id']) ?></span>
                </div>
                <div style="display: flex; justify-content: space-between; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 10px;">
                    <span style="color: #8c8c9e;">Email:</span>
                    <span style="color: #fff; font-weight: 500;"><?= h($student['student_email'] ?? '-') ?></span>
                </div>
                <div style="display: flex; justify-content: space-between; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 10px;">
                    <span style="color: #8c8c9e;">Phone:</span>
                    <span style="color: #fff; font-weight: 500;"><?= h($student['student_phone_number'] ?? '-') ?></span>
                </div>
                <div style="display: flex; justify-content: space-between; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 10px;">
                    <span style="color: #8c8c9e;">Primary Class:</span>
                    <span style="color: #fff; font-weight: 500;"><?= h(!empty($student['grade_level']) ? $student['grade_level'] . ' - ' . $student['section'] : 'Not Assigned') ?></span>
                </div>
                <div style="display: flex; justify-content: space-between; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 10px;">
                    <span style="color: #8c8c9e;">Username:</span>
                    <span style="color: #fff; font-weight: 500;"><?= h($student['username'] ?? 'No Login Account') ?></span>
                </div>
                <div style="display: flex; justify-content: space-between; padding-bottom: 4px;">
                    <span style="color: #8c8c9e;">Status:</span>
                    <span style="color: <?= ($student['is_active'] ?? 1) ? '#00b894' : '#ff7675' ?>; font-weight: 600;">
                        <?= ($student['is_active'] ?? 1) ? 'Active' : 'Inactive' ?>
                    </span>
                </div>
            </div>

            <!-- Action Buttons -->
            <div style="display: flex; gap: 12px; margin-top: 30px;">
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