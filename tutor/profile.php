<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/role_check.php';

allow_roles('staff');

$userId = (int) (me()['id'] ?? 0);
$isAdmin = function_exists('am_is_admin') && am_is_admin();

// Fetch user account + linked staff record together
$stmt = $pdo->prepare("
    SELECT u.user_id, u.username, u.email AS user_email, u.is_active, u.profile_image, u.staff_id AS linked_staff_id,
           st.staff_id, st.staff_name, st.staff_role, st.staff_email, st.staff_phone_number
    FROM user_accounts u
    LEFT JOIN staff st ON st.staff_id = u.staff_id
    WHERE u.user_id = ?
    LIMIT 1
");
$stmt->execute([$userId]);
$tutor = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
$staff_id = $tutor['staff_id'] ?? $tutor['linked_staff_id'] ?? null;

$successMsg = '';
$errorMsg = '';

// Handle Profile Details Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $newUsername = $isAdmin ? trim($_POST['username'] ?? '') : null;
    $newEmail = trim($_POST['email'] ?? '');
    $newPhone = trim($_POST['phone'] ?? '');

    if (($isAdmin && empty($newUsername)) || empty($newEmail)) {
        $errorMsg = 'Username and Email cannot be empty.';
    } else {
        try {
            $pdo->beginTransaction();

            if ($isAdmin) {
                $checkStmt = $pdo->prepare("SELECT user_id FROM user_accounts WHERE (username = ? OR email = ?) AND user_id != ?");
                $checkStmt->execute([$newUsername, $newEmail, $userId]);
                if ($checkStmt->fetch()) {
                    throw new Exception('Username or Email is already taken by another account.');
                }
                $pdo->prepare("UPDATE user_accounts SET username = ?, email = ? WHERE user_id = ?")
                    ->execute([$newUsername, $newEmail, $userId]);
            } else {
                $checkStmt = $pdo->prepare("SELECT user_id FROM user_accounts WHERE email = ? AND user_id != ?");
                $checkStmt->execute([$newEmail, $userId]);
                if ($checkStmt->fetch()) {
                    throw new Exception('Email is already taken by another account.');
                }
                $pdo->prepare("UPDATE user_accounts SET email = ? WHERE user_id = ?")
                    ->execute([$newEmail, $userId]);
            }

            // If no staff row exists yet, create one and link it to user_accounts
            if (empty($tutor['staff_id'])) {
                $newStaffId = !empty($staff_id) ? $staff_id : 'STF' . str_pad((string)$userId, 3, '0', STR_PAD_LEFT);
                $defaultName = $tutor['username'] ?? me()['username'] ?? 'Tutor';

                $pdo->prepare("
                    INSERT INTO staff (staff_id, staff_name, staff_role, staff_email, staff_phone_number)
                    VALUES (?, ?, 'Tutor', ?, ?)
                    ON DUPLICATE KEY UPDATE staff_email = VALUES(staff_email), staff_phone_number = VALUES(staff_phone_number)
                ")->execute([$newStaffId, $defaultName, $newEmail, $newPhone]);

                $pdo->prepare("UPDATE user_accounts SET staff_id = ? WHERE user_id = ?")
                    ->execute([$newStaffId, $userId]);

                $staff_id = $newStaffId;
            } else {
                $pdo->prepare("UPDATE staff SET staff_email = ?, staff_phone_number = ? WHERE staff_id = ?")
                    ->execute([$newEmail, $newPhone, $staff_id]);
            }

            $pdo->commit();
            $successMsg = 'Profile updated successfully!';

            // Re-fetch updated data
            $stmt->execute([$userId]);
            $tutor = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errorMsg = $e->getMessage();
        }
    }
}

// Handle Image Upload via Camera Badge
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['profile_image'])) {
    $file = $_FILES['profile_image'];
    if ($file['error'] === UPLOAD_ERR_OK) {
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (in_array($file['type'], $allowedTypes)) {
            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $prefix = $staff_id ?: 'user_' . $userId;
            $fileName = 'staff_' . $prefix . '_' . time() . '.' . $ext;
            $uploadDir = __DIR__ . '/../uploads/';

            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            $destination = $uploadDir . $fileName;
            if (move_uploaded_file($file['tmp_name'], $destination)) {
                $imagePath = 'uploads/' . $fileName;
                $pdo->prepare("UPDATE user_accounts SET profile_image = ? WHERE user_id = ?")
                    ->execute([$imagePath, $userId]);

                header("Location: profile.php?success=1");
                exit;
            } else {
                $errorMsg = 'Failed to move uploaded file.';
            }
        } else {
            $errorMsg = 'Invalid image type. Please upload JPG, PNG, GIF, or WebP.';
        }
    }
}

$pageTitle = 'Tutor Profile';
require __DIR__ . '/../includes/header.php';
?>

