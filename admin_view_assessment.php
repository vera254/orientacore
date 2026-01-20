<?php
session_start();
require 'db.php';

// Only admin access
// Only admin or counsellor access
if (
    !isset($_SESSION['user_id']) ||
    !in_array($_SESSION['role'], ['admin', 'counsellor'])
) {
    header("Location: login.php");
    exit;
}

// Handle search query
$search = $_GET['search'] ?? '';
$params = [];
$searchSql = '';

if ($search) {
    $searchSql = "AND (name LIKE ? OR reg_no LIKE ?)";
    $params = ["%$search%", "%$search%"];
}

// Fetch all students
$sql = "SELECT id, name, email, reg_no FROM users WHERE role='student' $searchSql ORDER BY name ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Dashboard - Student Assessments</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
/* ------------------------------
   Global
------------------------------ */
body {
    font-family: 'Inter', sans-serif;
    background: #f0f4f8;
    margin: 0;
    padding: 40px 20px;
    color: #2c3e50;
}

/* ------------------------------
   Container
------------------------------ */
.container {
    max-width: 1200px;
    margin: 0 auto;
}

/* ------------------------------
   Page Title
------------------------------ */
h2 {
    text-align: center;
    font-size: 2.2rem;
    font-weight: 700;
    color: #1e3c72;
    margin-bottom: 50px;
    letter-spacing: 1px;
}

/* ------------------------------
   Search Form
------------------------------ */
form {
    display: flex;
    justify-content: flex-end;
    margin-bottom: 30px;
    gap: 10px;
}

input[type="text"] {
    padding: 12px 15px;
    width: 280px;
    border-radius: 14px;
    border: 1px solid #ccc;
    outline: none;
    font-size: 0.95rem;
    transition: all 0.3s ease;
}

input[type="text"]:focus {
    border-color: #1976d2;
    box-shadow: 0 0 8px rgba(25,118,210,0.3);
}

button {
    padding: 12px 25px;
    border: none;
    border-radius: 14px;
    background: linear-gradient(135deg, #1976d2, #42a5f5);
    color: #fff;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
}

button:hover {
    transform: scale(1.03);
    background: linear-gradient(135deg, #0d47a1, #1e88e5);
}

/* ------------------------------
   Student Cards
------------------------------ */
.student-card {
    background: linear-gradient(135deg, #ffffff, #f5f7fa);
    border-radius: 18px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.08);
    padding: 35px 40px;
    margin-bottom: 40px;
    transition: all 0.3s ease;
}

.student-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 35px rgba(0,0,0,0.12);
}

.student-card h3 {
    margin: 0 0 12px;
    font-size: 1.5rem;
    color: #1e3c72;
}

/* ------------------------------
   Tables
------------------------------ */
table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
    margin-top: 20px;
    font-size: 0.95rem;
    border-radius: 14px;
    overflow: hidden;
}

