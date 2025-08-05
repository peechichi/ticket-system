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

// Get tickets based on user role
if ($user['role'] === 'admin') {
    $tickets = $pdo->query("SELECT t.*, d.name as dept_name, c.name as cat_name, u.name as creator_name,
                                   (SELECT ta.approver_id FROM ticket_approvals ta 
                                    WHERE ta.ticket_id = t.id AND ta.status = 'pending' 
                                    ORDER BY ta.sequence_order ASC LIMIT 1) as current_approver_id,
                                   (SELECT u2.name FROM users u2 
                                    WHERE u2.id = current_approver_id) as current_approver_name,
                                   (SELECT ca.approver_id IS NULL FROM categories c 
                                    LEFT JOIN category_approvers ca ON c.id = ca.category_id 
                                    WHERE c.id = t.category_id LIMIT 1) as has_no_approvers
                            FROM tickets t 
                            JOIN departments d ON t.department_id = d.id 
                            JOIN categories c ON t.category_id = c.id 
                            JOIN users u ON t.created_by = u.id 
                            ORDER BY t.created_at DESC");
} elseif ($user['role'] === 'approver' || $user['role'] === 'technician') {
    $tickets = $pdo->prepare("SELECT t.*, d.name as dept_name, c.name as cat_name, u.name as creator_name,
                                   (SELECT ta.approver_id FROM ticket_approvals ta 
                                    WHERE ta.ticket_id = t.id AND ta.status = 'pending' 
                                    ORDER BY ta.sequence_order ASC LIMIT 1) as current_approver_id,
                                   (SELECT u2.name FROM users u2 
                                    WHERE u2.id = current_approver_id) as current_approver_name,
                                   (SELECT ca.approver_id IS NULL FROM categories c 
                                    LEFT JOIN category_approvers ca ON c.id = ca.category_id 
                                    WHERE c.id = t.category_id LIMIT 1) as has_no_approvers
                            FROM tickets t 
                            JOIN departments d ON t.department_id = d.id 
                            JOIN categories c ON t.category_id = c.id 
                            JOIN users u ON t.created_by = u.id 
                            WHERE t.department_id = ? 
                            ORDER BY t.created_at DESC");
    $tickets->execute([$user['department_id']]);
} else {
    $tickets = $pdo->prepare("SELECT t.*, d.name as dept_name, c.name as cat_name,
                                   (SELECT ta.approver_id FROM ticket_approvals ta 
                                    WHERE ta.ticket_id = t.id AND ta.status = 'pending' 
                                    ORDER BY ta.sequence_order ASC LIMIT 1) as current_approver_id,
                                   (SELECT u2.name FROM users u2 
                                    WHERE u2.id = current_approver_id) as current_approver_name,
                                   (SELECT ca.approver_id IS NULL FROM categories c 
                                    LEFT JOIN category_approvers ca ON c.id = ca.category_id 
                                    WHERE c.id = t.category_id LIMIT 1) as has_no_approvers
                            FROM tickets t 
                            JOIN departments d ON t.department_id = d.id 
                            JOIN categories c ON t.category_id = c.id 
                            WHERE t.created_by = ? 
                            ORDER BY t.created_at DESC");
    $tickets->execute([$user_id]);
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Ticketing System</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <h1><i class="fas fa-ticket-alt"></i> Ticketing System</h1>
        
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
        
        <div class="actions section-card">
            <h3><i class="fas fa-plus-circle"></i> Quick Actions</h3>
            <a href="create_ticket.php"><i class="fas fa-plus"></i> Create New Ticket</a>
            <?php if ($user['role'] === 'admin'): ?>
                <a href="approvals.php"><i class="fas fa-tasks"></i> Manage Approvals</a>
                <a href="report.php"><i class="fas fa-chart-bar"></i> View Reports</a>
                <a href="manage_categories.php"><i class="fas fa-tags"></i> Manage Categories</a>
                <a href="manage_users.php"><i class="fas fa-users"></i> Manage Users</a>
                <a href="manage_category_approvers.php"><i class="fas fa-user-check"></i> Manage Category Approvers</a>
            <?php endif; ?>
        </div>
        
        <div class="section-card">
            <h2><i class="fas fa-list"></i> Your Tickets</h2>
            <table>
                <tr>
                    <th>ID</th>
                    <th>Title</th>
                    <th>Category</th>
                    <th>Department</th>
                    <th>Assigned To</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
                <?php while ($ticket = $tickets->fetch()): ?>
                <tr>
                    <td>#<?php echo $ticket['id']; ?></td>
                    <td><strong><?php echo htmlspecialchars($ticket['title']); ?></strong></td>
                    <td><?php echo htmlspecialchars($ticket['cat_name']); ?></td>
                    <td><?php echo htmlspecialchars($ticket['dept_name']); ?></td>
                    <td>
                        <?php if ($ticket['has_no_approvers']): ?>
                            <span class="badge badge-technician">Technician</span>
                            <?php echo htmlspecialchars($ticket['current_approver_name']); ?>
                        <?php else: ?>
                            <?php echo htmlspecialchars($ticket['current_approver_name'] ?: 'None'); ?>
                        <?php endif; ?>
                    </td>
                    <td><span class="status <?php echo $ticket['status']; ?>"><?php echo ucfirst($ticket['status']); ?></span></td>
                    <td><?php echo date('M d, Y H:i', strtotime($ticket['created_at'])); ?></td>
                    // Update the Actions column in the ticket table
                    <td>
                     <?php if ($ticket['status'] === 'pending'): ?>
        <?php if ($user['role'] === 'approver' && $user['id'] == $ticket['current_approver_id']): ?>
            <a href="process_ticket.php?action=approve&id=<?php echo $ticket['id']; ?>" class="approve"><i class="fas fa-check"></i> Approve</a>
            <a href="process_ticket.php?action=reject&id=<?php echo $ticket['id']; ?>" class="reject"><i class="fas fa-times"></i> Reject</a>
        <?php endif; ?>
        
        <?php if ($user['role'] === 'admin'): ?>
            <a href="process_ticket.php?action=approve&id=<?php echo $ticket['id']; ?>" class="approve"><i class="fas fa-check"></i> Approve</a>
            <a href="process_ticket.php?action=reject&id=<?php echo $ticket['id']; ?>" class="reject"><i class="fas fa-times"></i> Reject</a>
        <?php endif; ?>
        
        <?php if ($user['id'] == $ticket['created_by'] || $user['role'] === 'admin'): ?>
            <a href="process_ticket.php?action=cancel&id=<?php echo $ticket['id']; ?>" class="cancel"><i class="fas fa-ban"></i> Cancel</a>
        <?php endif; ?>
    <?php endif; ?>
    
    <!-- Add View link -->
    <a href="view_ticket.php?id=<?php echo $ticket['id']; ?>" class="assign"><i class="fas fa-eye"></i> View</a>
</td>
                </tr>
                <?php endwhile; ?>
            </table>
        </div>
    </div>
</body>
</html>