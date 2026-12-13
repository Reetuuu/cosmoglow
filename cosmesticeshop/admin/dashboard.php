<?php
include '../config.php';

// Check session (allow from main login)
if (!isset($_SESSION['admin_id']) && ! (isset($_SESSION['user_id']) && $_SESSION['role'] == 3)) {
  header('Location: login.php');
  exit;
}

// Fetch stats
$total_users = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 1")->fetchColumn();  // Buyers only
$total_products = $pdo->query("SELECT COUNT(*) FROM products WHERE status=1")->fetchColumn();
$total_orders = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$total_revenue = $pdo->query("SELECT SUM(total_amount) FROM orders")->fetchColumn() ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <title>Super Admin Dashboard - CosmoGlow</title>
  <link rel="stylesheet" href="../style.css">
</head>
<body class="admin-page">
  <div class="admin-container">
    <header class="admin-header">
      <h1>Super Admin Dashboard</h1>
      <div class="admin-nav">
        <a href="dashboard.php" class="active">Dashboard</a>
        <a href="products.php">Products</a>
        <a href="users.php">Users</a>
        <a href="orders.php">Orders</a>
        <a href="brands.php"> Manage Brands</a>
        <a href="categories.php"> Manage Categories</a>
        <a href="admins.php">Manage Admins</a>
       
        <a href="../logout.php">Logout</a>
      </div>
    </header>

    <div class="dashboard-stats">
      <div class="stat-card">
        <div class="stat-number"><?php echo $total_users; ?></div>
        <div class="stat-label">Total Buyers</div>
      </div>
      <div class="stat-card">
        <div class="stat-number"><?php echo $total_products; ?></div>
        <div class="stat-label">Active Products</div>
      </div>
      <div class="stat-card">
        <div class="stat-number"><?php echo $total_orders; ?></div>
        <div class="stat-label">Total Orders</div>
      </div>
      <div class="stat-card">
        <div class="stat-number">Rs. <?php echo number_format($total_revenue, 2); ?></div>
        <div class="stat-label">Revenue</div>
      </div>
    </div>
  </div>
</body>
</html>