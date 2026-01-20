<?php
session_start();
require 'db.php';

/* ==========================
   ACCESS CONTROL
========================== */
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['student', 'counsellor', 'admin'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$success = $error = "";

/* ==========================
   FETCH USER
========================== */
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

/* ==========================
   UPLOAD CONFIG
========================== */
$uploadDir = $_SERVER['DOCUMENT_ROOT'] . '/uploads/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

/* ==========================
   HANDLE PROFILE PICTURE
========================== */
if (isset($_POST['upload_pic']) && isset($_FILES['profile_pic'])) {

    $file = $_FILES['profile_pic'];
    $allowed = ['jpg', 'jpeg', 'png', 'gif'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (!in_array($ext, $allowed)) {
        $error = "Invalid image type.";
    } else {

        $fileName   = uniqid('profile_', true) . '.' . $ext;
        $uploadPath = $uploadDir . $fileName;
        $dbPath     = '/uploads/' . $fileName;

        if (move_uploaded_file($file['tmp_name'], $uploadPath)) {

            // Delete old picture
            if (!empty($user['profile_pic']) &&
                file_exists($_SERVER['DOCUMENT_ROOT'] . $user['profile_pic'])) {
                unlink($_SERVER['DOCUMENT_ROOT'] . $user['profile_pic']);
            }

            // Update DB
            $stmt = $pdo->prepare("UPDATE users SET profile_pic = ? WHERE id = ?");
            $stmt->execute([$dbPath, $user_id]);

            // Reload user
            $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            $success = "Profile picture updated successfully.";
        } else {
            $error = "Image upload failed.";
        }
    }
}

/* ==========================
   HANDLE PASSWORD CHANGE
========================== */
if (isset($_POST['change_password'])) {

    $current = $_POST['current_password'] ?? '';
    $new     = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    // Verify current password
    if (!password_verify($current, $user['password_hash'])) {
        $error = "Current password is incorrect.";

    // Match confirmation
    } elseif ($new !== $confirm) {
        $error = "New passwords do not match.";

    // Strong password validation
    } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).{6,}$/', $new)) {
        $error = "Password must be at least 6 characters and include uppercase, lowercase, number, and symbol.";

    // Update password
    } else {
        $newHash = password_hash($new, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
        $stmt->execute([$newHash, $user_id]);

        $success = "Password changed successfully.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Profile Settings</title>
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{
    font-family:Segoe UI,Tahoma;
    background:#f5f7fa;
    display:flex;
    justify-content:center;
    padding:40px
}
.container{
    background:#fff;
    padding:30px;
    width:100%;
    max-width:500px;
    border-radius:12px;
    box-shadow:0 10px 25px rgba(0,0,0,.1)
}
h2{text-align:center;margin-bottom:20px}
.success{color:#2ecc71;text-align:center;margin-bottom:15px}
.error{color:#e74c3c;text-align:center;margin-bottom:15px}
form{display:flex;flex-direction:column;margin-bottom:30px}
input,button{
    padding:12px;
    margin-bottom:15px;
    border-radius:8px;
    font-size:16px
}
input{border:1px solid #ccc}
button{
    background:#3498db;
    color:#fff;
    border:none;
    cursor:pointer
}
button:hover{background:#2980b9}
img#preview{
    width:120px;
    height:120px;
    border-radius:50%;
    object-fit:cover;
    border:3px solid #3498db;
    margin:0 auto 15px
}
h3{text-align:center;margin-bottom:10px}
</style>
</head>
<body>

<div class="container">
    <h2>Profile Settings</h2>

    <?php if ($success): ?><p class="success"><?= htmlspecialchars($success) ?></p><?php endif; ?>
    <?php if ($error): ?><p class="error"><?= htmlspecialchars($error) ?></p><?php endif; ?>

    <!-- CHANGE PASSWORD -->
    <form method="post">
        <h3>Change Password</h3>
        <input type="password" name="current_password" placeholder="Current Password" required>
        <input type="password" name="new_password" placeholder="New Password" required>
        <input type="password" name="confirm_password" placeholder="Confirm Password" required>
        <button type="submit" name="change_password">Change Password</button>
    </form>

    <!-- PROFILE PICTURE -->
    <form method="post" enctype="multipart/form-data">
        <h3>Update Profile Picture</h3>

        <?php
        $img = (!empty($user['profile_pic']) &&
                file_exists($_SERVER['DOCUMENT_ROOT'] . $user['profile_pic']))
                ? $user['profile_pic']
                : '/default.png';
        ?>

        <img id="preview" src="<?= $img ?>?v=<?= time() ?>">
        <input type="file" name="profile_pic" id="profile_pic" accept="image/*" required>
        <button type="submit" name="upload_pic">Upload Picture</button>
    </form>
</div>

<script>
document.getElementById('profile_pic').addEventListener('change', e => {
    const f = e.target.files[0];
    if (f) {
        const r = new FileReader();
        r.onload = () => document.getElementById('preview').src = r.result;
        r.readAsDataURL(f);
    }
});
</script>

</body>
</html>
