<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Get departments
$departments = $pdo->query("SELECT * FROM departments");

// Get categories
$categories = $pdo->query("SELECT c.*, u.name as technician_name 
                           FROM categories c 
                           LEFT JOIN users u ON c.technician_id = u.id 
                           ORDER BY c.name");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $department_id = $_POST['department_id'];
    $category_id = $_POST['category_id'];
    
    // Start transaction
    $pdo->beginTransaction();
    
    try {
        // Create ticket
        $stmt = $pdo->prepare("INSERT INTO tickets (title, description, created_by, department_id, category_id) 
                               VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$title, $description, $user_id, $department_id, $category_id]);
        $ticket_id = $pdo->lastInsertId();
        
        // Check if category has approvers
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM category_approvers WHERE category_id = ?");
        $stmt->execute([$category_id]);
        $hasApprovers = $stmt->fetchColumn();
        
        if ($hasApprovers) {
            // Get approvers for this category
            $stmt = $pdo->prepare("SELECT approver_id, sequence_order 
                                   FROM category_approvers 
                                   WHERE category_id = ? 
                                   ORDER BY sequence_order");
            $stmt->execute([$category_id]);
            $approvers = $stmt->fetchAll();
            
            // Add approvers to ticket_approvals
            foreach ($approvers as $approver) {
                $stmt = $pdo->prepare("INSERT INTO ticket_approvals (ticket_id, approver_id, sequence_order) 
                                       VALUES (?, ?, ?)");
                $stmt->execute([$ticket_id, $approver['approver_id'], $approver['sequence_order']]);
            }
        } else {
            // No approvers, check if category has assigned technician
            $stmt = $pdo->prepare("SELECT technician_id FROM categories WHERE id = ?");
            $stmt->execute([$category_id]);
            $technician_id = $stmt->fetchColumn();
            
            if ($technician_id) {
                // Add technician as the only approver
                $stmt = $pdo->prepare("INSERT INTO ticket_approvals (ticket_id, approver_id, sequence_order) 
                                       VALUES (?, ?, 1)");
                $stmt->execute([$ticket_id, $technician_id]);
            }
        }
        
        $pdo->commit();
        header('Location: index.php');
        exit;
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Error creating ticket: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Create Ticket - Ticketing System</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <h1><i class="fas fa-ticket-alt"></i> Create New Ticket</h1>
        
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
        
        <div class="section-card">
            <?php if (isset($error)): ?>
                <div class="error"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="post">
                <div>
                    <label><i class="fas fa-heading"></i> Title:</label>
                    <input type="text" name="title" required placeholder="Enter ticket title">
                </div>
                <div>
                    <label><i class="fas fa-building"></i> Department:</label>
                    <select name="department_id" required>
                        <option value="">Select a department</option>
                        <?php while ($dept = $departments->fetch()): ?>
                            <option value="<?php echo $dept['id']; ?>">
                                <?php echo htmlspecialchars($dept['name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div>
                    <label><i class="fas fa-tag"></i> Category:</label>
                    <select name="category_id" required>
                        <option value="">Select a category</option>
                        <?php 
                        $categories->execute();
                        while ($cat = $categories->fetch()): 
                        ?>
                            <option value="<?php echo $cat['id']; ?>">
                                <?php echo htmlspecialchars($cat['name']); ?>
                                <?php if ($cat['technician_name']): ?>
                                    (Tech: <?php echo htmlspecialchars($cat['technician_name']); ?>)
                                <?php endif; ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div>
                    <label><i class="fas fa-align-left"></i> Description:</label>
                    <textarea name="description" required placeholder="Describe your issue or request"></textarea>
                </div>
                <div>
                    <button type="submit"><i class="fas fa-plus"></i> Create Ticket</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>