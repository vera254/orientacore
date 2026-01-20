<?php
session_start();
require 'db.php';

// Ensure student is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php");
    exit;
}

// Define 4 main behavior categories
$behaviorCategories = [
    "Emotional",
    "Social",
    "Academic",
    "Disciplinary"
];

// Behavior interpretation based on score
function getBehaviorInterpretation($category, $score) {
    $maxScore = 25; // assume 5 questions x 5 points
    $percentage = ($score / $maxScore) * 100;

    if ($percentage >= 80) {
        return "Excellent $category behavior.";
    } elseif ($percentage >= 60) {
        return "Good $category behavior, minor areas to improve.";
    } elseif ($percentage >= 40) {
        return "Average $category behavior, needs improvement.";
    } else {
        return "Poor $category behavior, intervention recommended.";
    }
}

// Get selected category from GET
$selectedCategory = $_GET['category'] ?? null;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['category'])) {
    $userId = $_SESSION['user_id'];
    $category = $_POST['category'];
    $totalScore = 0;

    // Delete previous responses for this category (optional)
    $stmtDel = $pdo->prepare("DELETE FROM behavior_responses WHERE user_id=? AND category=? AND question_id IS NOT NULL");
    $stmtDel->execute([$userId, $category]);

    // Loop through POSTed responses
    foreach ($_POST as $key => $value) {
        if (strpos($key, 'q') === 0) {
            $questionId = (int)substr($key, 1);
            $score = match ($value) {
                'A' => 5,
                'B' => 4,
                'C' => 2,
                'D' => 1,
                default => 0
            };
            $totalScore += $score;

            // Insert response
            $stmt = $pdo->prepare("INSERT INTO behavior_responses (user_id, question_id, category, score, created_at) VALUES (?, ?, ?, ?, NOW())");
            $stmt->execute([$userId, $questionId, $category, $score]);
        }
    }

    // Insert category total and recommendation
    $recommendation = getBehaviorInterpretation($category, $totalScore);
    $stmtCat = $pdo->prepare("INSERT INTO behavior_responses (user_id, category, total_score, recommendation, created_at) VALUES (?, ?, ?, ?, NOW())");
    $stmtCat->execute([$userId, $category, $totalScore, $recommendation]);

    // Redirect to behavior report after submission
    header("Location: behavior_report.php");
    exit;
}

// Fetch questions from database for selected category
$questions = [];
if ($selectedCategory) {
    $stmt = $pdo->prepare("SELECT * FROM behavior_questions WHERE category=? ORDER BY id ASC");
    $stmt->execute([$selectedCategory]);
    $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Behavior Assessment</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">
<style>
body { font-family: 'Inter', sans-serif; background: #f8f9fa; margin: 0; padding: 0; text-align: center; }
.container { width: 90%; max-width: 900px; margin: 30px auto; background: #fff; border-radius: 10px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); padding: 30px; }
h1, h2 { color: #1976d2; }
fieldset { border: 1px solid #ddd; border-radius: 8px; padding: 20px; margin-bottom: 25px; text-align: left; }
label { display: block; margin-left: 20px; cursor: pointer; }
.submit-btn, button { display: block; width: 100%; background: #1976d2; color: #fff; font-weight: 600; border: none; border-radius: 8px; padding: 12px; cursor: pointer; transition: background 0.3s; margin-top: 15px; }
.submit-btn:hover, button:hover { background: #0d47a1; }
select { padding: 10px; font-size: 16px; margin-top: 20px; width: 100%; border-radius: 8px; border: 1px solid #ccc; }
a.career-link { color: #1976d2; font-weight: 600; text-decoration: none; }
a.career-link:hover { text-decoration: underline; }
.latest-results { text-align: left; margin-top: 30px; }
.latest-results h3 { color: #1976d2; margin-bottom: 10px; }
.latest-results ul { list-style: none; padding: 0; }
.latest-results li { padding: 8px 0; border-bottom: 1px solid #eee; }
</style>
</head>
<body>
<div class="container">
    <h1>Take Behavior Assessment</h1>
    <p>Or take the <a href="assessment_test.php" class="career-link">Career Assessment</a></p>

    <?php if (!$selectedCategory): ?>
        <p>Please select a behavior category:</p>
        <form method="GET">
            <select name="category" required>
                <option value="">-- Select Category --</option>
                <?php foreach ($behaviorCategories as $cat): ?>
                    <option value="<?= htmlspecialchars($cat) ?>"><?= htmlspecialchars($cat) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit">Start Assessment</button>
        </form>
    <?php elseif (empty($questions)): ?>
        <p>No questions available for this category yet.</p>
    <?php else: ?>
        <form method="POST">
            <input type="hidden" name="category" value="<?= htmlspecialchars($selectedCategory) ?>">
            <?php foreach ($questions as $q): ?>
                <fieldset>
                    <legend><?= htmlspecialchars($q['question_text']) ?></legend>
                    <label><input type="radio" name="q<?= $q['id'] ?>" value="A" required> <?= htmlspecialchars($q['option_a']) ?></label>
                    <label><input type="radio" name="q<?= $q['id'] ?>" value="B"> <?= htmlspecialchars($q['option_b']) ?></label>
                    <label><input type="radio" name="q<?= $q['id'] ?>" value="C"> <?= htmlspecialchars($q['option_c']) ?></label>
                    <label><input type="radio" name="q<?= $q['id'] ?>" value="D"> <?= htmlspecialchars($q['option_d']) ?></label>
                </fieldset>
            <?php endforeach; ?>
            <button type="submit" class="submit-btn">Submit Assessment</button>
        </form>
    <?php endif; ?>
</div>
</body>
</html>
