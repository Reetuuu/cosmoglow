<?php

include '../config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] < 2) {
    header('Location: ../index.php');
    exit;
}

$is_super = $_SESSION['role'] == 3;
$error = $success = '';

// Add new brand
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add'])) {
    $name = trim($_POST['name']);
    if (empty($name)) {
        $error = "Brand name required.";
    } else {
        $check = $pdo->prepare("SELECT id FROM brands WHERE name = ?");
        $check->execute([$name]);
        if ($check->rowCount() > 0) {
            $error = "Brand already exists.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO brands (name) VALUES (?)");
            if ($stmt->execute([$name])) {
                $success = "Brand added!";
            } else {
                $error = "Failed to add.";
            }
        }
    }
}

// Edit brand
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit'])) {
    $id   = (int)$_POST['id'];
    $name = trim($_POST['name']);
    if (empty($name)) {
        $error = "Name required.";
    } else {
        $stmt = $pdo->prepare("UPDATE brands SET name = ? WHERE id = ?");
        if ($stmt->execute([$name, $id])) {
            $success = "Brand updated!";
        } else {
            $error = "Failed to update.";
        }
    }
}

// Delete brand (superadmin only)
if ($is_super && isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $check = $pdo->prepare("SELECT COUNT(*) FROM products WHERE brand_id = ?");
    $check->execute([$id]);
    if ($check->fetchColumn() > 0) {
        $error = "Cannot delete — products are using this brand.";
    } else {
        $stmt = $pdo->prepare("DELETE FROM brands WHERE id = ?");
        if ($stmt->execute([$id])) {
            $success = "Brand deleted!";
        } else {
            $error = "Failed to delete.";
        }
    }
}

// Fetch all brands
$brands = $pdo->query("SELECT id, name FROM brands ORDER BY name")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Brands - CosmoGlow Admin</title>
  <link rel="stylesheet" href="../style.css">
  <style>
    .container { max-width: 900px; margin: 40px auto; padding: 20px; background: white; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
    h1, h2 { color: #333; }
    .form-group { margin-bottom: 20px; }
    .form-group label { display: block; margin-bottom: 8px; font-weight: bold; }
    .form-group input { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; }
    .btn { padding: 12px 24px; background: #f05088; color: white; border: none; border-radius: 8px; cursor: pointer; }
    table { width: 100%; border-collapse: collapse; margin-top: 30px; }
    th, td { padding: 12px; text-align: left; border-bottom: 1px solid #eee; }
    th { background: #f05088; color: white; }
    .actions a { margin-right: 12px; color: #1976d2; text-decoration: none; }
    .delete { color: #d32f2f; }
  </style>
</head>
<body>
  <div class="container">
    <h1>Manage Brands</h1>

    <?php if ($error): ?><p style="color:red;"><?php echo $error; ?></p><?php endif; ?>
    <?php if ($success): ?><p style="color:green;"><?php echo $success; ?></p><?php endif; ?>

    <h2>Add New Brand</h2>
    <form method="POST">
      <div class="form-group">
        <label>Brand Name</label>
        <input type="text" name="name" required>
      </div>
      <button type="submit" name="add" class="btn">Add Brand</button>
    </form>

    <h2>Existing Brands</h2>
    <?php if (empty($brands)): ?>
      <p>No brands yet.</p>
    <?php else: ?>
      <table>
        <tr>
          <th>Name</th>
          <th>Actions</th>
        </tr>
        <?php foreach ($brands as $b): ?>
          <tr>
            <td><?php echo htmlspecialchars($b['name']); ?></td>
            <td class="actions">
              <a href="#" onclick="editBrand(<?php echo $b['id']; ?>, '<?php echo addslashes($b['name']); ?>')">Edit</a>
              <?php if ($is_super): ?>
                <a href="?delete=<?php echo $b['id']; ?>" class="delete" onclick="return confirm('Delete brand?')">Delete</a>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </table>
    <?php endif; ?>

    <a href="dashboard.php" style="display:block; margin-top:30px; text-align:center;">← Back to Dashboard</a>
  </div>

  <script>
    function editBrand(id, name) {
      let newName = prompt("Edit brand:", name);
      if (newName && newName !== name) {
        let form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `<input type="hidden" name="edit" value="1"><input type="hidden" name="id" value="${id}"><input type="hidden" name="name" value="${newName}">`;
        document.body.appendChild(form);
        form.submit();
      }
    }
  </script>
</body>
</html>