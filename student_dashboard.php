<?php
session_start();
require 'db.php'; // Database connection

// Redirect if not logged in or not student
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php");
    exit;
}

$userId = $_SESSION['user_id'];

// Handle AJAX request to mark notifications as seen
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_notif_seen'])) {
    $stmt = $pdo->prepare("UPDATE sessions SET notified=1 WHERE student_id=? AND status='approved' AND notified=0");
    $stmt->execute([$userId]);
    echo json_encode(['success' => true]);
    exit;
}

// Fetch student info
$stmt = $pdo->prepare("SELECT name, email, profile_pic FROM users WHERE id = ?");
$stmt->execute([$userId]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);

$studentName  = $student['name'] ?? 'Student';
$studentEmail = $student['email'] ?? 'student@example.com';
$studentPic   = $student['profile_pic'] ?? 'cou_pro.JPG';

// Fetch student stats
$totalAssessmentsStmt = $pdo->prepare("SELECT COUNT(*) FROM career_assessments WHERE user_id = ?");
$totalAssessmentsStmt->execute([$userId]);
$totalAssessments = (int)$totalAssessmentsStmt->fetchColumn();

// Fetch last 5 sessions
$sessionsStmt = $pdo->prepare("
    SELECT s.id, s.session_date, s.mode, s.status, s.notified, u.name AS counsellor_name
    FROM sessions s 
    JOIN users u ON s.counsellor_id = u.id
    WHERE s.student_id = ? 
    ORDER BY s.session_date DESC 
    LIMIT 5
");
$sessionsStmt->execute([$userId]);
$recentSessions = $sessionsStmt->fetchAll(PDO::FETCH_ASSOC);

// Count pending notifications (approved but not yet seen)
$pendingNotifs = 0;
foreach ($recentSessions as $s) {
    if ($s['status'] === 'approved' && $s['notified'] == 0) $pendingNotifs++;
}

// Helper for active links
function isActive($file) {
    return basename($_SERVER['PHP_SELF']) === $file ? 'active' : '';
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>Student Dashboard — OrientaCore</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
<style>
:root{--sidebar-bg:#1f2d3d;--accent:#3498db;--muted:#7f8c8d;--card-radius:10px;--transition:0.18s ease;}
*{box-sizing:border-box;}
body{margin:0;font-family:"Segoe UI",Roboto,Helvetica,Arial,sans-serif;background:#f4f6f9;color:#2c3e50;}
.sidebar{width:240px;background:linear-gradient(180deg,var(--sidebar-bg),#16232b);color:#fff;height:100vh;position:fixed;left:0;top:0;padding:20px 14px;display:flex;flex-direction:column;gap:18px;z-index:50;}
.brand{display:flex;align-items:center;gap:10px;margin-bottom:6px;}
.brand img.logo{width:40px;height:40px;border-radius:8px;object-fit:cover;}
.brand h3{margin:0;font-size:18px;font-weight:600;}
.profile{display:flex;gap:10px;align-items:center;padding:8px;border-radius:8px;background: rgba(255,255,255,0.03);}
.profile img{width:46px;height:46px;border-radius:50%;object-fit:cover;border:2px solid rgba(255,255,255,0.08);}
.profile .meta{font-size:13px;}
.profile .meta .name{font-weight:600;}
.profile .meta .email{color: rgba(255,255,255,0.75);font-size:12px;margin-top:3px;}
nav.menu{display:flex;flex-direction:column;gap:6px;margin-top:6px;flex:1;}
nav.menu a{display:flex;align-items:center;gap:12px;color:rgba(255,255,255,0.9);padding:10px 12px;text-decoration:none;border-radius:8px;transition:background var(--transition), transform var(--transition);font-weight:500;}
nav.menu a i{width:18px;text-align:center;font-size:16px;color:rgba(255,255,255,0.95);}
nav.menu a:hover{background: rgba(255,255,255,0.04);transform:translateX(4px);}
nav.menu a.active{background: linear-gradient(90deg, rgba(255,255,255,0.06), rgba(255,255,255,0.03));}
.sidebar form{margin-top:auto;}
.sidebar-logout{width:100%;padding:10px;border-radius:8px;background:#e74c3c;color:white;border:none;font-weight:600;cursor:pointer;display:flex;gap:8px;align-items:center;justify-content:center;transition: background var(--transition), transform var(--transition);}
.sidebar-logout:hover{background:#c43b2f;transform: translateY(-2px);}
.main{margin-left:240px;padding:20px;min-height:100vh;position:relative;z-index:1;}

/* TOPBAR */
header.topbar{display:flex;justify-content:space-between;align-items:center;padding:14px 20px;border-radius:10px;background: linear-gradient(90deg,#fff,#fbfdff);box-shadow:0 6px 18px rgba(15,35,55,0.06);margin-bottom:18px;gap:12px;}
.topbar-left h1{margin:0;font-size:20px;font-weight:700;}
.topbar-left p{margin:2px 0 0 0;font-size:14px;color:#556;}
.topbar-right{display:flex;align-items:center;gap:12px;}
.topbar-right img{width:40px;height:40px;border-radius:50%;object-fit:cover;}
.topbar-right .info{display:flex;flex-direction:column;}
.topbar-right .info .name{font-weight:600;font-size:14px;}
.topbar-right .info .email{font-size:12px;color:#777;}
.notifications{position:relative;}
.notif-btn{background:transparent;border:0;cursor:pointer;font-size:18px;padding:8px;border-radius:8px;color:var(--muted);position:relative;display:flex;align-items:center;}
.notif-badge{background:#e74c3c;color:white;font-size:11px;padding:3px 7px;border-radius:999px;position:absolute;top:0;right:0;}
.notif-panel{position:absolute;right:0;top:42px;width:320px;background:white;border-radius:8px;box-shadow:0 10px 30px rgba(15,35,55,0.12);overflow:auto;max-height:400px;display:none;z-index:100;}
.notif-panel.active{display:block;}
.notif-panel .item{padding:12px;border-bottom:1px solid #f1f3f5;display:flex;gap:10px;align-items:center;}
.notif-panel .item .icon{width:38px;height:38px;border-radius:8px;display:flex;align-items:center;justify-content:center;color:white;}
.notif-panel .item .text{font-size:13px;color:#2c3e50;}
.notif-panel .item:last-child{border-bottom:none;}

/* CARDS */
.cards{display:grid;grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));gap:16px;margin-bottom:18px;}
.card{border-radius: var(--card-radius);padding:16px;color:white;display:flex;gap:12px;align-items:center;justify-content:space-between;box-shadow: 0 6px 18px rgba(15,35,55,0.06);transition: transform var(--transition), box-shadow var(--transition);}
.card:hover{transform: translateY(-6px);box-shadow: 0 14px 40px rgba(15,35,55,0.12);}
.card .left{display:flex;gap:12px;align-items:center;}
.card .left i{font-size:28px;opacity:0.95;}
.card .left .meta{text-align:left;}
.card .left .meta .num{font-size:20px;font-weight:700;}
.card .left .meta .label{font-size:13px;opacity:0.95;}
.card .action{font-size:12px;opacity:0.9;}
.students{background: linear-gradient(135deg,#2f80ed,#56ccf2);}
.pending{background: linear-gradient(135deg,#f2994a,#f2c94c);color:#222;}
.users{background: linear-gradient(135deg,#6a3093,#a044ff);}
.card-table{background:white;border-radius:10px;padding:12px;box-shadow: 0 8px 24px rgba(15,35,55,0.06);}
table.recent{width:100%;border-collapse:collapse;font-size:14px;}
table.recent thead th{padding:10px;text-align:left;background:#f7fafc;color:#34495e;font-weight:700;}
table.recent td{padding:10px;border-bottom:1px solid #f1f3f5;}
.badge{padding:6px 10px;border-radius:999px;font-size:12px;font-weight:600;display:inline-block;}
.badge.success{background:#2ecc71;color:white;}
.badge.pending{background:#f39c12;color:white;}
</style>
</head>
<body>
<aside class="sidebar">
  <div class="brand">
    <img src="logo.jpg" alt="logo" class="logo">
    <h3>OrientaCore</h3>
  </div>
 
  <nav class="menu">
    <a href="student_dashboard.php" class="<?= isActive('student_dashboard.php') ?>"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
    <a href="assessment_test.php" class="<?= isActive('assessment_test.php') ?>"><i class="fas fa-clipboard-check"></i> Take Assessment</a>
    <a href="student_view_report.php" class="<?= isActive('student_view_report.php') ?>"><i class="fas fa-chart-line"></i> My Reports</a>
    <a href="student_book_session.php" class="<?= isActive('student_book_session.php') ?>"><i class="fas fa-calendar-check"></i> Book Session</a>
    <a href="profile.php" class="<?= isActive('profile.php') ?>"><i class="fas fa-user"></i> Profile</a>
    <form action="logout.php" method="post"><button type="submit" class="sidebar-logout"><i class="fas fa-sign-out-alt"></i> Logout</button></form>
  </nav>
</aside>

<main class="main">
<header class="topbar">
  <div class="topbar-left">
    <h1>Student Dashboard</h1>
    <p>View your assessments, sessions & reports</p>
  </div>

  <div class="topbar-right">
    <div class="notifications">
      <button class="notif-btn" id="notifToggle" title="Notifications">
        <i class="fas fa-bell"></i>
        <?php if($pendingNotifs>0): ?>
          <span class="notif-badge"><?= $pendingNotifs ?></span>
        <?php endif; ?>
      </button>
      <div class="notif-panel" id="notifPanel" aria-hidden="true">
        <?php if($pendingNotifs>0): foreach($recentSessions as $s): 
          if($s['status']=='approved' && $s['notified']==0): ?>
            <div class="item">
              <div class="icon" style="background:#f39c12"><i class="fas fa-check-circle"></i></div>
              <div class="text">
                <strong>Session with <?= htmlspecialchars($s['counsellor_name']) ?> approved</strong>
                <div style="font-size:12px;color:#556; margin-top:6px;">Scheduled on <?= htmlspecialchars($s['session_date']) ?></div>
              </div>
            </div>
        <?php endif; endforeach; else: ?>
          <div class="item">
            <div class="icon" style="background:#56ccf2"><i class="fas fa-info-circle"></i></div>
            <div class="text">No new notifications</div>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <img src="<?= htmlspecialchars($studentPic) ?>" alt="avatar">
    <div class="info">
      <div class="name"><?= htmlspecialchars($studentName) ?></div>
      <div class="email"><?= htmlspecialchars($studentEmail) ?></div>
    </div>
  </div>
</header>

<section class="cards">
  <div class="card students">
    <div class="left">
      <i class="fas fa-clipboard-check"></i>
      <div class="meta">
        <div class="num"><?= $totalAssessments ?></div>
        <div class="label">Total Assessments</div>
      </div>
    </div>
    <div class="action"><a href="assessment_test.php" style="color:inherit;text-decoration:none;font-size:13px;">Take</a></div>
  </div>

  <div class="card pending">
    <div class="left">
      <i class="fas fa-hourglass-half"></i>
      <div class="meta">
        <div class="num"><?= count($recentSessions) ?></div>
        <div class="label">Recent Sessions</div>
      </div>
    </div>
    <div class="action"><a href="student_book_session.php" style="color:inherit;text-decoration:none;font-size:13px;">Book</a></div>
  </div>
</section>

<section class="card-table">
  <h2>Recent Sessions</h2>
  <div style="overflow:auto;">
    <table class="recent">
      <thead><tr><th>ID</th><th>Counsellor</th><th>Date</th><th>Status</th></tr></thead>
      <tbody>
        <?php if($recentSessions): foreach($recentSessions as $s): ?>
          <tr>
            <td><?= $s['id'] ?></td>
            <td><?= htmlspecialchars($s['counsellor_name']) ?></td>
            <td><?= htmlspecialchars($s['session_date']) ?></td>
            <td><span class="badge <?= $s['status']=='open'?'pending':'success' ?>"><?= ucfirst($s['status']) ?></span></td>
          </tr>
        <?php endforeach; else: ?>
          <tr><td colspan="4" style="text-align:center;padding:20px;">No recent sessions</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

</main>

<script>
// Notification toggle with AJAX
const notifToggle = document.getElementById('notifToggle');
const notifPanel = document.getElementById('notifPanel');
const notifBadge = document.querySelector('.notif-badge');

if(notifToggle && notifPanel){
  notifToggle.addEventListener('click', (e)=>{
    e.stopPropagation();
    notifPanel.classList.toggle('active');

    if(notifPanel.classList.contains('active') && notifBadge){
      fetch('student_dashboard.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'mark_notif_seen=1'
      })
      .then(res => res.json())
      .then(data => {
        if(data.success){
          notifBadge.remove();
        }
      })
      .catch(err => console.error('Error:', err));
    }
  });

  document.addEventListener('click', (e)=>{
    if(!notifPanel.contains(e.target) && e.target !== notifToggle){
      notifPanel.classList.remove('active');
    }
  });

  document.addEventListener('keydown', (e)=>{
    if(e.key === "Escape") notifPanel.classList.remove('active');
  });
}
</script>
</body>
</html>
