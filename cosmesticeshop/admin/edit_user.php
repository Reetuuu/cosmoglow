<?php
include '../config.php';
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
  header('Location: users.php');
  exit;
}

$user_id = (int)$_GET['id'];
if (!isset($_SESSION['admin_id']) && ! (isset($_SESSION['user_id']) && $_SESSION['role'] == 3)) {  // Super only
  header('Location: login.php');
  exit;
}

$message = '';

// Fetch user
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();
if (!$user) {
  header('Location: users.php');
  exit;
}
// Update User
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_user'])) {
  $firstname = trim($_POST['firstname']);
  $email = trim($_POST['email']);
  $mobile = trim($_POST['mobile'] ?? '');
  $role = (int)$_POST['role'];

  if (!empty($firstname) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
    // Check email uniqueness (exclude self)
    $checkStmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
    $checkStmt->execute([$email, $user_id]);
    if ($checkStmt->rowCount() == 0) {
      $stmt = $pdo->prepare("UPDATE users SET firstname = ?, email = ?, mobile = ?, role = ? WHERE id = ?");  // 4 SET + 1 WHERE = 5 ?
      if ($stmt->execute([$firstname, $email, $mobile, $role, $user_id])) {  // 5 values match
        $message = 'User updated successfully!';
        // Refresh user data
        header('Location: users.php');
        exit;
      } else {
        $message = 'Update failed.';
      }
    } else {
      $message = 'Email already in use.';
    }
  } else {
    $message = 'Invalid input.';
  }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <title>Edit User - CosmoGlow Admin</title>
  <link rel="stylesheet" href="../style.css">
</head>
<body class="admin-page">
  <div class="admin-container">
    <header class="admin-header">
      <h1>Edit User</h1>
      <div class="admin-nav">
        <a href="dashboard.php">Dashboard</a>
        <a href="products.php">Products</a>
        <a href="users.php">Users</a>
        <a href="orders.php">Orders</a>
        <a href="../logout.php">Logout</a>
      </div>
    </header>

    <?php if ($message): ?><div class="success"><?php echo $message; ?></div><?php endif; ?>

    <div class="admin-form">
      <h2>Edit <?php echo htmlspecialchars($user['firstname']); ?></h2>
      <form method="POST">
        <div class="form-group">
          <label for="firstname">Full Name</label>
          <input type="text" id="firstname" name="firstname" value="<?php echo htmlspecialchars($user['firstname']); ?>" required>
        </div>
        <div class="form-group">
          <label for="email">Email</label>
          <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
        </div>
        <div class="form-group">
          <label for="mobile">Mobile</label>
          <input type="text" id="mobile" name="mobile" value="<?php echo htmlspecialchars($user['mobile'] ?? ''); ?>">
        </div>
        <div class="form-group">
          <label for="role">Role</label>
          <select id="role" name="role" required>
            <option value="1" <?php echo $user['role'] == 1 ? 'selected' : ''; ?>>Buyer/User</option>
            <option value="2" <?php echo $user['role'] == 2 ? 'selected' : ''; ?>>Editor Admin</option>
            <option value="3" <?php echo $user['role'] == 3 ? 'selected' : ''; ?>>Super Admin</option>
          </select>
        </div>
        <button type="submit" name="update_user" class="btn btn-full">Update User</button>
        <a href="users.php" class="btn btn-secondary" style="margin-left: 8px;">Cancel</a>
      </form>
    </div>
  </div>
</body>
</html>