<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Get current user data
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    // Verify current password
    if (!password_verify($current_password, $user['password'])) {
        $error = "Current password is incorrect";
    } 
    // Check if new password matches confirmation
    elseif ($new_password !== $confirm_password) {
        $error = "New passwords do not match";
    }
    // Check password length
    elseif (strlen($new_password) < 8) {
        $error = "New password must be at least 8 characters long";
    } else {
        // Hash the new password
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        
        // Update password in database
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->execute([$hashed_password, $user_id]);
        
        $success = "Password changed successfully!";
    }
}

// Get user info
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Change Password - Ticketing System</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container" style="max-width: 600px; margin-top: 10%;">
        <h1><i class="fas fa-key"></i> Change Password</h1>
        
        <div class="user-info">
            <div>
                <span class="badge badge-<?php echo $user['role']; ?>"><?php echo ucfirst($user['role']); ?></span>
                <strong>Welcome, <?php echo htmlspecialchars($user['name']); ?></strong>
            </div>
            <div>
                <a href="profile.php" class="profile-link"><i class="fas fa-user"></i> My Profile</a>
                <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
        
        <a href="index.php" class="cancel"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
        
        <div class="section-card">
            <?php if ($error): ?>
                <div class="error"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="success"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div>
            <?php endif; ?>
            
            <form method="post">
                <div>
                    <label><i class="fas fa-lock"></i> Current Password:</label>
                    <input type="password" name="current_password" required>
                </div>
                <div>
                    <label><i class="fas fa-lock"></i> New Password:</label>
                    <input type="password" name="new_password" required minlength="8">
                    <small>Must be at least 8 characters long</small>
                </div>
                <div>
                    <label><i class="fas fa-lock"></i> Confirm New Password:</label>
                    <input type="password" name="confirm_password" required minlength="8">
                </div>
                <div>
                    <button type="submit"><i class="fas fa-save"></i> Change Password</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>