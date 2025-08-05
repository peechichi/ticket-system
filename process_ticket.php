<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$action = $_GET['action'];
$ticket_id = $_GET['id'];

// Verify user permissions
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

$stmt = $pdo->prepare("SELECT * FROM tickets WHERE id = ?");
$stmt->execute([$ticket_id]);
$ticket = $stmt->fetch();

if (!$ticket) {
    die("Ticket not found");
}

// Process actions
switch ($action) {
    case 'approve':
        // Check if user is an approver for this ticket
        $stmt = $pdo->prepare("SELECT * FROM ticket_approvals 
                               WHERE ticket_id = ? AND approver_id = ? AND status = 'pending'");
        $stmt->execute([$ticket_id, $user_id]);
        $approval = $stmt->fetch();
        
        if ($approval) {
            $pdo->beginTransaction();
            
            try {
                // Update this approval to approved
                $stmt = $pdo->prepare("UPDATE ticket_approvals SET status = 'approved' 
                                       WHERE ticket_id = ? AND approver_id = ?");
                $stmt->execute([$ticket_id, $user_id]);
                
                // Check if there's a next approver in sequence
                $stmt = $pdo->prepare("SELECT * FROM ticket_approvals 
                                       WHERE ticket_id = ? AND sequence_order > ? AND status = 'pending'
                                       ORDER BY sequence_order ASC LIMIT 1");
                $stmt->execute([$ticket_id, $approval['sequence_order']]);
                $next_approval = $stmt->fetch();
                
                if ($next_approval) {
                    // There's a next approver, ticket remains pending
                    // Do nothing to ticket status
                } else {
                    // No more approvers, check if all are approved
                    $stmt = $pdo->prepare("SELECT COUNT(*) as total, 
                                          SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved 
                                          FROM ticket_approvals 
                                          WHERE ticket_id = ?");
                    $stmt->execute([$ticket_id]);
                    $result = $stmt->fetch();
                    
                    if ($result['total'] == $result['approved']) {
                        // All approvers have approved
                        $stmt = $pdo->prepare("UPDATE tickets SET status = 'approved', closed_at = NOW(), status_updated_by = ? WHERE id = ?");
                        $stmt->execute([$user_id, $ticket_id]);
                    }
                }
                
                // Add system comment
                $system_comment = "Ticket approved by " . $user['name'];
                $stmt = $pdo->prepare("INSERT INTO ticket_comments (ticket_id, user_id, comment) VALUES (?, ?, ?)");
                $stmt->execute([$ticket_id, $user_id, $system_comment]);
                
                $pdo->commit();
            } catch (Exception $e) {
                $pdo->rollBack();
                die("Error approving ticket: " . $e->getMessage());
            }
        }
        break;
        
    case 'reject':
        // Check if user is an approver for this ticket
        $stmt = $pdo->prepare("SELECT * FROM ticket_approvals 
                               WHERE ticket_id = ? AND approver_id = ? AND status = 'pending'");
        $stmt->execute([$ticket_id, $user_id]);
        $approval = $stmt->fetch();
        
        if ($approval) {
            $pdo->beginTransaction();
            
            try {
                // Update this approval to rejected
                $stmt = $pdo->prepare("UPDATE ticket_approvals SET status = 'rejected' 
                                       WHERE ticket_id = ? AND approver_id = ?");
                $stmt->execute([$ticket_id, $user_id]);
                
                // Update ticket status to rejected
                $stmt = $pdo->prepare("UPDATE tickets SET status = 'rejected', closed_at = NOW(), status_updated_by = ? WHERE id = ?");
                $stmt->execute([$user_id, $ticket_id]);
                
                // Add system comment
                $system_comment = "Ticket rejected by " . $user['name'];
                $stmt = $pdo->prepare("INSERT INTO ticket_comments (ticket_id, user_id, comment) VALUES (?, ?, ?)");
                $stmt->execute([$ticket_id, $user_id, $system_comment]);
                
                $pdo->commit();
            } catch (Exception $e) {
                $pdo->rollBack();
                die("Error rejecting ticket: " . $e->getMessage());
            }
        }
        break;
        
    case 'cancel':
        if ($user['id'] == $ticket['created_by'] || $user['role'] === 'admin') {
            $pdo->beginTransaction();
            
            try {
                // Update ticket status to cancelled
                $stmt = $pdo->prepare("UPDATE tickets SET status = 'cancelled', closed_at = NOW(), status_updated_by = ? WHERE id = ?");
                $stmt->execute([$user_id, $ticket_id]);
                
                // Add system comment
                $system_comment = "Ticket cancelled by " . $user['name'];
                $stmt = $pdo->prepare("INSERT INTO ticket_comments (ticket_id, user_id, comment) VALUES (?, ?, ?)");
                $stmt->execute([$ticket_id, $user_id, $system_comment]);
                
                $pdo->commit();
            } catch (Exception $e) {
                $pdo->rollBack();
                die("Error cancelling ticket: " . $e->getMessage());
            }
        }
        break;
}

header('Location: view_ticket.php?id=' . $ticket_id);
exit;
?>