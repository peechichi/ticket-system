<?php
session_start();
include 'config.php';

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: index.php');
    exit;
}

$error = '';
$success = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_user'])) {
        $name = $_POST['name'];
        $email = $_POST['email'];
        $password = $_POST['password'];
        $department_id = $_POST['department_id'];
        $role = $_POST['role'];
        
        // Validate inputs
        if (empty($name) || empty($email) || empty($password) || empty($role)) {
            $error = "All fields are required";
        } elseif (strlen($password) < 8) {
            $error = "Password must be at least 8 characters long";
        } else {
            // Check if email already exists
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = "Email address already exists";
            } else {
                // Hash password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                // Insert new user
                $stmt = $pdo->prepare("INSERT INTO users (name, email, password, department_id, role) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$name, $email, $hashed_password, $department_id, $role]);
                
                $success = "User created successfully!";
            }
        }
    }
    
    if (isset($_POST['edit_user'])) {
        $id = $_POST['id'];
        $name = $_POST['name'];
        $email = $_POST['email'];
        $department_id = $_POST['department_id'];
        $role = $_POST['role'];
        
        // Update user
        $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, department_id = ?, role = ? WHERE id = ?");
        $stmt->execute([$name, $email, $department_id, $role, $id]);
        
        $success = "User updated successfully!";
    }
    
    if (isset($_POST['delete_user'])) {
        $id = $_POST['id'];
        
        // Don't allow deletion of admin users only
        $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $user = $stmt->fetch();
        
        if ($user['role'] === 'admin') {
            $error = "Cannot delete admin user";
        } else {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$id]);
            
            $success = "User deleted successfully!";
        }
    }
    
    if (isset($_POST['change_password'])) {
        $user_id = $_POST['user_id'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        // Validate passwords
        if (empty($new_password) || empty($confirm_password)) {
            $error = "Both password fields are required";
        } elseif ($new_password !== $confirm_password) {
            $error = "Passwords do not match";
        } elseif (strlen($new_password) < 8) {
            $error = "Password must be at least 8 characters long";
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

// Get all users
$users = $pdo->query("SELECT u.*, d.name as dept_name FROM users u LEFT JOIN departments d ON u.department_id = d.id ORDER BY u.name");

// Get departments
$departments = $pdo->query("SELECT * FROM departments");

// Get user info
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Manage Users - Ticketing System</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <h1><i class="fas fa-users"></i> Manage Users</h1>
        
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
        
        <a href="index.php" class="cancel"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
        
        <?php if ($error): ?>
            <div class="error"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="success"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div>
        <?php endif; ?>
        
        <div class="section-card">
            <h2><i class="fas fa-user-plus"></i> Add New User</h2>
            <form method="post">
                <div>
                    <label><i class="fas fa-user"></i> Name:</label>
                    <input type="text" name="name" required placeholder="Enter full name">
                </div>
                <div>
                    <label><i class="fas fa-envelope"></i> Email:</label>
                    <input type="email" name="email" required placeholder="Enter email address">
                </div>
                <div>
                    <label><i class="fas fa-lock"></i> Password:</label>
                    <input type="password" name="password" required minlength="8" placeholder="Enter password">
                    <small>Must be at least 8 characters long</small>
                </div>
                <div>
                    <label><i class="fas fa-building"></i> Department:</label>
                    <select name="department_id">
                        <option value="">Select a department</option>
                        <?php while ($dept = $departments->fetch()): ?>
                            <option value="<?php echo $dept['id']; ?>">
                                <?php echo htmlspecialchars($dept['name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div>
                    <label><i class="fas fa-user-tag"></i> Role:</label>
                    <select name="role" required>
                        <option value="user">User</option>
                        <option value="technician">Technician</option>
                        <option value="approver">Approver</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div>
                    <button type="submit" name="add_user"><i class="fas fa-plus"></i> Create User</button>
                </div>
            </form>
        </div>
        
        <div class="section-card">
            <h2><i class="fas fa-list"></i> Existing Users</h2>
            <table>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Department</th>
                    <th>Role</th>
                    <th>Actions</th>
                </tr>
                <?php 
                $departments->execute();
                while ($user = $users->fetch()): 
                ?>
                <tr>
                    <td>#<?php echo $user['id']; ?></td>
                    <td><strong><?php echo htmlspecialchars($user['name']); ?></strong></td>
                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                    <td><?php echo htmlspecialchars($user['dept_name'] ?: 'N/A'); ?></td>
                    <td><span class="badge badge-<?php echo $user['role']; ?>"><?php echo ucfirst($user['role']); ?></span></td>
                    <td>
                        <?php if ($user['role'] !== 'admin'): ?>
                            <button class="edit-btn" onclick="editUser(<?php echo $user['id']; ?>, '<?php echo addslashes($user['name']); ?>', '<?php echo addslashes($user['email']); ?>', '<?php echo $user['department_id']; ?>', '<?php echo $user['role']; ?>')"><i class="fas fa-edit"></i> Edit</button>
                            <form method="post" style="display:inline;">
                                <input type="hidden" name="id" value="<?php echo $user['id']; ?>">
                                <button type="submit" name="delete_user" class="delete-btn" onclick="return confirm('Are you sure you want to delete this user?')"><i class="fas fa-trash"></i> Delete</button>
                            </form>
                            <button class="edit-btn" onclick="openPasswordModal(<?php echo $user['id']; ?>, '<?php echo addslashes($user['name']); ?>')" style="background: #64b5f6;"><i class="fas fa-key"></i> Change Password</button>
                        <?php else: ?>
                            <span class="badge badge-<?php echo $user['role']; ?>"><?php echo ucfirst($user['role']); ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </table>
        </div>
    </div>
    
    <!-- Edit User Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2><i class="fas fa-user-edit"></i> Edit User</h2>
            <form method="post">
                <input type="hidden" name="id" id="edit_id">
                <div>
                    <label><i class="fas fa-user"></i> Name:</label>
                    <input type="text" name="name" id="edit_name" required>
                </div>
                <div>
                    <label><i class="fas fa-envelope"></i> Email:</label>
                    <input type="email" name="email" id="edit_email" required>
                </div>
                <div>
                    <label><i class="fas fa-building"></i> Department:</label>
                    <select name="department_id" id="edit_department_id">
                        <option value="">Select a department</option>
                        <?php 
                        $departments->execute();
                        while ($dept = $departments->fetch()): 
                        ?>
                            <option value="<?php echo $dept['id']; ?>">
                                <?php echo htmlspecialchars($dept['name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div>
                    <label><i class="fas fa-user-tag"></i> Role:</label>
                    <select name="role" id="edit_role" required>
                        <option value="user">User</option>
                        <option value="technician">Technician</option>
                        <option value="approver">Approver</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div>
                    <button type="submit" name="edit_user"><i class="fas fa-save"></i> Update User</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Change Password Modal -->
    <div id="passwordModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2><i class="fas fa-key"></i> Change Password</h2>
            <form method="post">
                <input type="hidden" name="user_id" id="password_user_id">
                <div>
                    <label><i class="fas fa-user"></i> User:</label>
                    <input type="text" id="password_user_name" readonly style="background-color: #f5f5f5;">
                </div>
                <div>
                    <label><i class="fas fa-lock"></i> New Password:</label>
                    <input type="password" name="new_password" required minlength="8" placeholder="Enter new password">
                    <small>Must be at least 8 characters long</small>
                </div>
                <div>
                    <label><i class="fas fa-lock"></i> Confirm Password:</label>
                    <input type="password" name="confirm_password" required minlength="8" placeholder="Confirm new password">
                </div>
                <div>
                    <button type="submit" name="change_password"><i class="fas fa-save"></i> Change Password</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        // Edit User Modal
        const editModal = document.getElementById("editModal");
        const editClose = document.getElementsByClassName("close")[0];
        
        function editUser(id, name, email, department_id, role) {
            document.getElementById("edit_id").value = id;
            document.getElementById("edit_name").value = name;
            document.getElementById("edit_email").value = email;
            document.getElementById("edit_department_id").value = department_id;
            document.getElementById("edit_role").value = role;
            editModal.style.display = "block";
        }
        
        // Change Password Modal
        const passwordModal = document.getElementById("passwordModal");
        const passwordClose = document.getElementsByClassName("close")[1];
        
        function openPasswordModal(userId, userName) {
            document.getElementById("password_user_id").value = userId;
            document.getElementById("password_user_name").value = userName;
            passwordModal.style.display = "block";
        }
        
        // Close modals
        editClose.onclick = function() {
            editModal.style.display = "none";
        }
        
        passwordClose.onclick = function() {
            passwordModal.style.display = "none";
        }
        
        window.onclick = function(event) {
            if (event.target == editModal) {
                editModal.style.display = "none";
            }
            if (event.target == passwordModal) {
                passwordModal.style.display = "none";
            }
        }
    </script>
</body>
</html>