<?php

include 'config.php'; 
$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
  $email = trim($_POST['email']);
  $password = $_POST['password'];

  if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $error = 'Valid email is required';
  } else {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
  $_SESSION['user_id'] = $user['id'];
  $_SESSION['full_name'] = $user['firstname'];
  $_SESSION['role'] = (int)$user['role'];  // INT role
  if ($user['role'] >= 2) {  // Admin or superadmin
    $_SESSION['admin_id'] = $user['id'];
    $_SESSION['admin_name'] = $user['firstname'];
    $_SESSION['admin_role'] = $user['role'];
  }
  header('Location: index.php');
  exit;

    } else {
      $error = 'Invalid email or password';
    }
  }
}
?>
<!DOCTYPE html>
<html>
<head>
  <title>Login - CosmoGlow</title>
  <link rel="stylesheet" href="style.css">
</head>
<body class="auth-page">
  <div class="auth-box">
    <h2>Welcome Back</h2>
    <p>Sign in to your account</p>
    <?php if ($error): ?><div class="error"><?php echo $error; ?></div><?php endif; ?>
    <form method="POST">
      <div class="form-group">
        <label>Email Address</label>
        <div style="position:relative;">
          <input type="email" name="email" placeholder="you@example.com" required>
          <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
        </div>
      </div>
      <div class="form-group">
 <div class="form-group">
                <label>Password</label>
                <div style="position:relative;">
                    <input type="password" name="password" id="password" placeholder="••••••" required>
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v2h8z"/></svg>
                    <span class="toggle-pw" onclick="togglePassword('password')">👁</span>
                </div>
</div>
      </div>
      <button type="submit" class="btn-full">Sign In</button>
    </form>
    <p style="text-align:center;margin-top:32px;">Don't have an account? <a href="register.php" style="color:var(--baby-pink-600);">Sign up</a></p>
  </div>
  <script src="script.js" defer></script>
</body>
</html>