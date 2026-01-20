<?php
session_start();
require_once "db.php";

if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'counsellor'])) {
    header("Location: login.php");
    exit;
}

if (isset($_GET['action'], $_GET['id'])) {
    $id = (int)$_GET['id'];
    $action = $_GET['action'];
    $map = ['approve'=>'approved','reject'=>'rejected','activate'=>'active','deactivate'=>'inactive'];
    if(isset($map[$action])){
        $stmt=$pdo->prepare("UPDATE users SET status=? WHERE id=?");
        $stmt->execute([$map[$action], $id]);
        header("Location: manage_users.php");
        exit;
    }
}

$filter_role = $_GET['role'] ?? '';
$filter_status = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';

$sql = "SELECT * FROM users WHERE 1=1";
$params = [];
if($filter_role){ $sql.=" AND role=?"; $params[]=$filter_role; }
if($filter_status){ $sql.=" AND status=?"; $params[]=$filter_status; }
if($search){ 
    $sql.=" AND (name LIKE ? OR reg_no LIKE ? OR email LIKE ?)";
    $params[]="%$search%"; $params[]="%$search%"; $params[]="%$search%";
}
$stmt=$pdo->prepare($sql);
$stmt->execute($params);
$users=$stmt->fetchAll(PDO::FETCH_ASSOC);

