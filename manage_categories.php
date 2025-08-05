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
    if (isset($_POST['add_category'])) {
        $name = $_POST['name'];
        $description = $_POST['description'];
        
        $stmt = $pdo->prepare("INSERT INTO categories (name, description) VALUES (?, ?)");
        $stmt->execute([$name, $description]);
        
        $success = "Category added successfully!";
    }
    
    if (isset($_POST['edit_category'])) {
        $id = $_POST['id'];
        $name = $_POST['name'];
        $description = $_POST['description'];
        
        $stmt = $pdo->prepare("UPDATE categories SET name = ?, description = ? WHERE id = ?");
        $stmt->execute([$name, $description, $id]);
        
        $success = "Category updated successfully!";
    }
    
    if (isset($_POST['delete_category'])) {
        $id = $_POST['id'];
        
        // Check if category is in use
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE category_id = ?");
        $stmt->execute([$id]);
        $count = $stmt->fetchColumn();
        
        if ($count == 0) {
            $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
            $stmt->execute([$id]);
            
            $success = "Category deleted successfully!";
        } else {
            $error = "Cannot delete category. It is being used by tickets.";
        }
    }
}

// Get all categories
$categories = $pdo->query("SELECT * FROM categories ORDER BY name");

// Get user info
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Manage Categories - Ticketing System</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <h1><i class="fas fa-tags"></i> Manage Categories</h1>
        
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
            <h2><i class="fas fa-plus-circle"></i> Add New Category</h2>
            <form method="post">
                <div>
                    <label><i class="fas fa-tag"></i> Category Name:</label>
                    <input type="text" name="name" required placeholder="Enter category name">
                </div>
                <div>
                    <label><i class="fas fa-align-left"></i> Description:</label>
                    <textarea name="description" placeholder="Enter category description"></textarea>
                </div>
                <div>
                    <button type="submit" name="add_category"><i class="fas fa-plus"></i> Add Category</button>
                </div>
            </form>
        </div>
        
        <div class="section-card">
            <h2><i class="fas fa-list"></i> Existing Categories</h2>
            <table>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Description</th>
                    <th>Actions</th>
                </tr>
                <?php while ($category = $categories->fetch()): ?>
                <tr>
                    <td>#<?php echo $category['id']; ?></td>
                    <td><strong><?php echo htmlspecialchars($category['name']); ?></strong></td>
                    <td><?php echo htmlspecialchars($category['description']); ?></td>
                    <td>
                        <button class="edit-btn" onclick="editCategory(<?php echo $category['id']; ?>, '<?php echo addslashes($category['name']); ?>', '<?php echo addslashes($category['description']); ?>')"><i class="fas fa-edit"></i> Edit</button>
                        <form method="post" style="display:inline;">
                            <input type="hidden" name="id" value="<?php echo $category['id']; ?>">
                            <button type="submit" name="delete_category" class="delete-btn" onclick="return confirm('Are you sure you want to delete this category?')"><i class="fas fa-trash"></i> Delete</button>
                        </form>
                    </td>
                </tr>
                <?php endwhile; ?>
            </table>
        </div>
    </div>
    
    <!-- Edit Category Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2><i class="fas fa-edit"></i> Edit Category</h2>
            <form method="post">
                <input type="hidden" name="id" id="edit_id">
                <div>
                    <label><i class="fas fa-tag"></i> Category Name:</label>
                    <input type="text" name="name" id="edit_name" required>
                </div>
                <div>
                    <label><i class="fas fa-align-left"></i> Description:</label>
                    <textarea name="description" id="edit_description"></textarea>
                </div>
                <div>
                    <button type="submit" name="edit_category"><i class="fas fa-save"></i> Update Category</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        // Modal functionality
        const modal = document.getElementById("editModal");
        const span = document.getElementsByClassName("close")[0];
        
        function editCategory(id, name, description) {
            document.getElementById("edit_id").value = id;
            document.getElementById("edit_name").value = name;
            document.getElementById("edit_description").value = description;
            modal.style.display = "block";
        }
        
        span.onclick = function() {
            modal.style.display = "none";
        }
        
        window.onclick = function(event) {
            if (event.target == modal) {
                modal.style.display = "none";
            }
        }
    </script>
</body>
</html>