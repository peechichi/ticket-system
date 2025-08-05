<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$ticket_id = $_GET['id'] ?? 0;

// Get ticket details
$stmt = $pdo->prepare("SELECT t.*, d.name as dept_name, c.name as cat_name, u.name as creator_name,
                           (SELECT u2.name FROM users u2 WHERE u2.id = t.status_updated_by) as status_updated_by_name
                    FROM tickets t 
                    JOIN departments d ON t.department_id = d.id 
                    JOIN categories c ON t.category_id = c.id 
                    JOIN users u ON t.created_by = u.id 
                    WHERE t.id = ?");
$stmt->execute([$ticket_id]);
$ticket = $stmt->fetch();

if (!$ticket) {
    die("Ticket not found");
}

// Get ticket comments
$stmt = $pdo->prepare("SELECT tc.*, u.name as user_name, u.role as user_role 
                    FROM ticket_comments tc 
                    JOIN users u ON tc.user_id = u.id 
                    WHERE tc.ticket_id = ? 
                    ORDER BY tc.created_at ASC");
$stmt->execute([$ticket_id]);
$comments = $stmt->fetchAll();

// Get user info
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

// Handle comment submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_comment'])) {
        $comment = $_POST['comment'];
        
        if (!empty($comment)) {
            $stmt = $pdo->prepare("INSERT INTO ticket_comments (ticket_id, user_id, comment) VALUES (?, ?, ?)");
            $stmt->execute([$ticket_id, $user['id'], $comment]);
            
            header("Location: view_ticket.php?id=$ticket_id");
            exit;
        }
    }
    
    if (isset($_POST['update_status'])) {
        $new_status = $_POST['status'];
        
        if (in_array($new_status, ['pending', 'approved', 'rejected', 'cancelled'])) {
            $pdo->beginTransaction();
            
            try {
                // Update ticket status
                $stmt = $pdo->prepare("UPDATE tickets SET status = ?, status_updated_by = ? WHERE id = ?");
                $stmt->execute([$new_status, $user['id'], $ticket_id]);
                
                // If status is closed, set closed_at
                if (in_array($new_status, ['approved', 'rejected', 'cancelled'])) {
                    $stmt = $pdo->prepare("UPDATE tickets SET closed_at = NOW() WHERE id = ?");
                    $stmt->execute([$ticket_id]);
                } else {
                    $stmt = $pdo->prepare("UPDATE tickets SET closed_at = NULL WHERE id = ?");
                    $stmt->execute([$ticket_id]);
                }
                
                // Add system comment
                $system_comment = "Status updated to " . ucfirst($new_status) . " by " . $user['name'];
                $stmt = $pdo->prepare("INSERT INTO ticket_comments (ticket_id, user_id, comment) VALUES (?, ?, ?)");
                $stmt->execute([$ticket_id, $user['id'], $system_comment]);
                
                $pdo->commit();
                header("Location: view_ticket.php?id=$ticket_id");
                exit;
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = "Error updating status: " . $e->getMessage();
            }
        }
    }
}

