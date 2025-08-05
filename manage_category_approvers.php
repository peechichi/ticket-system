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
    if (isset($_POST['add_approver'])) {
        $category_id = $_POST['category_id'];
        $approver_id = $_POST['approver_id'];
        $sequence_order = $_POST['sequence_order'];
        
        // Check if approver is already assigned to this category
        $stmt = $pdo->prepare("SELECT * FROM category_approvers WHERE category_id = ? AND approver_id = ?");
        $stmt->execute([$category_id, $approver_id]);
        
        if ($stmt->fetch()) {
            $error = "Approver is already assigned to this category";
        } else {
            $stmt = $pdo->prepare("INSERT INTO category_approvers (category_id, approver_id, sequence_order) VALUES (?, ?, ?)");
            $stmt->execute([$category_id, $approver_id, $sequence_order]);
            
            $success = "Approver assigned successfully!";
        }
    }
    
    if (isset($_POST['assign_technician'])) {
        $category_id = $_POST['category_id'];
        $technician_id = $_POST['technician_id'];
        
        // Update category with assigned technician
        $stmt = $pdo->prepare("UPDATE categories SET technician_id = ? WHERE id = ?");
        $stmt->execute([$technician_id, $category_id]);
        
        $success = "Technician assigned successfully!";
    }
    
    if (isset($_POST['delete_approver'])) {
        $id = $_POST['id'];
        $stmt = $pdo->prepare("DELETE FROM category_approvers WHERE id = ?");
        $stmt->execute([$id]);
        
        $success = "Approver removed successfully!";
    }
}

// Get all categories
$categories = $pdo->query("SELECT c.*, u.name as technician_name 
                           FROM categories c 
                           LEFT JOIN users u ON c.technician_id = u.id 
                           ORDER BY c.name");

// Get all approvers
$approvers = $pdo->query("SELECT u.id, u.name, d.name as dept_name 
                          FROM users u 
                          JOIN departments d ON u.department_id = d.id 
                          WHERE u.role = 'approver' 
                          ORDER BY u.name");

// Get all technicians
$technicians = $pdo->query("SELECT u.id, u.name, d.name as dept_name 
                            FROM users u 
                            JOIN departments d ON u.department_id = d.id 
                            WHERE u.role = 'technician' 
                            ORDER BY u.name");

// Get current category approvers
$category_approvers = $pdo->query("SELECT ca.*, c.name as category_name, u.name as approver_name, d.name as dept_name 
                                   FROM category_approvers ca 
                                   JOIN categories c ON ca.category_id = c.id 
                                   JOIN users u ON ca.approver_id = u.id 
                                   JOIN departments d ON u.department_id = d.id 
                                   ORDER BY c.name, ca.sequence_order");

// Get user info
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Manage Category Approvers - Ticketing System</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <h1><i class="fas fa-user-check"></i> Manage Category Approvers</h1>
        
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
            <h2><i class="fas fa-user-plus"></i> Assign Approver to Category</h2>
            <form method="post">
                <div>
                    <label><i class="fas fa-tag"></i> Category:</label>
                    <select name="category_id" required>
                        <?php while ($cat = $categories->fetch()): ?>
                            <option value="<?php echo $cat['id']; ?>">
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div>
                    <label><i class="fas fa-user"></i> Approver:</label>
                    <select name="approver_id" required>
                        <?php 
                        $approvers->execute();
                        while ($approver = $approvers->fetch()): 
                        ?>
                            <option value="<?php echo $approver['id']; ?>">
                                <?php echo htmlspecialchars($approver['name']); ?> (<?php echo htmlspecialchars($approver['dept_name']); ?>)
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div>
                    <label><i class="fas fa-sort-numeric-up"></i> Approval Order:</label>
                    <input type="number" name="sequence_order" min="1" required>
                    <small>1 = First approver, 2 = Second approver, etc.</small>
                </div>
                <div>
                    <button type="submit" name="add_approver"><i class="fas fa-plus"></i> Assign Approver</button>
                </div>
            </form>
        </div>
        
        <div class="section-card">
            <h2><i class="fas fa-user-cog"></i> Assign Technician to Category</h2>
            <form method="post">
                <div>
                    <label><i class="fas fa-tag"></i> Category:</label>
                    <select name="category_id" required>
                        <?php 
                        $categories->execute();
                        while ($cat = $categories->fetch()): 
                        ?>
                            <option value="<?php echo $cat['id']; ?>">
                                <?php echo htmlspecialchars($cat['name']); ?>
                                <?php if ($cat['technician_name']): ?>
                                    (Current: <?php echo htmlspecialchars($cat['technician_name']); ?>)
                                <?php endif; ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div>
                    <label><i class="fas fa-user-cog"></i> Technician:</label>
                    <select name="technician_id" required>
                        <option value="">Select a technician</option>
                        <?php 
                        $technicians->execute();
                        while ($tech = $technicians->fetch()): 
                        ?>
                            <option value="<?php echo $tech['id']; ?>">
                                <?php echo htmlspecialchars($tech['name']); ?> (<?php echo htmlspecialchars($tech['dept_name']); ?>)
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div>
                    <button type="submit" name="assign_technician"><i class="fas fa-save"></i> Assign Technician</button>
                </div>
            </form>
        </div>
        
        <div class="section-card">
            <h2><i class="fas fa-list"></i> Current Category Approvers</h2>
            <table>
                <tr>
                    <th>Category</th>
                    <th>Approver</th>
                    <th>Department</th>
                    <th>Approval Order</th>
                    <th>Actions</th>
                </tr>
                <?php while ($ca = $category_approvers->fetch()): ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($ca['category_name']); ?></strong></td>
                    <td><?php echo htmlspecialchars($ca['approver_name']); ?></td>
                    <td><?php echo htmlspecialchars($ca['dept_name']); ?></td>
                    <td><?php echo $ca['sequence_order']; ?></td>
                    <td>
                        <form method="post" style="display:inline;">
                            <input type="hidden" name="id" value="<?php echo $ca['id']; ?>">
                            <button type="submit" name="delete_approver" class="delete-btn" onclick="return confirm('Are you sure you want to remove this approver?')"><i class="fas fa-trash"></i> Remove</button>
                        </form>
                    </td>
                </tr>
                <?php endwhile; ?>
            </table>
        </div>
        
        <div class="section-card">
            <h2><i class="fas fa-list"></i> Category Technician Assignments</h2>
            <table>
                <tr>
                    <th>Category</th>
                    <th>Assigned Technician</th>
                    <th>Status</th>
                </tr>
                <?php 
                $categories->execute();
                while ($cat = $categories->fetch()): 
                ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($cat['name']); ?></strong></td>
                    <td><?php echo htmlspecialchars($cat['technician_name'] ?: 'Not assigned'); ?></td>
                    <td>
                        <?php if ($cat['technician_name']): ?>
                            <span class="badge badge-technician">Assigned</span>
                        <?php else: ?>
                            <span class="badge badge-user">Unassigned</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </table>
        </div>
    </div>
</body>
</html>