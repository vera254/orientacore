<?php
// view_user.php
session_start();
require_once "db.php";

// check if admin is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// get user id from url
if (!isset($_GET['id'])) {
    header("Location: manage_users.php");
    exit;
}

$user_id = intval($_GET['id']);

// handle delete
if (isset($_POST['delete'])) {
    $delete = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $delete->execute([$user_id]);
    header("Location: manage_users.php");
    exit;
}

// fetch user details
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die("User not found!");
}

// handle update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['delete'])) {
    $name   = $_POST['name'];
    $email  = $_POST['email'];
    $role   = $_POST['role'];
    $status = $_POST['status'];

    $update = $pdo->prepare("UPDATE users SET name=?, email=?, role=?, status=? WHERE id=?");
    $update->execute([$name, $email, $role, $status, $user_id]);

    // refresh data
    header("Location: view_user.php?id=" . $user_id);
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>View / Edit User — OrientaCore</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
:root{
  --bg:#f4f6f9;
  --card-bg:#fff;
  --accent:#3498db;
  --success:#2ecc71;
  --danger:#e74c3c;
  --warning:#f39c12;
  --muted:#7f8c8d;
  --radius:10px;
  --transition:.25s;
}
*{box-sizing:border-box;margin:0;padding:0;font-family:"Segoe UI",Roboto,sans-serif;}
body{background:var(--bg); color:#2c3e50; line-height:1.5;}
main{max-width:700px;margin:50px auto;padding:0 20px;}
h1{font-size:28px;color:var(--accent);margin-bottom:30px;font-weight:700;}
.card{
  background:var(--card-bg);padding:30px;border-radius:var(--radius);
  box-shadow:0 8px 20px rgba(0,0,0,0.08);transition:transform var(--transition), box-shadow var(--transition);
}
.card:hover{transform:translateY(-2px); box-shadow:0 14px 40px rgba(0,0,0,0.1);}
form .form-group{margin-bottom:20px;}
form label{display:block;font-weight:600;margin-bottom:6px;color:#34495e;}
form input, form select{width:100%;padding:12px 14px;border:1px solid #ccc;border-radius:var(--radius);font-size:14px;transition:border var(--transition);}
form input:focus, form select:focus{border-color:var(--accent);outline:none;}
.btn{
  display:inline-flex;align-items:center;gap:6px;padding:10px 16px;border-radius:var(--radius);
  border:none;font-weight:600;font-size:14px;cursor:pointer;transition:transform var(--transition);
}
.btn:hover{transform:translateY(-2px);}
.btn-success{background:var(--success);color:#fff;}
.btn-secondary{background:#bdc3c7;color:#fff;}
.btn-danger{background:var(--danger);color:#fff;float:right;}
.float-end{float:right;}
.actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:10px;}
@media(max-width:600px){
  main{padding:0 10px;}
  .btn{width:100%;justify-content:center;}
  .float-end{float:none;}
}
</style>
</head>
<body>
<main>
  <h1>View / Edit User</h1>
  <div class="card">
    <form method="POST">
      <div class="form-group">
        <label>Name</label>
        <input type="text" name="name" value="<?= htmlspecialchars($user['name']) ?>" required>
      </div>
      <div class="form-group">
        <label>Email</label>
        <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
      </div>
      <div class="form-group">
        <label>Role</label>
        <select name="role" required>
          <option value="admin" <?= $user['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
          <option value="counsellor" <?= $user['role'] === 'counsellor' ? 'selected' : '' ?>>Counsellor</option>
          <option value="student" <?= $user['role'] === 'student' ? 'selected' : '' ?>>Student</option>
        </select>
      </div>
      <div class="form-group">
        <label>Status</label>
        <select name="status" required>
          <option value="pending" <?= $user['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
          <option value="active" <?= $user['status'] === 'active' ? 'selected' : '' ?>>Active</option>
          <option value="inactive" <?= $user['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
        </select>
      </div>
      <div class="actions">
        <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Save Changes</button>
        <a href="manage_users.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
        <button type="submit" name="delete" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this user?');"><i class="fas fa-trash"></i> Delete User</button>
      </div>
    </form>
  </div>
</main>
</body>
</html>
