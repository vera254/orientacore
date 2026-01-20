<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require 'db.php';

// Optional filters
$student_id = $_GET['student_id'] ?? null;
$status     = $_GET['status'] ?? null; // e.g., 'Pending'

try {
    // Fetch student details if student_id is provided
    $student = null;
    if ($student_id) {
        $stmt = $pdo->prepare("SELECT id, reg_no, name FROM users WHERE id = ?");
        $stmt->execute([$student_id]);
        $student = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$student) {
            die("Student not found.");
        }
    }

    // Build SQL to fetch sessions
    $sql = "SELECT s.id, s.session_date, s.mode, s.notes, s.action_plan, s.status,
                   u.name AS student_name, c.name AS counsellor_name
            FROM sessions s
            JOIN users u ON s.student_id = u.id
            JOIN users c ON s.counsellor_id = c.id
            WHERE 1=1";

    $params = [];

    if ($student_id) {
        $sql .= " AND s.student_id = ?";
        $params[] = $student_id;
    }

    if ($status) {
        $sql .= " AND s.status = ?";
        $params[] = $status;
    }

    $sql .= " ORDER BY s.session_date DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Error fetching sessions: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= $student ? htmlspecialchars($student['name']) : 'All' ?> Sessions</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-4">

    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="counsellor_dashboard.php">Dashboard</a></li>
            <?php if ($student): ?>
                <li class="breadcrumb-item active" aria-current="page"><?= htmlspecialchars($student['name']) ?> Sessions</li>
            <?php else: ?>
                <li class="breadcrumb-item active" aria-current="page"><?= $status ? $status : 'All' ?> Sessions</li>
            <?php endif; ?>
        </ol>
    </nav>

    <div class="card shadow border-0">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">
                <?php
                    if ($student) {
                        echo htmlspecialchars($student['name']) . " (" . htmlspecialchars($student['reg_no']) . ")";
                    } else {
                        echo $status ? "$status Sessions" : "All Sessions";
                    }
                ?>
            </h5>
        </div>
        <div class="card-body">
            <?php if (empty($sessions)): ?>
                <div class="alert alert-info">
                    <i class="bi bi-info-circle"></i> No sessions found.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table align-middle table-hover">
                        <thead class="table-light">
                            <tr>
                                <?php if (!$student): ?>
                                    <th>Student</th>
                                <?php endif; ?>
                                <th>Date</th>
                                <th>Mode</th>
                                <th>Counsellor</th>
                                <th>Notes</th>
                                <th>Action Plan</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($sessions as $s): ?>
                                <tr>
                                    <?php if (!$student): ?>
                                        <td><?= htmlspecialchars($s['student_name']) ?></td>
                                    <?php endif; ?>
                                    <td><?= htmlspecialchars($s['session_date']) ?></td>
                                    <td><span class="badge bg-info text-dark"><?= htmlspecialchars($s['mode']) ?></span></td>
                                    <td><?= htmlspecialchars($s['counsellor_name']) ?></td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-secondary" type="button" 
                                                data-bs-toggle="collapse" data-bs-target="#notes<?= $s['id'] ?>">
                                            View
                                        </button>
                                        <div class="collapse mt-2" id="notes<?= $s['id'] ?>">
                                            <div class="card card-body p-2 small bg-light">
                                                <?= nl2br(htmlspecialchars($s['notes'])) ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-secondary" type="button" 
                                                data-bs-toggle="collapse" data-bs-target="#plan<?= $s['id'] ?>">
                                            View
                                        </button>
                                        <div class="collapse mt-2" id="plan<?= $s['id'] ?>">
                                            <div class="card card-body p-2 small bg-light">
                                                <?= nl2br(htmlspecialchars($s['action_plan'])) ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <?php 
                                            $badgeClass = match ($s['status']) {
                                                'Completed' => 'bg-success',
                                                'Pending'   => 'bg-warning text-dark',
                                                'Cancelled' => 'bg-danger',
                                                default     => 'bg-secondary'
                                            };
                                        ?>
                                        <span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($s['status']) ?></span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <a href="counsellor_dashboard.php" class="btn btn-secondary btn-sm mt-3">
                <i class="bi bi-arrow-left"></i> Back to Dashboard
            </a>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
