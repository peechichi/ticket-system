<?php
include 'config.php';

$department_id = $_GET['department_id'];

$stmt = $pdo->prepare("SELECT id, name FROM users WHERE role = 'approver' AND department_id = ?");
$stmt->execute([$department_id]);

$options = '<option value="">Select an approver</option>';
while ($approver = $stmt->fetch()) {
    $options .= '<option value="' . $approver['id'] . '">' . htmlspecialchars($approver['name']) . '</option>';
}

echo $options;
?>