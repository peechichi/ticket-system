<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: index.php');
    exit;
}

// Get closed tickets with closing time
$tickets = $pdo->query("SELECT t.*, d.name as dept_name, c.name as cat_name, u.name as creator_name,
                               GROUP_CONCAT(ta.approver_id ORDER BY ta.sequence_order) as approver_ids,
                               GROUP_CONCAT(u2.name ORDER BY ta.sequence_order) as approver_names,
                               GROUP_CONCAT(ta.status ORDER BY ta.sequence_order) as approver_statuses,
                               TIMESTAMPDIFF(SECOND, t.created_at, t.closed_at) as closing_time
                        FROM tickets t
                        JOIN departments d ON t.department_id = d.id
                        JOIN categories c ON t.category_id = c.id
                        JOIN users u ON t.created_by = u.id
                        LEFT JOIN ticket_approvals ta ON t.id = ta.ticket_id
                        LEFT JOIN users u2 ON ta.approver_id = u2.id
                        WHERE t.status IN ('approved', 'rejected', 'cancelled')
                        GROUP BY t.id
                        ORDER BY t.closed_at DESC");

// Get user info
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Ticket Reports - Ticketing System</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <h1><i class="fas fa-chart-bar"></i> Ticket Reports</h1>
        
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
            <h2><i class="fas fa-clock"></i> Ticket Closing Time Report</h2>
            <table>
                <tr>
                    <th>ID</th>
                    <th>Title</th>
                    <th>Category</th>
                    <th>Department</th>
                    <th>Creator</th>
                    <th>Approvers</th>
                    <th>Status</th>
                    <th>Closing Time</th>
                </tr>
                <?php while ($ticket = $tickets->fetch()): ?>
                <?php 
                $approver_names = explode(',', $ticket['approver_names']);
                $approver_statuses = explode(',', $ticket['approver_statuses']);
                
                $approvers_html = '';
                for ($i = 0; $i < count($approver_names); $i++) {
                    if (!empty($approver_names[$i])) {
                        $status_class = $approver_statuses[$i] == 'approved' ? 'approved' : 
                                       ($approver_statuses[$i] == 'rejected' ? 'rejected' : 'pending');
                        $approvers_html .= '<div class="approval-step ' . $status_class . '">';
                        $approvers_html .= ($i + 1) . '. ' . htmlspecialchars($approver_names[$i]);
                        $approvers_html .= ' <span class="status-indicator">(' . $approver_statuses[$i] . ')</span>';
                        $approvers_html .= '</div>';
                    }
                }
                
                $seconds = $ticket['closing_time'];
                $days = floor($seconds / 86400);
                $hours = floor(($seconds % 86400) / 3600);
                $minutes = floor(($seconds % 3600) / 60);
                $seconds = $seconds % 60;
                
                $closing_time = "$days days, $hours hours, $minutes minutes, $seconds seconds";
                ?>
                <tr>
                    <td>#<?php echo $ticket['id']; ?></td>
                    <td><strong><?php echo htmlspecialchars($ticket['title']); ?></strong></td>
                    <td><?php echo htmlspecialchars($ticket['cat_name']); ?></td>
                    <td><?php echo htmlspecialchars($ticket['dept_name']); ?></td>
                    <td><?php echo htmlspecialchars($ticket['creator_name']); ?></td>
                    <td><?php echo $approvers_html; ?></td>
                    <td><span class="status <?php echo $ticket['status']; ?>"><?php echo ucfirst($ticket['status']); ?></span></td>
                    <td><?php echo $closing_time; ?></td>
                </tr>
                <?php endwhile; ?>
            </table>
        </div>
    </div>
</body>
</html>