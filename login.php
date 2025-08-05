<?php
session_start();
include 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['role'] = $user['role'];
        header('Location: index.php');
        exit;
    } else {
        $error = "Invalid email or password";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Login - Ticketing System</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container" style="max-width: 500px; margin-top: 10%;">
        <h1><i class="fas fa-ticket-alt"></i> Ticketing System</h1>
        <div class="section-card">
            <h2><i class="fas fa-sign-in-alt"></i> Login</h2>
            <?php if (isset($error)): ?>
                <div class="error"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
            <?php endif; ?>
            <form method="post">
                <div>
                    <label><i class="fas fa-envelope"></i> Email:</label>
                    <input type="email" name="email" required placeholder="Enter your email">
                </div>
                <div>
                    <label><i class="fas fa-lock"></i> Password:</label>
                    <input type="password" name="password" required placeholder="Enter your password">
                </div>
                <div>
                    <a href="reset_password.php" class="forgot-password"><i class="fas fa-key"></i> Forgot Password?</a>
                </div>
                <div>
                    <button type="submit"><i class="fas fa-sign-in-alt"></i> Login</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>