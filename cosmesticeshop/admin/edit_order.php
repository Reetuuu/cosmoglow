<?php
include '../config.php';
if (!isset($_SESSION['admin_id']) || !checkAdminRole('admin')) {
  header('Location: login.php');
  exit;
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
  header('Location: orders.php');
  exit;
}

$order_id = (int)$_GET['id'];

// Fetch order with user JOIN
$stmt = $pdo->prepare("SELECT o.*, u.firstname as user_name, u.email as user_email FROM orders o LEFT JOIN users u ON o.user_id = u.id WHERE o.id = ?");
$stmt->execute([$order_id]);
$order = $stmt->fetch();

if (!$order) {
  header('Location: orders.php');
  exit;
}

// Parse items JSON (e.g., [{"product_id":1,"quantity":2}])
$items = json_decode($order['items'] ?? '[]', true) ?? [];
$items_html = '';
$total_items = 0;
if (!empty($items)) {
  $items_html = '<ul style="list-style: none; padding: 0;">';
  foreach ($items as $item) {
    $product_stmt = $pdo->prepare("SELECT name, price FROM products WHERE id = ?");
    $product_stmt->execute([$item['product_id']]);
    $product = $product_stmt->fetch();
    $subtotal = $item['quantity'] * ($product['price'] ?? 0);
    $total_items += $item['quantity'];
    $items_html .= '<li style="border-bottom: 1px solid var(--gray-200); padding: 8px 0; display: flex; justify-content: space-between;">'
                 . '<span>' . htmlspecialchars($product['name'] ?? 'Unknown Product') . '</span>'
                 . '<span>' . $item['quantity'] . ' &times; $' . number_format($product['price'] ?? 0, 2) . ' = $' . number_format($subtotal, 2) . '</span>'
                 . '</li>';
  }
  $items_html .= '</ul>';
} else {
  $items_html = '<p style="color: var(--gray-500); text-align: center;">No items in this order.</p>';
}

// Status mapping for display
$status_display = [
  0 => 'Cancelled',
  1 => 'Pending',
  2 => 'Shipped',
  3 => 'Delivered'
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>View Order #<?php echo htmlspecialchars($order['ref_code']); ?> - CosmoGlow</title>
  <link rel="stylesheet" href="../style.css">
</head>
<body class="admin-page">
  <div class="admin-container">
    <header class="admin-header">
      <h1>View Order #<?php echo htmlspecialchars($order['ref_code']); ?></h1>
      <div class="admin-nav">
        <a href="<?php echo checkAdminRole('superadmin') ? 'dashboard.php' : 'limited_dashboard.php'; ?>">Dashboard</a>
        <a href="products.php">Products</a>
        <a href="users.php" <?php if (!checkAdminRole('superadmin')) echo 'style="display: none;"'; ?>>Users</a>
        <a href="orders.php">Orders</a>
        <a href="../logout.php">Logout</a>
      </div>
    </header>

    <div class="admin-form" style="max-width: 900px;">
      <h2>Order Details</h2>
      <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 24px; margin-bottom: 32px;">
        <div class="form-group">
          <label><strong>Ref Code</strong></label>
          <p><?php echo htmlspecialchars($order['ref_code']); ?></p>
        </div>
        <div class="form-group">
          <label><strong>Status</strong></label>
          <p class="status <?php echo strtolower($status_display[$order['status']] ?? 'unknown'); ?>">
            <?php echo $status_display[$order['status']] ?? 'Unknown'; ?>
          </p>
        </div>
        <div class="form-group">
          <label><strong>Total Amount</strong></label>
          <p style="font-size: 24px; font-weight: bold; color: var(--baby-pink-600);">$<?php echo number_format($order['total_amount'], 2); ?></p>
        </div>
        <div class="form-group">
          <label><strong>Date Created</strong></label>
          <p><?php echo date('M j, Y g:i A', strtotime($order['date_created'])); ?></p>
        </div>
        <div class="form-group">
          <label><strong>User</strong></label>
          <p><?php echo htmlspecialchars($order['user_name'] ?? 'Guest'); ?> <br><small><?php echo htmlspecialchars($order['user_email'] ?? 'N/A'); ?></small></p>
        </div>
        <div class="form-group">
          <label><strong>Delivery Address</strong></label>
          <p><?php echo nl2br(htmlspecialchars($order['delivery_address'] ?? 'N/A')); ?></p>
        </div>
      </div>

      <h3>Order Items (<?php echo $total_items; ?> items)</h3>
      <div style="background: var(--gray-50); padding: 20px; border-radius: 8px; border: 1px solid var(--gray-200);">
        <?php echo $items_html; ?>
      </div>

      <div style="display: flex; gap: 12px; justify-content: flex-end; margin-top: 32px;">
        <a href="orders.php" class="btn" style="background: var(--gray-500); padding: 12px 24px;">Back to Orders</a>
      </div>
    </div>
  </div>
</body>
</html>