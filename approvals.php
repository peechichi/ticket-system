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

// Get user details - FIXED to include created_at
$stmt = $pdo->prepare("SELECT u.*, d.name as dept_name, DATE_FORMAT(u.created_at, '%Y-%m-%d %H:%i:%s') as created_at 
                        FROM users u 
                        LEFT JOIN departments d ON u.department_id = d.id 
                        WHERE u.id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Get user statistics
$stmt = $pdo->prepare("SELECT 
    COUNT(*) as total_tickets,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_tickets,
    SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_tickets,
    SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected_tickets,
    SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_tickets
    FROM tickets WHERE created_by = ?");
$stmt->execute([$user_id]);
$stats = $stmt->fetch();

// Get approval statistics if user is an approver
$approval_stats = null;
if ($user['role'] === 'approver') {
    $stmt = $pdo->prepare("SELECT 
        COUNT(*) as total_approvals,
        SUM(CASE WHEN ta.status = 'pending' THEN 1 ELSE 0 END) as pending_approvals,
        SUM(CASE WHEN ta.status = 'approved' THEN 1 ELSE 0 END) as approved_approvals,
        SUM(CASE WHEN ta.status = 'rejected' THEN 1 ELSE 0 END) as rejected_approvals
        FROM ticket_approvals ta
        JOIN tickets t ON ta.ticket_id = t.id
        WHERE ta.approver_id = ?");
    $stmt->execute([$user_id]);
    $approval_stats = $stmt->fetch();
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $name = $_POST['name'];
        $email = $_POST['email'];
        
        // Validate inputs
        if (empty($name) || empty($email)) {
            $error = "Name and email are required";
        } else {
            // Check if email already exists for another user
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND id != ?");
            $stmt->execute([$email, $user_id]);
            if ($stmt->fetch()) {
                $error = "Email address already exists";
            } else {
                // Update user profile
                $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ? WHERE id = ?");
                $stmt->execute([$name, $email, $user_id]);
                
                // Update session
                $_SESSION['user_name'] = $name;
                
                // Refresh user data
                $stmt = $pdo->prepare("SELECT u.*, d.name as dept_name, DATE_FORMAT(u.created_at, '%Y-%m-%d %H:%i:%s') as created_at 
                                        FROM users u 
                                        LEFT JOIN departments d ON u.department_id = d.id 
                                        WHERE u.id = ?");
                $stmt->execute([$user_id]);
                $user = $stmt->fetch();
                
                $success = "Profile updated successfully!";
            }
        }
    }
    
    if (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        // Verify current password
        if (!password_verify($current_password, $user['password'])) {
            $error = "Current password is incorrect";
        } elseif ($new_password !== $confirm_password) {
            $error = "New passwords do not match";
        } elseif (strlen($new_password) < 8) {
            $error = "New password must be at least 8 characters long";
        } else {
            // Hash the new password
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            // Update password
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hashed_password, $user_id]);
            
            $success = "Password changed successfully!";
        }
    }
}

// Get departments for the dropdown (only if user can change department)
$departments = null;
if ($user['role'] === 'admin') {
    $departments = $pdo->query("SELECT * FROM departments ORDER BY name");
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Profile - Ticketing System</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <h1><i class="fas fa-user-circle"></i> My Profile</h1>
        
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
        
        <?php if ($error): ?>
            <div class="error"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="success"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div>
        <?php endif; ?>
        
        <div class="profile-grid">
            <!-- Profile Information Card -->
            <div class="section-card profile-card">
                <div class="profile-header">
                    <div class="profile-avatar">
                        <i class="fas fa-user-circle"></i>
                    </div>
                    <div class="profile-info">
                        <h2><?php echo htmlspecialchars($user['name']); ?></h2>
                        <span class="badge badge-<?php echo $user['role']; ?>"><?php echo ucfirst($user['role']); ?></span>
                    </div>
                </div>
                
                <div class="profile-details">
                    <div class="detail-item">
                        <i class="fas fa-envelope"></i>
                        <span><?php echo htmlspecialchars($user['email']); ?></span>
                    </div>
                    <div class="detail-item">
                        <i class="fas fa-building"></i>
                        <span><?php echo htmlspecialchars($user['dept_name'] ?: 'Not assigned'); ?></span>
                    </div>
                    <div class="detail-item">
                        <i class="fas fa-calendar"></i>
                        <span>Member since <?php echo date('F j, Y', strtotime($user['created_at'])); ?></span>
                    </div>
                </div>
            </div>
            
            <!-- Statistics Card -->
            <div class="section-card stats-card">
                <h3><i class="fas fa-chart-bar"></i> My Statistics</h3>
                <div class="stats-grid">
                    <div class="stat-item">
                        <div class="stat-number"><?php echo $stats['total_tickets']; ?></div>
                        <div class="stat-label">Total Tickets</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number pending"><?php echo $stats['pending_tickets']; ?></div>
                        <div class="stat-label">Pending</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number approved"><?php echo $stats['approved_tickets']; ?></div>
                        <div class="stat-label">Approved</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number rejected"><?php echo $stats['rejected_tickets']; ?></div>
                        <div class="stat-label">Rejected</div>
                    </div>
                </div>
                
                <?php if ($approval_stats): ?>
                <h4><i class="fas fa-tasks"></i> Approval Statistics</h4>
                <div class="stats-grid">
                    <div class="stat-item">
                        <div class="stat-number"><?php echo $approval_stats['total_approvals']; ?></div>
                        <div class="stat-label">Total Approvals</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number pending"><?php echo $approval_stats['pending_approvals']; ?></div>
                        <div class="stat-label">Pending</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number approved"><?php echo $approval_stats['approved_approvals']; ?></div>
                        <div class="stat-label">Approved</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number rejected"><?php echo $approval_stats['rejected_approvals']; ?></div>
                        <div class="stat-label">Rejected</div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Edit Profile Form -->
        <div class="section-card">
            <h3><i class="fas fa-edit"></i> Edit Profile</h3>
            <form method="post">
                <div class="form-grid">
                    <div>
                        <label><i class="fas fa-user"></i> Full Name:</label>
                        <input type="text" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                    </div>
                    <div>
                        <label><i class="fas fa-envelope"></i> Email Address:</label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                    </div>
                    <?php if ($user['role'] === 'admin'): ?>
                    <div>
                        <label><i class="fas fa-building"></i> Department:</label>
                        <select name="department_id">
                            <option value="">Select a department</option>
                            <?php 
                            if ($departments) {
                                $departments->execute();
                                while ($dept = $departments->fetch()): 
                            ?>
                                <option value="<?php echo $dept['id']; ?>" <?php echo $user['department_id'] == $dept['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($dept['name']); ?>
                                </option>
                            <?php 
                                endwhile;
                            }
                            ?>
                        </select>
                    </div>
                    <?php endif; ?>
                </div>
                <div>
                    <button type="submit" name="update_profile"><i class="fas fa-save"></i> Update Profile</button>
                </div>
            </form>
        </div>
        
        <!-- Change Password Form -->
        <div class="section-card">
            <h3><i class="fas fa-key"></i> Change Password</h3>
            <form method="post">
                <div class="form-grid">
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
                </div>
                <div>
                    <button type="submit" name="change_password"><i class="fas fa-save"></i> Change Password</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>