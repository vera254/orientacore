<?php
session_start();
require 'db.php'; // must create $pdo (PDO instance)

/* =========================
   AUTH: STUDENT ONLY
========================= */
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php");
    exit;
}

$student_id = $_SESSION['user_id'];
$errors = [];
$success = '';

/* =========================
   FETCH ACTIVE COUNSELLORS
========================= */
$cStmt = $pdo->prepare("
    SELECT id, name, email, reg_no
    FROM users
    WHERE role = 'counsellor'
      AND status = 'active'
    ORDER BY name
");
$cStmt->execute();
$counsellors = $cStmt->fetchAll(PDO::FETCH_ASSOC);

/* =========================
   HANDLE BOOKING
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $counsellor_id    = intval($_POST['counsellor_id'] ?? 0);
    $session_date_raw = trim($_POST['session_date'] ?? '');
    $mode             = trim($_POST['mode'] ?? '');
    $notes            = trim($_POST['notes'] ?? '');
    $action_plan      = trim($_POST['action_plan'] ?? '');

    // Validation
    if ($counsellor_id <= 0) {
        $errors[] = "Please select a counsellor.";
    }

    if (!$session_date_raw) {
        $errors[] = "Please select a session date and time.";
    } else {
        $dt = date_create($session_date_raw);
        if (!$dt) {
            $errors[] = "Invalid date format.";
        } else {
            $session_date = $dt->format('Y-m-d H:i:s');
        }
    }

    if (!$mode) {
        $errors[] = "Please select session mode.";
    }

    /* =========================
       SAVE SESSION
    ========================= */
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO sessions
                (student_id, counsellor_id, session_date, mode, notes, action_plan, status, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW(), NOW())
            ");
            $stmt->execute([
                $student_id,
                $counsellor_id,
                $session_date,
                $mode,
                $notes,
                $action_plan
            ]);

            $session_id = $pdo->lastInsertId();

            /* =========================
               NOTIFICATIONS
            ========================= */

            // Student name
            $nameStmt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
            $nameStmt->execute([$student_id]);
            $studentName = $nameStmt->fetchColumn() ?: 'A student';

            // Counsellor notification
            $cMsg = "New counselling session requested by {$studentName} on " .
                    date('M d, Y h:i A', strtotime($session_date));

            $notifC = $pdo->prepare("
                INSERT INTO notifications (user_id, user_type, message, is_read, created_at)
                VALUES (?, 'counsellor', ?, 0, NOW())
            ");
            $notifC->execute([$counsellor_id, $cMsg]);

            // Admin notifications
            $adminMsg = "New counselling session request by {$studentName} (Session ID: {$session_id}).";
            $admins = $pdo->query("
                SELECT id FROM users
                WHERE role = 'admin' AND status = 'active'
            ")->fetchAll(PDO::FETCH_ASSOC);

            $notifA = $pdo->prepare("
                INSERT INTO notifications (user_id, user_type, message, is_read, created_at)
                VALUES (?, 'admin', ?, 0, NOW())
            ");

            foreach ($admins as $admin) {
                $notifA->execute([$admin['id'], $adminMsg]);
            }

            $success = "Session requested successfully. Await approval.";

        } catch (PDOException $e) {
            error_log($e->getMessage());
            $errors[] = "Failed to book session. Please try again.";
        }
    }
}
?>

<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Book Counselling Session</title>
    <style>
        body { font-family: Arial; max-width: 800px; margin: 20px auto; }
        label { font-weight: 600; display: block; margin-top: 12px; }
        input, select, textarea {
            width: 100%; padding: 8px; margin-top: 6px;
            border: 1px solid #ccc; border-radius: 5px;
        }
        .btn {
            margin-top: 15px; padding: 10px;
            background: #2c7be5; color: #fff;
            border: none; border-radius: 6px;
            cursor: pointer;
        }
        .error { background: #fdecea; padding: 10px; margin-bottom: 10px; }
        .success { background: #e6ffed; padding: 10px; margin-bottom: 10px; }
    </style>
</head>
<body>

<h2>Book a Counselling Session</h2>

<?php if ($errors): ?>
<div class="error">
    <?php foreach ($errors as $e): ?>
        <div><?= htmlspecialchars($e) ?></div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if ($success): ?>
<div class="success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<form method="post">

    <label>Counsellor</label>
    <select name="counsellor_id" required>
        <option value="">-- Select --</option>
        <?php foreach ($counsellors as $c): ?>
            <option value="<?= $c['id'] ?>">
                <?= htmlspecialchars($c['name'] . " (" . ($c['reg_no'] ?: $c['email']) . ")") ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label>Date & Time</label>
    <input type="datetime-local" name="session_date" required>

    <label>Mode</label>
    <select name="mode" required>
        <option value="">-- Select --</option>
        <option value="Physical">Physical</option>
        <option value="Online">Online</option>
        <option value="Phone">Phone</option>
    </select>

    <label>Notes (optional)</label>
    <textarea name="notes" rows="4"></textarea>

    <label>Goal (optional)</label>
    <textarea name="action_plan" rows="3"></textarea>

    <button class="btn">Request Session</button>
</form>

</body>
</html>
