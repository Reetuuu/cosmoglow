<?php
include '../config.php';

if (!isset($_SESSION['admin_id']) && !(isset($_SESSION['user_id']) && $_SESSION['role'] >= 2)) {
    header('Location: login.php');
    exit;
}

$message = '';

// ====================== ADD NEW CATEGORY ======================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_category'])) {
    $name = trim($_POST['name']);
    $status = isset($_POST['status']) ? 1 : 0;

    if (!empty($name)) {
        $stmt = $pdo->prepare("INSERT INTO categories (name, status) VALUES (?, ?)");
        if ($stmt->execute([$name, $status])) {
            $message = '✅ Category added successfully!';
        } else {
            $message = '❌ Failed to add category.';
        }
    } else {
        $message = '❌ Category name is required.';
    }
}

// ====================== DELETE CATEGORY ======================
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $pdo->prepare("DELETE FROM categories WHERE id = ?")->execute([$id]);
    header('Location: categories.php');
    exit;
}

// ====================== FETCH ALL CATEGORIES ======================
$stmt = $pdo->prepare("SELECT * FROM categories ORDER BY name ASC");
$stmt->execute();
$categories = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Categories - CosmoGlow</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        .admin-table th, .admin-table td { padding: 16px; }
        .btn-admin { padding: 10px 20px; border-radius: 8px; font-weight: 600; }
        .btn-edit { background: #3b82f6; color: white; }
        .btn-delete { background: #ef4444; color: white; }
    </style>
</head>
<body class="admin-page">
    <div class="admin-container">
        <header class="admin-header">
            <h1>Manage Categories</h1>
            <div class="admin-nav">
                <a href="<?php echo ($_SESSION['admin_role'] ?? $_SESSION['role']) == 3 ? 'dashboard.php' : 'limited_dashboard.php'; ?>">Dashboard</a>
                <a href="products.php">Products</a>
                <a href="categories.php" class="active">Categories</a>
                <?php if (($_SESSION['admin_role'] ?? $_SESSION['role']) == 3): ?>
                    <a href="users.php">Users</a>
                <?php endif; ?>
                <a href="orders.php">Orders</a>
                <a href="../logout.php">Logout</a>
            </div>
        </header>

        <?php if ($message): ?>
            <div style="padding:15px; margin:20px 0; border-radius:8px; background:#e8f5e9; color:#2e7d32;">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <!-- Add New Category Form -->
        <div class="admin-form" style="margin-bottom:40px;">
            <h2>Add New Category</h2>
            <form method="POST">
                <div class="form-group">
                    <label>Category Name</label>
                    <input type="text" name="name" placeholder="e.g. Skincare, Makeup, Haircare" required>
                </div>
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="status" value="1" checked> Active
                    </label>
                </div>
                <button type="submit" name="add_category" class="btn-admin" style="background:var(--baby-pink-500); color:white;">Add Category</button>
            </form>
        </div>

        <!-- Categories List -->
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Category Name</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($categories as $cat): ?>
                <tr>
                    <td><?php echo $cat['id']; ?></td>
                    <td><?php echo htmlspecialchars($cat['name']); ?></td>
                    <td>
                        <span style="background:<?php echo $cat['status'] ? '#22c55e' : '#ef4444'; ?>; color:white; padding:4px 12px; border-radius:9999px;">
                            <?php echo $cat['status'] ? 'Active' : 'Inactive'; ?>
                        </span>
                    </td>
                    <td>
                        <a href="?delete=<?php echo $cat['id']; ?>" onclick="return confirm('Delete this category?')" 
                           class="btn-admin btn-delete">Delete</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</body>
</html>