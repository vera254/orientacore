<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Africa/Nairobi');
require 'db.php';

$message = "";

if (!isset($_GET['token'])) {
    die("Invalid request.");
}

$token = $_GET['token'];

$stmt = $pdo->prepare("
    SELECT id FROM users
    WHERE reset_token = ? AND token_expiry > NOW()
");
$stmt->execute([$token]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die("This reset link is invalid or has expired.");
}

if (isset($_POST['reset'])) {

    $password = $_POST['password'];
    $confirm  = $_POST['confirm'];

    if (strlen($password) < 6) {
        $message = "<p class='error'>Password must be at least 6 characters.</p>";
    } elseif ($password !== $confirm) {
        $message = "<p class='error'>Passwords do not match.</p>";
    } else {

        $hashed = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare("
            UPDATE users
            SET password_hash = ?, reset_token = NULL, token_expiry = NULL
            WHERE reset_token = ?
        ");
        $stmt->execute([$hashed, $token]);

        echo "
        <div style='font-family:Arial; text-align:center; margin-top:100px;'>
            <p style='color:green;'>Password reset successful.</p>
            <a href='login.php'>Login now</a>
        </div>";
        exit;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Reset Password</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #eef2f3;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }
        .card {
            background: #fff;
            padding: 25px;
            width: 100%;
            max-width: 380px;
            border-radius: 8px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
        h2 {
            text-align: center;
            margin-bottom: 15px;
        }
        label {
            display: block;
            margin-bottom: 6px;
        }
        input {
            width: 100%;
            padding: 10px;
            margin-bottom: 15px;
            border-radius: 5px;
            border: 1px solid #ccc;
        }
        button {
           width: 150px;
            margin-left:110px;
            padding: 10px;
            background: #007bff;
            color: #fff;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        button:hover {
            background: #007bff;
        }
        .error { color: red; text-align: center; }
    </style>
</head>
<body>

<div class="card">
    <h2>Reset Password</h2>

    <?= $message ?>

    <form method="POST">
        <label>New Password</label>
        <input type="password" name="password" required>

        <label>Confirm Password</label>
        <input type="password" name="confirm" required>

        <button name="reset">Reset Password</button>
    </form>
</div>

</body>
</html>
