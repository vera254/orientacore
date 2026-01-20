<?php
session_start();
require 'db.php';

/* ==========================
   AUTH CHECK
========================== */
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
    header("Location: login.php");
    exit;
}

/* ==========================
   DETERMINE STUDENT
========================== */
if (in_array($_SESSION['role'], ['admin', 'counsellor'])) {
    if (!isset($_GET['student_id']) || empty($_GET['student_id'])) {
        die("Student not specified.");
    }
    $user_id = $_GET['student_id'];
} else {
    // student viewing own report
    $user_id = $_SESSION['user_id'];
}


/* ==========================
   FETCH STUDENT INFO
========================== */
$stmt = $pdo->prepare("SELECT name, email FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$student) {
    die("Student not found.");
}

$studentName  = $student['name'];
$studentEmail = $student['email'];

/* ==========================
   FETCH LATEST ASSESSMENT PER CATEGORY
========================== */
$stmt = $pdo->prepare("
    SELECT category, MAX(created_at) AS latest_date
    FROM behavior_responses
    WHERE user_id = ?
    GROUP BY category
");
$stmt->execute([$user_id]);
$latestPerCategory = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!$latestPerCategory) {
    die("No behavior assessment results found.");
}

$behaviorResults = [];

foreach ($latestPerCategory as $cat) {
    $category   = $cat['category'];
    $latestDate = $cat['latest_date'];

    // Fetch responses for this category at latest date
    $stmt = $pdo->prepare("
        SELECT bq.question_text, br.score
        FROM behavior_responses br
        JOIN behavior_questions bq ON br.question_id = bq.id
        WHERE br.user_id = ? AND br.category = ? AND br.created_at = ?
        ORDER BY bq.id
    ");
    $stmt->execute([$user_id, $category, $latestDate]);
    $responses = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $totalScore = array_sum(array_column($responses, 'score'));

    // Fetch behavior trait & recommendation from behavior_suggestions table if exists
    $stmt = $pdo->prepare("
        SELECT behavior_trait, recommendation
        FROM behavior_suggestions
        WHERE category = ? AND ? BETWEEN min_score AND max_score
        LIMIT 1
    ");
    $stmt->execute([$category, $totalScore]);
    $rec = $stmt->fetch(PDO::FETCH_ASSOC);

    $behaviorResults[] = [
        'category'       => $category,
        'total_score'    => $totalScore,
        'responses'      => $responses,
        'behavior_trait' => $rec['behavior_trait'] ?? 'N/A',
        'recommendation' => $rec['recommendation'] ?? 'No recommendation available',
        'created_at'     => $latestDate
    ];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Behavior Assessment Report - <?= htmlspecialchars($studentName) ?></title>
<style>
body { font-family: "Segoe UI", Arial, sans-serif; margin: 40px; line-height: 1.6; color: #333; }
.header { text-align: center; border-bottom: 2px solid #007BFF; padding-bottom: 15px; margin-bottom: 30px; }
.header img { width: 80px; margin-bottom: 10px; }
.student-info { background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 25px; }
.category-card { background: #f9fbff; padding: 20px; border-radius: 10px; margin-bottom: 30px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
.category-card h3 { color: #1976d2; margin-top: 0; }
.highlight { background: #e9f5ff; padding: 12px; border-radius: 8px; margin-top: 10px; }
.print-btn { padding: 10px 20px; background: #007BFF; color: #fff; border: none; border-radius: 6px; cursor: pointer; }
.print-btn:hover { background: #0056b3; }
@media print { .print-btn { display: none; } }
</style>
</head>

<body>

<div class="header">
    <img src="logo.JPG" alt="Logo">
    <h1>OrientaCore Behavior Assessment Report</h1>
    <p><em>Comprehensive Behavioral Analysis</em></p>
</div>

<div class="student-info">
    <p><strong>Name:</strong> <?= htmlspecialchars($studentName) ?></p>
    <p><strong>Email:</strong> <?= htmlspecialchars($studentEmail) ?></p>
</div>

<?php foreach ($behaviorResults as $res): ?>
<div class="category-card">
    <h3>Category: <?= htmlspecialchars($res['category']) ?></h3>
    <p><strong>Date of Assessment:</strong> <?= htmlspecialchars($res['created_at']) ?></p>
    <p><strong>Total Score:</strong> <?= htmlspecialchars($res['total_score']) ?></p>

    <h4>Student Responses:</h4>
    <ul>
        <?php foreach ($res['responses'] as $r): ?>
            <li>
                <strong><?= htmlspecialchars($r['question_text']) ?></strong>
                — Score: <?= htmlspecialchars($r['score']) ?>
            </li>
        <?php endforeach; ?>
    </ul>

    <h4>Behavior Trait:</h4>
    <div class="highlight"><strong><?= htmlspecialchars($res['behavior_trait']) ?></strong></div>

    <h4>Behavior Recommendation:</h4>
    <div class="highlight"><?= nl2br(htmlspecialchars($res['recommendation'])) ?></div>
</div>
<?php endforeach; ?>

<p><em>Generated by OrientaCore Behavior Guidance System</em></p>
<button class="print-btn" onclick="window.print()">🖨 Print / Save as PDF</button>

</body>
</html>