thead th {
    background: linear-gradient(135deg, #1976d2, #42a5f5);
    color: #fff;
    padding: 15px 20px;
    font-weight: 600;
    text-align: left;
    letter-spacing: 0.5px;
}

tbody td {
    padding: 14px 20px;
    border-bottom: 1px solid #e0e0e0;
    transition: all 0.3s ease;
}

tbody tr:hover td {
    background: #e8f0fe;
}

/* Alternating row colors */
tbody tr:nth-child(odd) td {
    background: #fdfdfd;
}

tbody tr:nth-child(even) td {
    background: #f5f7fa;
}

/* Career vs Behavior Accent */
tbody tr.career td:first-child::before {
    content: "📘 ";
}

tbody tr.behavior td:first-child::before {
    content: "🧠 ";
}

/* ------------------------------
   View Report Button
------------------------------ */
a.view-report {
    display: inline-block;
    padding: 8px 16px;
    text-decoration: none;
    background: linear-gradient(135deg, #42a5f5, #1976d2);
    color: #fff;
    font-weight: 500;
    border-radius: 12px;
    transition: all 0.3s ease;
    white-space: nowrap; /* prevent line break */
}
a.view-report:hover {
    transform: scale(1.05);
    background: linear-gradient(135deg, #1e88e5, #0d47a1);
}

/* ------------------------------
   No Data Styling
------------------------------ */
.no-data {
    text-align: center;
    font-style: italic;
    color: #888;
    padding: 20px 0;
}

/* ------------------------------
   Responsive
------------------------------ */
@media (max-width: 768px) {
    input[type="text"] { width: 100%; }
    form { flex-direction: column; align-items: flex-start; }
    table { font-size: 0.9rem; }
}
</style>
</head>
<body>

<div class="container">
<h2> Student Assessment Report</h2>

<form method="GET">
    <input type="text" name="search" placeholder="Search by name or reg no" value="<?= htmlspecialchars($search) ?>">
    <button type="submit">Search</button>
</form>

<?php if ($students): ?>
<?php foreach ($students as $student): ?>
<div class="student-card">
    <h3><?= htmlspecialchars($student['name']) ?> (<?= htmlspecialchars($student['reg_no']) ?>)</h3>
    <p>Email: <?= htmlspecialchars($student['email']) ?></p>

<?php
// Career result
$stmt = $pdo->prepare("
    SELECT category, total_score, recommendation, created_at
    FROM student_career_results
    WHERE student_id = ?
    ORDER BY created_at DESC
    LIMIT 1
");
$stmt->execute([$student['id']]);
$career = $stmt->fetch(PDO::FETCH_ASSOC);

// Behavior result (latest category)
$stmt = $pdo->prepare("
    SELECT category, SUM(score) AS total_score, MAX(created_at) AS created_at
    FROM behavior_responses
    WHERE user_id = ?
    GROUP BY category
    ORDER BY created_at DESC
    LIMIT 1
");
$stmt->execute([$student['id']]);
$behavior = $stmt->fetch(PDO::FETCH_ASSOC);

if ($behavior) {
    $recStmt = $pdo->prepare("
        SELECT recommendation
        FROM behavior_suggestions
        WHERE category = ?
          AND ? BETWEEN min_score AND max_score
        LIMIT 1
    ");
    $recStmt->execute([$behavior['category'], $behavior['total_score']]);
    $behavior['recommendation'] = $recStmt->fetchColumn() ?: 'No recommendation available';
}
?>

<table>
<thead>
<tr>
    <th>Assessment Category</th>
    <th>Recommendation</th>
    <th>Date</th>
    <th>View Report</th>
</tr>
</thead>
<tbody>

<?php if ($career): ?>
<tr class="career">
    <td>Career Assessment: <?= htmlspecialchars($career['category']) ?></td>
    <td><?= htmlspecialchars($career['recommendation']) ?></td>
    <td><?= htmlspecialchars($career['created_at']) ?></td>
    <td>
        <a class="view-report" href="admin_view_C_Assessment_Result.php?student_id=<?= $student['id'] ?>">View Report</a>
    </td>
</tr>
<?php endif; ?>

<?php if ($behavior): ?>
<tr class="behavior">
    <td>Behavior Assessment: <?= htmlspecialchars($behavior['category']) ?></td>
    <td><?= htmlspecialchars($behavior['recommendation']) ?></td>
    <td><?= htmlspecialchars($behavior['created_at']) ?></td>
    <td>
        <a class="view-report" href="behavior_report.php?student_id=<?= $student['id'] ?>">View Report</a>
    </td>
</tr>
<?php endif; ?>

<?php if (!$career && !$behavior): ?>
<tr>
    <td colspan="4" class="no-data">No assessments completed yet.</td>
</tr>
<?php endif; ?>

</tbody>
</table>
</div>
<?php endforeach; ?>
<?php else: ?>
<p class="no-data">No students found.</p>
<?php endif; ?>

</div>
</body>
</html>
