<?php
include '../config.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 3) {
  header('Location: ../login.php');
  exit;
}

$message = '';

// Add Brand
if (isset($_POST['add_brand'])) {
  $name = trim($_POST['name']);
  if (!empty($name)) {
    $stmt = $pdo->prepare("INSERT INTO brands (name, status) VALUES (?, 1)");
    if ($stmt->execute([$name])) {
      $message = '<div class="success">Brand added successfully!</div>';
    } else {
      $message = '<div class="error">Failed to add brand.</div>';
    }
  }
}

// Delete Brand
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
  $id = (int)$_GET['delete'];
  $pdo->prepare("DELETE FROM brands WHERE id = ?")->execute([$id]);
  header('Location: brands.php');
  exit;
}

// Fetch brands
$brands = $pdo->query("SELECT * FROM brands ORDER BY name")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <title>Manage Brands - CosmoGlow Admin</title>
  <link rel="stylesheet" href="../style.css">
</head>
<body>
  <div class="admin-container">
    <h1>Manage Brands</h1>
    <?php echo $message; ?>

    <!-- Add Form -->
    <form method="POST" style="margin-bottom: 40px;">
      <input type="text" name="name" placeholder="Brand Name" required style="padding: 12px; width: 300px;">
      <button type="submit" name="add_brand" class="btn" style="padding: 12px 24px;">Add Brand</button>
    </form>

    <!-- List -->
    <table style="width: 100%; border-collapse: collapse;">
      <tr style="background: #f0f0f0;">
        <th style="padding: 12px; text-align: left;">ID</th>
        <th style="padding: 12px; text-align: left;">Name</th>
        <th style="padding: 12px; text-align: left;">Actions</th>
      </tr>
      <?php foreach ($brands as $brand): ?>
        <tr>
          <td style="padding: 12px; border-bottom: 1px solid #ddd;"><?php echo $brand['id']; ?></td>
          <td style="padding: 12px; border-bottom: 1px solid #ddd;"><?php echo htmlspecialchars($brand['name']); ?></td>
          <td style="padding: 12px; border-bottom: 1px solid #ddd;">
            <a href="?delete=<?php echo $brand['id']; ?>" onclick="return confirm('Delete this brand?')" style="color: red;">Delete</a>
          </td>
        </tr>
      <?php endforeach; ?>
    </table>

    <a href="dashboard.php" style="display: inline-block; margin-top: 20px; color: var(--baby-pink-500);">Back to Dashboard</a>
  </div>
</body>
</html>