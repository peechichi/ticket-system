<?php
session_start();
include 'config.php';

$token = $_GET['token'] ?? '';
$error = '';
$success = '';

try {
    // Validate token
    $stmt = $pdo->prepare("SELECT * FROM password_resets WHERE token = ? AND expires_at > NOW()");
    $stmt->execute([$token]);
    $reset = $stmt->fetch();
    
    if (!$reset) {
        $error = "Invalid or expired reset token";
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $reset) {
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        // Check if passwords match
        if ($new_password !== $confirm_password) {
            $error = "Passwords do not match";
        } 
        // Check password length
        elseif (strlen($new_password) < 8) {
            $error = "Password must be at least 8 characters long";
        } else {
            // Hash the new password
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            // Update password in database
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hashed_password, $reset['user_id']]);
            
            // Delete the reset token
            $stmt = $pdo->prepare("DELETE FROM password_resets WHERE id = ?");
            $stmt->execute([$reset['id']]);
            
            $success = "Password has been reset successfully! <a href='login.php'>Login here</a>";
        }
    }
} catch (Exception $e) {
    $error = "Error: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Reset Password</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h1>Reset Password</h1>
        
        <?php if ($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if ($reset && !$error && !$success): ?>
            <form method="post">
                <div>
                    <label>New Password:</label>
                    <input type="password" name="new_password" required minlength="8">
                    <small>Must be at least 8 characters long</small>
                </div>
                <div>
                    <label>Confirm New Password:</label>
                    <input type="password" name="confirm_password" required minlength="8">
                </div>
                <div>
                    <button type="submit">Reset Password</button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>