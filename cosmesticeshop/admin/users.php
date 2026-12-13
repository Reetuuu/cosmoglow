<?php
include '../config.php';
if (!isset($_SESSION['admin_id']) && ! (isset($_SESSION['user_id']) && $_SESSION['role'] == 3)) {  // Super only
  header('Location: login.php');
  exit;
}

$message = '';

// Add User
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_user'])) {
  $firstname = trim($_POST['firstname']);
  $email = trim($_POST['email']);
  $password = $_POST['password'];
  $role = (int)$_POST['role'];

  if (!empty($firstname) && filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($password) >= 6) {
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (firstname, email, password, role, date_created) VALUES (?, ?, ?, ?, NOW())");
    if ($stmt->execute([$firstname, $email, $hash, $role])) {
      $message = 'User added!';
    } else {
      $message = 'Add failed (email exists?).';
    }
  } else {
    $message = 'Invalid input.';
  }
}

// Delete User
if (isset($_GET['delete']) && is_numeric($_GET['delete']) && $_GET['delete'] != $_SESSION['admin_id']) {
  $id = (int)$_GET['delete'];
  $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
  header('Location: users.php');
  exit;
}

// Fetch users
$users = $pdo->query("SELECT * FROM users ORDER BY date_created DESC")->fetchAll();
?>

<!DOCTYPE html>
<html>
<head>
  <title>Users - CosmoGlow Admin</title>
  <link rel="stylesheet" href="../style.css">
</head>
<body class="admin-page">
  <div class="admin-container">
    <header class="admin-header">
      <h1>Manage Users</h1>
      <div class="admin-nav">
        <a href="dashboard.php">Dashboard</a>
        <a href="products.php">Products</a>
        <a href="users.php" class="active">Users</a>
        <a href="orders.php">Orders</a>
        <a href="../logout.php">Logout</a>
      </div>
    </header>

    <?php if ($message): ?><div class="success"><?php echo $message; ?></div><?php endif; ?>

    <!-- Add Form -->
    <div class="admin-form">
      <h2>Add New User</h2>
      <form method="POST">
        <div class="form-group">
          <label>Full Name</label>
          <input type="text" name="firstname" required>
        </div>
        <div class="form-group">
          <label>Email</label>
          <input type="email" name="email" required>
        </div>
        <div class="form-group">
          <label>Password</label>
          <input type="password" name="password" required minlength="6">
        </div>
        <div class="form-group">
          <label>Role</label>
          <select name="role" required>
            <option value="1">Buyer/User</option>
            <option value="2">Editor Admin</option>
            <option value="3">Super Admin</option>
          </select>
        </div>
        <button type="submit" name="add_user" class="btn btn-full">Add User</button>
      </form>
    </div>

    <!-- Users Table -->
    <table class="admin-table">
      <thead>
        <tr>
          <th>ID</th>
          <th>Name</th>
          <th>Email</th>
          <th>Role</th>
          <th>Date Created</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($users as $user): ?>
          <tr>
            <td><?php echo $user['id']; ?></td>
            <td><?php echo htmlspecialchars($user['firstname']); ?></td>
            <td><?php echo htmlspecialchars($user['email']); ?></td>
            <td>
              <?php 
                $role_label = $user['role'] == 1 ? 'Buyer' : ($user['role'] == 2 ? 'Editor Admin' : 'Super Admin');
                $role_color = $user['role'] == 1 ? 'var(--gray-400)' : ($user['role'] == 2 ? '#10b981' : 'var(--baby-pink-600)');
              ?>
              <span style="color: <?php echo $role_color; ?>; font-weight: bold;"><?php echo $role_label; ?></span>
            </td>
            <td><?php echo date('M j, Y', strtotime($user['date_created'])); ?></td>
            <td>
              <div class="admin-actions">
                <a href="edit_user.php?id=<?php echo $user['id']; ?>" class="btn-admin btn-edit">Edit</a>
                <?php if ($user['id'] != $_SESSION['admin_id']): ?>
                  <a href="?delete=<?php echo $user['id']; ?>" onclick="return confirm('Delete?')" class="btn-admin btn-delete">Delete</a>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</body>
</html>