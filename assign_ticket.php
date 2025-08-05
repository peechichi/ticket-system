<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: index.php');
    exit;
}

$ticket_id = $_GET['id'];

// Get ticket details
$stmt = $pdo->prepare("SELECT t.*, d.name as dept_name 
                        FROM tickets t 
                        JOIN departments d ON t.department_id = d.id 
                        WHERE t.id = ?");
$stmt->execute([$ticket_id]);
$ticket = $stmt->fetch();

if (!$ticket) {
    die("Ticket not found");
}

// Get approvers for the ticket's department
$approvers = $pdo->prepare("SELECT id, name FROM users WHERE role = 'approver' AND department_id = ?");
$approvers->execute([$ticket['department_id']]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $approver_id = $_POST['approver_id'];
    
    $stmt = $pdo->prepare("UPDATE tickets SET approver_id = ? WHERE id = ?");
    $stmt->execute([$approver_id, $ticket_id]);
    
    header('Location: index.php');
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Assign Ticket</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h1>Assign Ticket #<?php echo $ticket_id; ?></h1>
        <a href="index.php">Back to Dashboard</a>
        
        <h2><?php echo htmlspecialchars($ticket['title']); ?></h2>
        <p><strong>Department:</strong> <?php echo htmlspecialchars($ticket['dept_name']); ?></p>
        <p><strong>Status:</strong> <?php echo ucfirst($ticket['status']); ?></p>
        
        <form method="post">
            <div>
                <label>Assign to Approver:</label>
                <select name="approver_id" required>
                    <option value="">Select an approver</option>
                    <?php while ($approver = $approvers->fetch()): ?>
                        <option value="<?php echo $approver['id']; ?>" 
                                <?php echo ($ticket['approver_id'] == $approver['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($approver['name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div>
                <button type="submit">Assign Ticket</button>
            </div>
        </form>
    </div>
</body>
</html>