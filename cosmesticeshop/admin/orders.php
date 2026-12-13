<?php
include '../config.php';

if (!isset($_SESSION['admin_id']) && !(isset($_SESSION['user_id']) && $_SESSION['role'] >= 2)) {
    header('Location: login.php');
    exit;
}

$message = '';

// Status mapping (string to int)
$status_map = ['pending' => 1, 'shipped' => 2, 'delivered' => 3, 'cancelled' => 0];

// ==================== FETCH ORDERS (THIS WAS MISSING!) ====================
$stmt = $pdo->prepare("
    SELECT o.*, u.firstname AS user_name 
    FROM orders o 
    LEFT JOIN users u ON o.user_id = u.id 
    ORDER BY o.date_created DESC
");
$stmt->execute();
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
// =====================================================================

// Update Status
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $order_id = (int)$_POST['order_id'];
    $status_str = trim($_POST['status']);
    $status = $status_map[$status_str] ?? 1;

    $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
    if ($stmt->execute([$status, $order_id])) {
        $message = 'Status updated successfully!';
        // Refresh orders after update
        $stmt = $pdo->prepare("SELECT o.*, u.firstname AS user_name FROM orders o LEFT JOIN users u ON o.user_id = u.id ORDER BY o.date_created DESC");
        $stmt->execute();
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $message = 'Update failed.';
    }
}

// Delete Order
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $pdo->prepare("DELETE FROM orders WHERE id = ?")->execute([$id]);
    header('Location: orders.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Orders - CosmoGlow</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        .admin-table { width: 100%; border-collapse: collapse; }
        .admin-table th, .admin-table td { padding: 14px; text-align: left; border-bottom: 1px solid #eee; }
        .admin-table th { background: #f8f1f4; color: var(--baby-pink-700); }
        .status { padding: 8px 12px; border-radius: 6px; border: 1px solid #ddd; }
    </style>
</head>
<body class="admin-page">
    <div class="admin-container">
        <header class="admin-header">
            <h1>Manage Orders</h1>
            <div class="admin-nav">
                <a href="<?php echo ($_SESSION['admin_role'] ?? $_SESSION['role']) == 3 ? 'dashboard.php' : 'limited_dashboard.php'; ?>">Dashboard</a>
                <a href="products.php">Products</a>
                <?php if (($_SESSION['admin_role'] ?? $_SESSION['role']) == 3): ?>
                    <a href="users.php">Users</a>
                <?php endif; ?>
                <a href="orders.php" class="active">Orders</a>
                <a href="../logout.php">Logout</a>
            </div>
        </header>

        <?php if ($message): ?>
            <div class="success" style="padding:15px; background:#e8f5e9; color:#2e7d32; border-radius:8px; margin:20px 0;">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <table class="admin-table">
            <thead>
                <tr>
                    <th>Ref Code</th>
                    <th>User</th>
                    <th>Total (Rs.)</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($orders)): ?>
                    <tr>
                        <td colspan="6" style="text-align:center; padding:60px; color:#999;">
                            No orders placed yet.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($order['ref_code']); ?></strong></td>
                            <td><?php echo htmlspecialchars($order['user_name'] ?? 'Guest'); ?></td>
                            <td>Rs. <?php echo number_format($order['total_amount'], 2); ?></td>
                            <td>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                    <select name="status" onchange="this.form.submit()" class="status">
                                        <option value="pending"  <?php echo $order['status'] == 1 ? 'selected' : ''; ?>>Pending</option>
                                        <option value="shipped"  <?php echo $order['status'] == 2 ? 'selected' : ''; ?>>Shipped</option>
                                        <option value="delivered"<?php echo $order['status'] == 3 ? 'selected' : ''; ?>>Delivered</option>
                                        <option value="cancelled"<?php echo $order['status'] == 0 ? 'selected' : ''; ?>>Cancelled</option>
                                    </select>
                                    <input type="hidden" name="update_status" value="1">
                                </form>
                            </td>
                            <td><?php echo date('M j, Y', strtotime($order['date_created'])); ?></td>
                            <td>
                                <div class="admin-actions">
                                    <a href="view_order.php?id=<?php echo $order['id']; ?>" class="btn-admin btn-edit">View</a>
                                    <a href="?delete=<?php echo $order['id']; ?>" onclick="return confirm('Delete this order?')" class="btn-admin btn-delete">Delete</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>
</html>