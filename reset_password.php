<?php
session_start();
include 'config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'];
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
        // Check if email exists
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user) {
            // Hash the new password
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            // Update password in database
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE email = ?");
            $stmt->execute([$hashed_password, $email]);
            
            $success = "Password has been reset successfully! <a href='login.php'>Login here</a>";
        } else {
            $error = "Email address not found";
        }
    }
}

// Get user info if logged in
$user = null;
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Reset Password - Ticketing System</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container" style="max-width: 600px; margin-top: 10%;">
        <h1><i class="fas fa-key"></i> Reset Password</h1>
        
        <?php if ($user): ?>
        <div class="user-info">
            <div>
                <span class="badge badge-<?php echo $user['role']; ?>"><?php echo ucfirst($user['role']); ?></span>
                <strong>Welcome, <?php echo htmlspecialchars($user['name']); ?></strong>
            </div>
            <div>
                <a href="profile.php" class="profile-link"><i class="fas fa-user"></i> My Profile</a>
                <a href="change_password.php"><i class="fas fa-key"></i> Change Password</a>
                <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
        <?php endif; ?>
        
        <a href="login.php" class="cancel"><i class="fas fa-arrow-left"></i> Back to Login</a>
        
        <div class="section-card">
            <?php if ($error): ?>
                <div class="error"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="success"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div>
            <?php endif; ?>
            
            <form method="post">
                <div>
                    <label><i class="fas fa-envelope"></i> Email Address:</label>
                    <input type="email" name="email" required placeholder="Enter your email">
                </div>
                <div>
                    <label><i class="fas fa-lock"></i> New Password:</label>
                    <input type="password" name="new_password" required minlength="8" placeholder="Enter new password">
                    <small>Must be at least 8 characters long</small>
                </div>
                <div>
                    <label><i class="fas fa-lock"></i> Confirm New Password:</label>
                    <input type="password" name="confirm_password" required minlength="8" placeholder="Confirm new password">
                </div>
                <div>
                    <button type="submit"><i class="fas fa-save"></i> Reset Password</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>