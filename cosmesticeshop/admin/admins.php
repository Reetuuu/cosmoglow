<?php

include '../config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 3) {
    header('Location: ../index.php');
    exit;
}

$error = $success = '';

// Create new admin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create'])) {
    $firstname = trim($_POST['firstname']);
    $email     = trim($_POST['email']);
    $password  = $_POST['password'];
    $role      = (int)$_POST['role']; // 2 or 3

    if (empty($firstname) || empty($email) || empty($password)) {
        $error = "All fields required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email.";
    } elseif ($role !== 2 && $role !== 3) {
        $error = "Invalid role.";
    } else {
        $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $check->execute([$email]);
        if ($check->rowCount() > 0) {
            $error = "Email already exists.";
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (firstname, email, password, role, date_created) 
                                   VALUES (?, ?, ?, ?, NOW())");
            if ($stmt->execute([$firstname, $email, $hashed, $role])) {
                $success = "New " . ($role == 3 ? 'Super Admin' : 'Admin') . " created!";
            } else {
                $error = "Failed to create.";
            }
        }
    }
}

// Fetch all admins
$admins = $pdo->query("SELECT id, firstname, email, role, date_created 
                       FROM users 
                       WHERE role IN (2, 3) 
                       ORDER BY role DESC, date_created DESC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Admins - CosmoGlow Admin</title>
  <link rel="stylesheet" href="../style.css">
  <style>
    body { font-family: Arial, sans-serif; background: #f9f9f9; }
    .container { max-width: 900px; margin: 40px auto; padding: 20px; background: white; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
    h1, h2 { color: #333; }
    .form-group { margin-bottom: 20px; }
    .form-group label { display: block; margin-bottom: 8px; font-weight: bold; }
    .form-group input, .form-group select { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 16px; }
    .btn { padding: 12px 24px; background: #f05088; color: white; border: none; border-radius: 8px; cursor: pointer; font-weight: bold; }
    .btn:hover { background: #d63b7a; }
    table { width: 100%; border-collapse: collapse; margin-top: 30px; }
    th, td { padding: 12px; text-align: left; border-bottom: 1px solid #eee; }
    th { background: #f05088; color: white; }
    .super { color: #d32f2f; font-weight: bold; }
    .admin { color: #1976d2; font-weight: bold; }
    .msg-success { color: green; margin: 10px 0; }
    .msg-error { color: red; margin: 10px 0; }
  </style>
</head>
<body>
  <div class="container">
    <h1>Manage Admins</h1>

    <?php if ($error): ?><div class="msg-error"><?php echo $error; ?></div><?php endif; ?>
    <?php if ($success): ?><div class="msg-success"><?php echo $success; ?></div><?php endif; ?>

    <h2>Create New Admin</h2>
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
          <option value="2">Regular Admin</option>
          <option value="3">Super Admin</option>
        </select>
      </div>
      <button type="submit" name="create" class="btn">Create Admin</button>
    </form>

    <h2>Existing Admins</h2>
    <table>
      <tr>
        <th>Name</th>
        <th>Email</th>
        <th>Role</th>
        <th>Created</th>
      </tr>
      <?php foreach ($admins as $a): ?>
        <tr>
          <td><?php echo htmlspecialchars($a['firstname']); ?></td>
          <td><?php echo htmlspecialchars($a['email']); ?></td>
          <td class="<?php echo $a['role'] == 3 ? 'super' : 'admin'; ?>">
            <?php echo $a['role'] == 3 ? 'Super Admin' : 'Regular Admin'; ?>
          </td>
          <td><?php echo date('d M Y', strtotime($a['date_created'])); ?></td>
        </tr>
      <?php endforeach; ?>
    </table>

    <a href="dashboard.php" style="display:block; margin-top:30px; text-align:center; color:#f05088;">← Back to Dashboard</a>
  </div>
</body>
</html>