// Get current approver info
$current_approver = null;
$stmt = $pdo->prepare("SELECT ta.approver_id, u.name as approver_name 
                        FROM ticket_approvals ta 
                        JOIN users u ON ta.approver_id = u.id 
                        WHERE ta.ticket_id = ? AND ta.status = 'pending' 
                        ORDER BY ta.sequence_order ASC LIMIT 1");
$stmt->execute([$ticket_id]);
$approval = $stmt->fetch();

if ($approval) {
    $current_approver = $approval['approver_name'];
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>View Ticket #<?php echo $ticket_id; ?> - Ticketing System</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <h1><i class="fas fa-ticket-alt"></i> View Ticket #<?php echo $ticket_id; ?></h1>
        
        <div class="user-info">
            <div>
                <span class="badge badge-<?php echo $user['role']; ?>"><?php echo ucfirst($user['role']); ?></span>
                <strong>Welcome, <?php echo htmlspecialchars($user['name']); ?></strong>
            </div>
            <div>
                <a href="index.php" class="cancel"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
                <a href="profile.php" class="profile-link"><i class="fas fa-user"></i> My Profile</a>
                <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
        
        <?php if (isset($error)): ?>
            <div class="error"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="ticket-view-grid">
            <!-- Ticket Details Card -->
            <div class="section-card">
                <h2><i class="fas fa-info-circle"></i> Ticket Details</h2>
                <div class="ticket-info">
                    <div class="info-row">
                        <label>Title:</label>
                        <span><?php echo htmlspecialchars($ticket['title']); ?></span>
                    </div>
                    <div class="info-row">
                        <label>Category:</label>
                        <span><?php echo htmlspecialchars($ticket['cat_name']); ?></span>
                    </div>
                    <div class="info-row">
                        <label>Department:</label>
                        <span><?php echo htmlspecialchars($ticket['dept_name']); ?></span>
                    </div>
                    <div class="info-row">
                        <label>Created By:</label>
                        <span><?php echo htmlspecialchars($ticket['creator_name']); ?></span>
                    </div>
                    <div class="info-row">
                        <label>Created At:</label>
                        <span><?php echo date('M d, Y H:i', strtotime($ticket['created_at'])); ?></span>
                    </div>
                    <div class="info-row">
                        <label>Status:</label>
                        <span class="status <?php echo $ticket['status']; ?>"><?php echo ucfirst($ticket['status']); ?></span>
                    </div>
                    <?php if ($ticket['closed_at']): ?>
                    <div class="info-row">
                        <label>Closed At:</label>
                        <span><?php echo date('M d, Y H:i', strtotime($ticket['closed_at'])); ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if ($ticket['status_updated_by_name']): ?>
                    <div class="info-row">
                        <label>Status Updated By:</label>
                        <span><?php echo htmlspecialchars($ticket['status_updated_by_name']); ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if ($current_approver): ?>
                    <div class="info-row">
                        <label>Current Approver:</label>
                        <span><?php echo htmlspecialchars($current_approver); ?></span>
                    </div>
                    <?php endif; ?>
                </div>
                
                <div class="ticket-description">
                    <h3><i class="fas fa-align-left"></i> Description</h3>
                    <div class="description-content">
                        <?php echo nl2br(htmlspecialchars($ticket['description'])); ?>
                    </div>
                </div>
            </div>
            
            <!-- Actions Card -->
            <div class="section-card">
                <h2><i class="fas fa-cogs"></i> Actions</h2>
                
                <!-- Status Update Form -->
                <?php if ($user['role'] === 'admin' || ($user['role'] === 'approver' && $user['id'] == $approval['approver_id'])): ?>
                <form method="post" class="status-form">
                    <div>
                        <label><i class="fas fa-exchange-alt"></i> Update Status:</label>
                        <select name="status" required>
                            <option value="">Select status</option>
                            <option value="pending" <?php echo $ticket['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="approved" <?php echo $ticket['status'] === 'approved' ? 'selected' : ''; ?>>Approved</option>
                            <option value="rejected" <?php echo $ticket['status'] === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                            <option value="cancelled" <?php echo $ticket['status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                    </div>
                    <div>
                        <button type="submit" name="update_status"><i class="fas fa-save"></i> Update Status</button>
                    </div>
                </form>
                <?php endif; ?>
                
                <!-- Approval Actions -->
                <?php if ($ticket['status'] === 'pending'): ?>
                    <?php if (($user['role'] === 'approver' || $user['role'] === 'technician') && $user['id'] == $approval['approver_id']): ?>
                    <div class="action-buttons">
                        <a href="process_ticket.php?action=approve&id=<?php echo $ticket_id; ?>" class="approve"><i class="fas fa-check"></i> Approve</a>
                        <a href="process_ticket.php?action=reject&id=<?php echo $ticket_id; ?>" class="reject"><i class="fas fa-times"></i> Reject</a>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($user['role'] === 'admin'): ?>
                    <div class="action-buttons">
                        <a href="process_ticket.php?action=approve&id=<?php echo $ticket_id; ?>" class="approve"><i class="fas fa-check"></i> Approve</a>
                        <a href="process_ticket.php?action=reject&id=<?php echo $ticket_id; ?>" class="reject"><i class="fas fa-times"></i> Reject</a>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($user['id'] == $ticket['created_by'] || $user['role'] === 'admin'): ?>
                    <div class="action-buttons">
                        <a href="process_ticket.php?action=cancel&id=<?php echo $ticket_id; ?>" class="cancel"><i class="fas fa-ban"></i> Cancel</a>
                    </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Comments Section -->
        <div class="section-card">
            <h2><i class="fas fa-comments"></i> Comments & Updates</h2>
            
            <!-- Add Comment Form -->
            <form method="post" class="comment-form">
                <div>
                    <label><i class="fas fa-comment"></i> Add Comment:</label>
                    <textarea name="comment" rows="3" placeholder="Enter your comment or update..." required></textarea>
                </div>
                <div>
                    <button type="submit" name="add_comment"><i class="fas fa-paper-plane"></i> Post Comment</button>
                </div>
            </form>
            
            <!-- Comments List -->
            <div class="comments-list">
                <?php if (empty($comments)): ?>
                    <div class="no-comments">
                        <i class="fas fa-comment-slash"></i> No comments yet. Be the first to comment.
                    </div>
                <?php else: ?>
                    <?php foreach ($comments as $comment): ?>
                    <div class="comment">
                        <div class="comment-header">
                            <div class="comment-author">
                                <span class="badge badge-<?php echo $comment['user_role']; ?>"><?php echo ucfirst($comment['user_role']); ?></span>
                                <strong><?php echo htmlspecialchars($comment['user_name']); ?></strong>
                            </div>
                            <div class="comment-date">
                                <i class="fas fa-clock"></i> <?php echo date('M d, Y H:i', strtotime($comment['created_at'])); ?>
                            </div>
                        </div>
                        <div class="comment-content">
                            <?php echo nl2br(htmlspecialchars($comment['comment'])); ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <style>
        /* Ticket View Styles */
        .ticket-view-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }
        
        @media (max-width: 768px) {
            .ticket-view-grid {
                grid-template-columns: 1fr;
            }
        }
        
        .ticket-info {
            margin-bottom: 2rem;
        }
        
        .info-row {
            display: flex;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 1px solid var(--border-color);
        }
        
        .info-row label {
            font-weight: 600;
            color: var(--text-dark);
            min-width: 150px;
            margin-right: 1rem;
        }
        
        .ticket-description {
            margin-top: 2rem;
        }
        
        .description-content {
            background: var(--bg-light);
            padding: 1rem;
            border-radius: 6px;
            line-height: 1.6;
        }
        
        .status-form {
            background: var(--bg-light);
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
        }
        
        .action-buttons {
            display: flex;
            gap: 1rem;
            margin-bottom: 1rem;
        }
        
        .comment-form {
            background: var(--bg-light);
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 2rem;
        }
        
        .comments-list {
            max-height: 400px;
            overflow-y: auto;
        }
        
        .comment {
            background: var(--bg-white);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
            transition: all 0.3s ease;
        }
        
        .comment:hover {
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        .comment-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.5rem;
        }
        
        .comment-author {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .comment-date {
            color: var(--text-light);
            font-size: 0.9rem;
        }
        
        .comment-content {
            line-height: 1.6;
        }
        
        .no-comments {
            text-align: center;
            padding: 2rem;
            color: var(--text-light);
            font-style: italic;
        }
    </style>
</body>
</html>