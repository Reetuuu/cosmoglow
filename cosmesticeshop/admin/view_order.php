<?php
include '../config.php';
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
  header('Location: orders.php');
  exit;
}

$order_id = (int)$_GET['id'];
if (!isset($_SESSION['admin_id']) && ! (isset($_SESSION['user_id']) && $_SESSION['role'] >= 2)) {
  header('Location: login.php');
  exit;
}

// Fetch order
$stmt = $pdo->prepare("SELECT o.*, u.firstname as user_name FROM orders o LEFT JOIN users u ON o.user_id = u.id WHERE o.id = ?");
$stmt->execute([$order_id]);
$order = $stmt->fetch();
if (!$order) {
  header('Location: orders.php');
  exit;
}

// Parse items from JSON
$items = json_decode($order['items_json'], true) ?? [];

// Update Status (if POST)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
  $status = (int)$_POST['status'];
  $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
  if ($stmt->execute([$status, $order_id])) {
    $message = 'Status updated!';
    // Refresh order
    header('Location: view_order.php?id=' . $order_id);
    exit;
  }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <title>View Order - CosmoGlow Admin</title>
  <link rel="stylesheet" href="../style.css">
</head>
<body class="admin-page">
  <div class="admin-container">
    <header class="admin-header">
      <h1>Order Details</h1>
      <div class="admin-nav">
        <a href="<?php echo ($_SESSION['admin_role'] ?? $_SESSION['role']) == 3 ? 'dashboard.php' : 'limited_dashboard.php'; ?>">Dashboard</a>
        <a href="products.php">Products</a>
        <?php if (($_SESSION['admin_role'] ?? $_SESSION['role']) == 3): ?>
          <a href="users.php">Users</a>
        <?php endif; ?>
        <a href="orders.php">Orders</a>
        <a href="../logout.php">Logout</a>
      </div>
    </header>

    <?php if (isset($message)): ?><div class="success"><?php echo $message; ?></div><?php endif; ?>

    <div class="admin-form">
      <h2>Order #<?php echo htmlspecialchars($order['ref_code']); ?></h2>
      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-bottom: 24px;">
        <div>
          <h3>Customer Info</h3>
          <p><strong>Name:</strong> <?php echo htmlspecialchars($order['user_name'] ?? 'Guest'); ?></p>
          <p><strong>Street No:</strong> <?php echo htmlspecialchars($order['street_no']); ?></p>
          <p><strong>Delivery Address:</strong> <?php echo htmlspecialchars($order['delivery_address']); ?></p>
          <p><strong>Total:</strong> Rs. <?php echo number_format($order['total_amount'], 2); ?></p>
        </div>
        <div>
          <h3>Status</h3>
          <form method="POST">
            <select name="status" onchange="this.form.submit()" style="padding: 8px; border: 1px solid var(--gray-200); border-radius: 4px;">
              <option value="1" <?php echo $order['status'] == 1 ? 'selected' : ''; ?>>Pending</option>
              <option value="2" <?php echo $order['status'] == 2 ? 'selected' : ''; ?>>Shipped</option>
              <option value="3" <?php echo $order['status'] == 3 ? 'selected' : ''; ?>>Delivered</option>
              <option value="0" <?php echo $order['status'] == 0 ? 'selected' : ''; ?>>Cancelled</option>
            </select>
            <input type="hidden" name="update_status" value="1">
          </form>
          <p><strong>Date:</strong> <?php echo date('M j, Y', strtotime($order['date_created'])); ?></p>
        </div>
      </div>

      <h3>Order Items</h3>
      <table class="admin-table">
        <thead>
          <tr>
            <th>Product</th>
            <th>Quantity</th>
            <th>Price</th>
            <th>Total</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($items as $item): ?>
            <tr>
              <td><?php echo htmlspecialchars($item['name']); ?></td>
              <td><?php echo $item['quantity']; ?></td>
              <td>Rs. <?php echo number_format($item['price'], 2); ?></td>
              <td>Rs. <?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <a href="orders.php" class="btn btn-secondary" style="margin-top: 16px;">Back to Orders</a>
    </div>
  </div>
</body>
</html>