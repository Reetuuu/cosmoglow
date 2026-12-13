<?php
include '../config.php';
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
  header('Location: products.php');
  exit;
}

$product_id = (int)$_GET['id'];
if (!isset($_SESSION['admin_id']) && ! (isset($_SESSION['user_id']) && $_SESSION['role'] >= 2)) {
  header('Location: login.php');
  exit;
}

$message = '';

// Fetch product
$stmt = $pdo->prepare("SELECT p.*, b.name as brand_name, c.name as category_name FROM products p LEFT JOIN brands b ON p.brand_id = b.id LEFT JOIN categories c ON p.category_id = c.id WHERE p.id = ?");
$stmt->execute([$product_id]);
$product = $stmt->fetch();
if (!$product) {
  header('Location: products.php');
  exit;
}

// Handle image upload
$uploaded_image = $product['image_url'];  // Keep existing if no new upload
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
  $upload_dir = '../images/';
  if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
  }
  $image_name = time() . '_' . basename($_FILES['image']['name']);
  $image_path = $upload_dir . $image_name;
  if (move_uploaded_file($_FILES['image']['tmp_name'], $image_path)) {
    $uploaded_image = $image_name;  // Update to new
    // Delete old image if exists
    if ($product['image_url'] && file_exists('../images/' . $product['image_url'])) {
      unlink('../images/' . $product['image_url']);
    }
  } else {
    $message = 'Image upload failed.';
  }
}

// Update Product
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_product'])) {
  $name = trim($_POST['name']);
  $brand_id = (int)$_POST['brand_id'];
  $category_id = (int)$_POST['category_id'];
  $description = trim($_POST['product_description'] ?? '');
  $price = (float)$_POST['price'];

  if (!empty($name) && $brand_id > 0 && $category_id > 0 && $price > 0) {
    $stmt = $pdo->prepare("UPDATE products SET name = ?, brand_id = ?, category_id = ?, product_description = ?, price = ?, image_url = ? WHERE id = ?");
    if ($stmt->execute([$name, $brand_id, $category_id, $product_description, $price, $uploaded_image, $product_id])) {
      $message = 'Product updated successfully!';
      // Refresh product data
      header('Location: products.php');
      exit;
    } else {
      $message = 'Update failed.';
    }
  } else {
    $message = 'Invalid input.';
  }
}

// Fetch brands/categories
$brands = $pdo->query("SELECT id, name FROM brands WHERE status=1 ORDER BY name")->fetchAll();
$categories = $pdo->query("SELECT id, name FROM categories WHERE status=1 ORDER BY name")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <title>Edit Product - CosmoGlow Admin</title>
  <link rel="stylesheet" href="../style.css">
</head>
<body class="admin-page">
  <div class="admin-container">
    <header class="admin-header">
      <h1>Edit Product</h1>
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

    <?php if ($message): ?><div class="success"><?php echo $message; ?></div><?php endif; ?>

    <div class="admin-form">
      <h2>Edit <?php echo htmlspecialchars($product['name']); ?></h2>
      <form method="POST" enctype="multipart/form-data">
        <div class="form-group">
          <label for="name">Name</label>
          <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($product['name']); ?>" required>
        </div>
        <div class="form-group">
          <label for="brand_id">Brand</label>
          <select id="brand_id" name="brand_id" required>
            <option value="">Select Brand</option>
            <?php foreach ($brands as $brand): ?>
              <option value="<?php echo $brand['id']; ?>" <?php echo $product['brand_id'] == $brand['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($brand['name']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label for="category_id">Category</label>
          <select id="category_id" name="category_id" required>
            <option value="">Select Category</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?php echo $cat['id']; ?>" <?php echo $product['category_id'] == $cat['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($cat['name']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label for="description">Description</label>
          <textarea id="description" name="description" rows="4"><?php echo htmlspecialchars($product['description'] ?? ''); ?></textarea>
        </div>
        <div class="form-group">
          <label for="price">Price (Rs.)</label>
          <input type="number" id="price" name="price" step="0.01" min="0" value="<?php echo $product['price']; ?>" required>
        </div>
        <div class="form-group">
          <label for="image">Update Image (optional)</label>
          <input type="file" id="image" name="image" accept="image/*">
          <small style="color: var(--gray-500);">Current: <?php echo htmlspecialchars($product['image_url'] ?? 'No image'); ?></small>
        </div>
        <button type="submit" name="update_product" class="btn btn-full">Update Product</button>
        <a href="products.php" class="btn btn-secondary" style="margin-left: 8px;">Cancel</a>
      </form>
    </div>
  </div>
</body>
</html>