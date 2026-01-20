<?php
session_start();
require_once "db.php";

// --------------------------
// AUTH CHECK
// --------------------------
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
    header("Location: login.php");
    exit;
}

$userId = $_SESSION['user_id'];
$userRole = $_SESSION['role'];

// --------------------------
// DETERMINE STUDENT TO VIEW
// --------------------------
$studentId = null;

if ($userRole === 'student') {
    // Student sees their own progress
    $studentId = $userId;
} elseif (in_array($userRole, ['counsellor', 'admin'])) {
    // Admins/counsellors need ?id=STUDENT_ID
    if (!isset($_GET['id'])) {
        // Show student selection list
        $stmt = $pdo->query("SELECT id, name, reg_no FROM users WHERE role='student' ORDER BY name");
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo "<h2>Select a student to view progress</h2><ul>";
        foreach ($students as $s) {
            echo "<li><a href='student_progress.php?id={$s['id']}'>" 
                . htmlspecialchars($s['name']) . " ({$s['reg_no']})</a></li>";
        }
        echo "</ul>";
        exit;
    } else {
        $studentId = (int)$_GET['id'];

        // Optional: Verify student exists
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id=? AND role='student'");
        $stmt->execute([$studentId]);
        $student = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$student) {
            die("Invalid student selected.");
        }
    }
} else {
    die("You do not have permission to view this page.");
}

// --------------------------
// FETCH STUDENT STATS
// --------------------------
function getStudentStats($pdo, $studentId) {
    $stats = [];

    // Example: Sessions
    $stmt = $pdo->prepare("SELECT COUNT(*) AS total, SUM(status='Pending') AS pending FROM sessions WHERE student_id=?");
    $stmt->execute([$studentId]);
    $stats['sessions'] = $stmt->fetch(PDO::FETCH_ASSOC);

    // Example: Latest Career Assessment
    $stmt = $pdo->prepare("SELECT * FROM career_assessments WHERE user_id=? ORDER BY created_at DESC LIMIT 1");
    $stmt->execute([$studentId]);
    $stats['career_assessment'] = $stmt->fetch(PDO::FETCH_ASSOC);

    // Example: Latest Behavior Response (by category)
    $stmt = $pdo->prepare("SELECT category, score FROM behavior_responses WHERE user_id=? ORDER BY created_at DESC");
    $stmt->execute([$studentId]);
    $stats['behavior_responses'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    return $stats;
}

$stats = getStudentStats($pdo, $studentId);

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Student Progress</title>
<style>
body{font-family:Arial,sans-serif;padding:20px;background:#f4f4f4;}
.card{background:#fff;padding:20px;margin-bottom:20px;border-radius:8px;box-shadow:0 4px 10px rgba(0,0,0,0.1);}
h2{margin-bottom:15px;}
</style>
</head>
<body>

<h1>Student Progress</h1>

<div class="card">
<h2>Sessions</h2>
<p>Pending: <?= $stats['sessions']['pending'] ?? 0 ?> / Total: <?= $stats['sessions']['total'] ?? 0 ?></p>
</div>

<div class="card">
<h2>Latest Career Assessment</h2>
<?php if($stats['career_assessment']): ?>
<p>Score: <?= htmlspecialchars($stats['career_assessment']['score']) ?></p>
<p>Result: <?= htmlspecialchars($stats['career_assessment']['result']) ?></p>
<p>Date: <?= $stats['career_assessment']['created_at'] ?></p>
<?php else: ?>
<p>No career assessments found.</p>
<?php endif; ?>
</div>

<div class="card">
<h2>Latest Behavior Responses</h2>
<?php if($stats['behavior_responses']): ?>
<ul>
<?php foreach($stats['behavior_responses'] as $b): ?>
<li><?= htmlspecialchars($b['category']) ?>: <?= htmlspecialchars($b['score']) ?></li>
<?php endforeach; ?>
</ul>
<?php else: ?>
<p>No behavior responses found.</p>
<?php endif; ?>
</div>

</body>
</html>
