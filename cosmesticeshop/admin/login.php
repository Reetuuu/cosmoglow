<?php
session_start();
include '../config.php';
$error = '';

// If already admin logged in, redirect to dashboard
if (isset($_SESSION['admin_id'])) {
  $dashboard = ($_SESSION['admin_role'] == 3) ? 'dashboard.php' : 'limited_dashboard.php';
  header("Location: $dashboard");
  exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
  $email = trim($_POST['email']);
  $password = $_POST['password'];

  if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $error = 'Valid email required';
  } else {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password']) && $user['role'] >= 2) {  // >=2 for admins
      $_SESSION['admin_id'] = $user['id'];
      $_SESSION['admin_name'] = $user['firstname'];
      $_SESSION['admin_role'] = (int)$user['role'];  // INT role
      $dashboard = ($user['role'] == 3) ? 'dashboard.php' : 'limited_dashboard.php';
      header("Location: $dashboard");
      exit;
    } else {
      $error = 'Invalid admin credentials';
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Login - CosmoGlow</title>
  <link rel="stylesheet" href="../style.css">
</head>
<body class="auth-page">
  <div class="auth-box">
    <h2>Admin Login</h2>
    <p>Access the control panel</p>
    <?php if ($error): ?><div class="error"><?php echo $error; ?></div><?php endif; ?>
    <form method="POST">
      <div class="form-group">
        <label>Email</label>
        <input type="email" name="email" placeholder="admin@cosmGlow.com" required>
      </div>
      <div class="form-group">
        <label>Password</label>
        <input type="password" name="password" placeholder="••••••" required>
      </div>
      <button type="submit" class="btn-full">Login</button>
    </form>
  </div>
</body>
</html>