<div class="profile-card-portrait">

    <?php if (isset($_GET['success']) || !empty($successMsg)): ?>
        <div class="notice" style="margin-bottom: 20px;"><?= h($successMsg ?: 'Profile updated successfully!') ?></div>
    <?php endif; ?>

    <?php if (!empty($errorMsg)): ?>
        <div class="error" style="margin-bottom: 20px;"><?= h($errorMsg) ?></div>
    <?php endif; ?>

    <!-- Profile Picture with Camera Badge -->
    <div class="profile-avatar-container">
        <?php if (!empty($tutor['profile_image']) && file_exists(__DIR__ . '/../' . $tutor['profile_image'])): ?>
            <img src="<?= h(url($tutor['profile_image'])) ?>" alt="Profile Picture" class="profile-avatar-img">
        <?php else: ?>
            <div class="profile-avatar-placeholder">👤</div>
        <?php endif; ?>

        <label for="profile_image" class="profile-upload-btn-badge" title="Change Profile Photo">
            📷
        </label>
    </div>

    <h2><?= h($tutor['staff_name'] ?? $tutor['username'] ?? 'Tutor Profile') ?></h2>
    <p style="color: var(--accent); margin-top: -8px; margin-bottom: 20px;"><?= h($tutor['staff_role'] ?? 'Tutor') ?></p>

    <!-- Hidden Photo Upload Form -->
    <form action="" method="POST" enctype="multipart/form-data" id="photoForm">
        <input type="file" name="profile_image" id="profile_image" accept="image/*" style="display: none;" onchange="document.getElementById('photoForm').submit();">
    </form>

    <!-- Static View List -->
    <div id="profileViewMode">
        <ul class="profile-details-list">
            <li><strong>Tutor ID:</strong> <span><?= h($tutor['staff_id'] ?? $tutor['linked_staff_id'] ?? 'N/A') ?></span></li>
            <li><strong>Email:</strong> <span><?= h($tutor['staff_email'] ?: ($tutor['user_email'] ?? 'N/A')) ?></span></li>
            <li><strong>Phone:</strong> <span><?= h($tutor['staff_phone_number'] ?: 'N/A') ?></span></li>
            <li><strong>Username:</strong> <code><?= h($tutor['username'] ?? me()['username']) ?></code></li>
            <li><strong>Status:</strong> <span style="color: #6EE7B7;"><?= ($tutor['is_active'] ?? 1) ? 'Active' : 'Inactive' ?></span></li>
        </ul>

        <div style="display: flex; gap: 10px; margin-top: 24px;">
            <button type="button" class="button button-outline" onclick="toggleEditMode()" style="flex: 1;">Edit Profile</button>
            <a class="button" href="<?= h(url('tutor/dashboard.php')) ?>" style="flex: 1; text-align: center;">Dashboard</a>
        </div>
    </div>

    <!-- Editable Form (Hidden by default) -->
    <form action="" method="POST" id="profileEditMode" style="display: none; text-align: left; background: var(--surface2); padding: 18px; border-radius: 12px; border: 1px solid var(--line); margin-top: 10px;">
        <input type="hidden" name="update_profile" value="1">
        
        <div style="margin-bottom: 12px;">
            <label style="font-size: 13px; margin-bottom: 4px; display: block;">Username:</label>
            <input type="text" name="username" value="<?= h($tutor['username'] ?? me()['username']) ?>" <?= $isAdmin ? '' : 'readonly style="opacity: 0.6; cursor: not-allowed;"' ?> required style="margin-top: 0; padding: 8px 12px; font-size: 14px;">
            <?php if (!$isAdmin): ?>
                <small style="color: var(--am-note, #aaa); font-size: 11px; display: block; margin-top: 2px;">Username can only be modified by an administrator.</small>
            <?php endif; ?>
        </div>

        <div style="margin-bottom: 12px;">
            <label style="font-size: 13px; margin-bottom: 4px; display: block;">Email Address:</label>
            <input type="email" name="email" value="<?= h($tutor['staff_email'] ?: ($tutor['user_email'] ?? '')) ?>" required style="margin-top: 0; padding: 8px 12px; font-size: 14px;">
        </div>

        <div style="margin-bottom: 16px;">
            <label style="font-size: 13px; margin-bottom: 4px; display: block;">Phone Number:</label>
            <input type="text" name="phone" value="<?= h($tutor['staff_phone_number'] ?? '') ?>" style="margin-top: 0; padding: 8px 12px; font-size: 14px;">
        </div>

        <div style="display: flex; gap: 10px;">
            <button type="submit" class="button" style="flex: 1; padding: 8px; font-size: 14px; text-align: center;">Save</button>
            <button type="button" class="button button-outline" onclick="toggleEditMode()" style="flex: 1; padding: 8px; font-size: 14px; text-align: center;">Cancel</button>
        </div>
    </form>

</div>

<script>
function toggleEditMode() {
    var viewMode = document.getElementById('profileViewMode');
    var editMode = document.getElementById('profileEditMode');
    if (viewMode.style.display === 'none') {
        viewMode.style.display = 'block';
        editMode.style.display = 'none';
    } else {
        viewMode.style.display = 'none';
        editMode.style.display = 'block';
    }
}
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>