// Stats
$totalUsers = count($users);
$pendingUsers = count(array_filter($users, fn($u)=>$u['status']=='pending'));
$activeUsers = count(array_filter($users, fn($u)=>$u['status']=='active' || $u['status']=='approved'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Users — OrientaCore</title>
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
main{max-width:1200px;margin:40px auto;padding:0 20px;}
.topbar h1{font-size:28px;color:var(--accent);margin-bottom:25px;font-weight:700;}
.filter-form{display:flex;gap:12px;flex-wrap:wrap;margin-bottom:30px;}
.filter-form input,.filter-form select,.filter-form button{
  padding:10px 16px;border-radius:var(--radius);border:1px solid #ccc;font-size:14px;
  transition:border var(--transition);
}
.filter-form input:focus,.filter-form select:focus{border-color:var(--accent);outline:none;}
.filter-form button{
  background:var(--accent); color:#fff; border:none; cursor:pointer; font-weight:600; display:flex;align-items:center;gap:6px;
}
.filter-form button:hover{background:#2980b9;}
.stats{display:flex;gap:20px;flex-wrap:wrap;margin-bottom:40px;}
.stat-card{flex:1;min-width:220px;background:var(--card-bg);padding:25px 20px;border-radius:var(--radius);
  box-shadow:0 8px 20px rgba(0,0,0,0.08);text-align:center;transition:transform var(--transition),box-shadow var(--transition);}
.stat-card:hover{transform:translateY(-5px);box-shadow:0 14px 40px rgba(0,0,0,0.1);}
.stat-card .num{font-size:32px;font-weight:700;color:var(--accent);}
.stat-card .label{font-size:14px;color:var(--muted);margin-top:6px;}
.table-container{background:var(--card-bg);padding:20px;border-radius:var(--radius);box-shadow:0 8px 20px rgba(0,0,0,0.08);overflow-x:auto;}
table{width:100%;border-collapse:collapse;}
thead{background:#f7f7f7;}
th,td{padding:14px 12px;text-align:left;border-bottom:1px solid #eee;}
tbody tr:hover{background:#f9f9f9;}
.status{padding:6px 12px;border-radius:50px;font-size:12px;font-weight:600;text-transform:capitalize;}
.status.approved,.status.active{background:var(--success);color:#fff;}
.status.pending{background:var(--warning);color:#fff;}
.status.rejected,.status.inactive{background:var(--danger);color:#fff;}
.actions a{text-decoration:none;padding:6px 10px;border-radius:var(--radius);color:#fff;font-size:12px;font-weight:600;margin-right:4px;display:inline-flex;align-items:center;justify-content:center;transition:transform var(--transition);}
.actions a.approve{background:var(--success);}
.actions a.reject{background:var(--danger);}
.actions a.activate{background:var(--accent);}
.actions a.deactivate{background:var(--warning);}
.actions a.view{background:var(--muted);}
.actions a:hover{transform:translateY(-2px);}
@media(max-width:768px){
  .filter-form{flex-direction:column;}
  .filter-form input,.filter-form select,.filter-form button{width:100%;}
  .stats{flex-direction:column;gap:15px;}
}
</style>
</head>
<body>
<main>
  <div class="topbar"><h1>Manage Users</h1></div>

  <form class="filter-form" method="get">
    <input type="text" name="search" placeholder="Search by name, reg no, email" value="<?= htmlspecialchars($search) ?>">
    <select name="role">
      <option value="">All Roles</option>
      <option value="admin" <?= $filter_role==='admin'?'selected':'' ?>>Admin</option>
      <option value="counsellor" <?= $filter_role==='counsellor'?'selected':'' ?>>Counsellor</option>
      <option value="student" <?= $filter_role==='student'?'selected':'' ?>>Student</option>
    </select>
    <select name="status">
      <option value="">All Status</option>
      <option value="pending" <?= $filter_status==='pending'?'selected':'' ?>>Pending</option>
      <option value="approved" <?= $filter_status==='approved'?'selected':'' ?>>Approved</option>
      <option value="rejected" <?= $filter_status==='rejected'?'selected':'' ?>>Rejected</option>
      <option value="active" <?= $filter_status==='active'?'selected':'' ?>>Active</option>
      <option value="inactive" <?= $filter_status==='inactive'?'selected':'' ?>>Inactive</option>
    </select>
    <button type="submit"><i class="fas fa-filter"></i> Filter</button>
  </form>

  <div class="stats">
    <div class="stat-card"><div class="num"><?= $totalUsers ?></div><div class="label">Total Users</div></div>
    <div class="stat-card"><div class="num"><?= $pendingUsers ?></div><div class="label">Pending Users</div></div>
    <div class="stat-card"><div class="num"><?= $activeUsers ?></div><div class="label">Active/Approved Users</div></div>
  </div>

  <div class="table-container">
    <table>
      <thead>
        <tr>
          <th>ID</th>
          <th>Reg No</th>
          <th>Name</th>
          <th>Email</th>
          <th>Role</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if($users): foreach($users as $user): ?>
        <tr>
          <td><?= $user['id'] ?></td>
          <td><?= htmlspecialchars($user['reg_no']) ?></td>
          <td><?= htmlspecialchars($user['name']) ?></td>
          <td><?= htmlspecialchars($user['email']) ?></td>
          <td><?= htmlspecialchars($user['role']) ?></td>
          <td><span class="status <?= $user['status'] ?>"><?= $user['status'] ?></span></td>
          <td class="actions">
            <?php if($user['status']=='pending'): ?>
              <a href="?action=approve&id=<?= $user['id'] ?>" class="approve"><i class="fas fa-check"></i></a>
              <a href="?action=reject&id=<?= $user['id'] ?>" class="reject"><i class="fas fa-times"></i></a>
            <?php elseif($user['status']=='approved'||$user['status']=='active'): ?>
              <a href="?action=deactivate&id=<?= $user['id'] ?>" class="deactivate"><i class="fas fa-ban"></i></a>
            <?php elseif($user['status']=='inactive'||$user['status']=='rejected'): ?>
              <a href="?action=activate&id=<?= $user['id'] ?>" class="activate"><i class="fas fa-check-circle"></i></a>
            <?php endif; ?>
            <a href="view_user.php?id=<?= $user['id'] ?>" class="view"><i class="fas fa-eye"></i></a>
          </td>
        </tr>
        <?php endforeach; else: ?>
        <tr><td colspan="7" style="text-align:center;color:var(--muted);">No users found</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</main>
</body>
</html>
