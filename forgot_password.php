<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Africa/Nairobi');

require 'db.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require 'vendor/autoload.php';

$message = "";

if (isset($_POST['submit'])) {

    $email = trim($_POST['email']);

    $stmt = $pdo->prepare("SELECT id, status FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        $message = "<p class='error'>Email not found.</p>";
    } elseif ($user['status'] !== 'active') {
        $message = "<p class='warning'>Your account is not active.</p>";
    } else {

        $token  = bin2hex(random_bytes(32));
        $expiry = date("Y-m-d H:i:s", strtotime("+1 hour"));

        $stmt = $pdo->prepare(
            "UPDATE users SET reset_token = ?, token_expiry = ? WHERE email = ?"
        );
        $stmt->execute([$token, $expiry, $email]);

       $resetLink = "http://192.168.0.102/orientacore/reset_password.php?token=$token";


        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = 'veramichael678@gmail.com';
            $mail->Password   = 'nohh fdxa xhoy zoom';
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = 587;

            $mail->setFrom('veramichael678@gmail.com', 'OrientaCore System');
            $mail->addAddress($email);

            $mail->isHTML(true);
            $mail->Subject = 'Password Reset';
            $mail->Body = "
                <p>Click the link below to reset your password:</p>
                <p><a href='$resetLink'>$resetLink</a></p>
                <p>This link expires in 1 hour.</p>
            ";

            $mail->send();
            $message = "<p class='success'>Reset link sent to your email.</p>";

        } catch (Exception $e) {
            $message = "<p class='error'>Failed to send email.</p>";
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Forgot Password</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6f8;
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
            background: #0056b3;
        }
        .success { color: green; text-align: center; }
        .error { color: red; text-align: center; }
        .warning { color: orange; text-align: center; }
        .link {
            text-align: center;
            margin-top: 10px;
            
        }
    </style>
</head>
<body>

<div class="card">
    <h2>Forgot Password</h2>

    <?= $message ?>

    <form method="POST">
        <label>Email Address</label>
        <input type="email" name="email" required>

        <button name="submit">Send Reset Link</button>
    </form>

    <div class="link">
        <a href="login.php">Back to Login</a>
    </div>
</div>

</body>
</html>
