<?php
include '../config.php';

if (!isset($_SESSION['admin_id']) && !(isset($_SESSION['user_id']) && $_SESSION['role'] >= 2)) {
  header('Location: login.php');
  exit;
}

$message = '';
$is_super = ($_SESSION['role'] ?? 0) == 3;

// Handle image upload
$uploaded_image = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
  $upload_dir = '../images/';
  if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
  $image_name = time() . '_' . basename($_FILES['image']['name']);
  $image_path = $upload_dir . $image_name;
  if (move_uploaded_file($_FILES['image']['tmp_name'], $image_path)) {
    $uploaded_image = $image_name;
  } else {
    $message = '<span style="color: red;">Image upload failed. Check folder permissions.</span>';
  }
} elseif (isset($_FILES['image']) && $_FILES['image']['error'] != 0) {
  $message = '<span style="color: red;">Upload error: File too large or invalid type.</span>';
}

// Add Product
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_product'])) {
  $name = trim($_POST['name']);
  $product_description = trim($_POST['product_description'] ?? '');
  $brand_id = (int)$_POST['brand_id'];
  $category_id = (int)$_POST['category_id'];
  $price = (float)$_POST['price'];

  if (!empty($name) && $brand_id > 0 && $category_id > 0 && $price > 0) {
    $stmt = $pdo->prepare("INSERT INTO products (name, product_description, brand_id, category_id, price, image_url, status, date_created) VALUES (?, ?, ?, ?, ?, ?, 1, NOW())");
    if ($stmt->execute([$name, $product_description, $brand_id, $category_id, $price, $uploaded_image])) {
      $message = '<span style="color: green;">Product added successfully!</span>';
    } else {
      $message = '<span style="color: red;">Failed to add product.</span>';
    }
  } else {
    $message = '<span style="color: red;">Invalid input. Check details.</span>';
  }
}

// Delete Product
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
  $id = (int)$_GET['delete'];
  $pdo->prepare("DELETE FROM products WHERE id = ?")->execute([$id]);
  header('Location: products.php');
  exit;
}

// ── Search & Filter parameters ────────────────────────────────────────────────
$search      = trim($_GET['search']      ?? '');
$filter_brand    = (int)($_GET['filter_brand']    ?? 0);
$filter_category = (int)($_GET['filter_category'] ?? 0);
$filter_status   = $_GET['filter_status'] ?? '';   // '', '1', '0'
$sort_field  = $_GET['sort'] ?? 'date_created';
$sort_dir    = strtoupper($_GET['dir'] ?? 'DESC') === 'ASC' ? 'ASC' : 'DESC';

// Whitelist sortable columns to prevent SQL injection
$allowed_sorts = ['id', 'name', 'brand_name', 'category_name', 'price', 'status', 'date_created'];
if (!in_array($sort_field, $allowed_sorts)) $sort_field = 'date_created';

// Build dynamic WHERE clause
$where   = [];
$params  = [];

if ($search !== '') {
  $where[]  = "(p.name LIKE ? OR b.name LIKE ?)";
  $params[] = "%$search%";
  $params[] = "%$search%";
}
if ($filter_brand > 0) {
  $where[]  = "p.brand_id = ?";
  $params[] = $filter_brand;
}
if ($filter_category > 0) {
  $where[]  = "p.category_id = ?";
  $params[] = $filter_category;
}
if ($filter_status !== '') {
  $where[]  = "p.status = ?";
  $params[] = (int)$filter_status;
}

$where_sql = count($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Map sort_field aliases to real columns
$sort_col = match($sort_field) {
  'brand_name'    => 'b.name',
  'category_name' => 'c.name',
  default         => "p.$sort_field",
};

$sql = "SELECT p.*, b.name as brand_name, c.name as category_name 
        FROM products p 
        LEFT JOIN brands b ON p.brand_id = b.id 
        LEFT JOIN categories c ON p.category_id = c.id 
        $where_sql
        ORDER BY $sort_col $sort_dir";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Total count (unfiltered) for display
$total_count = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();

// Fetch brands and categories for dropdowns
$brands     = $pdo->query("SELECT id, name FROM brands ORDER BY name")->fetchAll();
$categories = $pdo->query("SELECT id, name FROM categories ORDER BY name")->fetchAll();

// Helper: build sort URL keeping current filters
function sort_url(string $field, string $current_field, string $current_dir, array $get): string {
  $dir = ($current_field === $field && $current_dir === 'ASC') ? 'DESC' : 'ASC';
  $params = array_merge($get, ['sort' => $field, 'dir' => $dir]);
  return '?' . http_build_query($params);
}

function sort_icon(string $field, string $current_field, string $current_dir): string {
  if ($field !== $current_field) return '<span style="opacity:.35;margin-left:4px;">⇅</span>';
  return '<span style="margin-left:4px;">' . ($current_dir === 'ASC' ? '↑' : '↓') . '</span>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Products - CosmoGlow Admin</title>
  <link rel="stylesheet" href="../style.css">
  <style>
    /* ── Base ── */
    .admin-page { background: #f9f2f6; min-height: 100vh; font-family: 'Segoe UI', Arial, sans-serif; }
    .admin-container { max-width: 1150px; margin: 40px auto; padding: 24px; background: white; border-radius: 14px; box-shadow: 0 4px 24px rgba(0,0,0,0.09); }
    h1 { color: #1a1a2e; text-align: center; margin-bottom: 28px; font-size: 26px; }
    h2 { color: #333; font-size: 19px; margin-bottom: 18px; }

    /* ── Message ── */
    .message { padding: 12px 18px; margin-bottom: 20px; border-radius: 8px; text-align: center; font-weight: 600; }

    /* ── Add Product Form ── */
    .admin-form { background: #fff9fc; padding: 28px; border-radius: 12px; border: 1px solid #f8c8de; margin-bottom: 36px; }
    .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
    .form-group { margin-bottom: 0; }
    .form-group.full { grid-column: 1 / -1; }
    .form-group label { display: block; margin-bottom: 7px; font-weight: 600; color: #444; font-size: 14px; }
    .form-group input, .form-group textarea, .form-group select {
      width: 100%; padding: 11px 14px; border: 1.5px solid #e0d0d8; border-radius: 8px;
      font-size: 14px; box-sizing: border-box; transition: border .25s; background: #fff;
    }
    .form-group input:focus, .form-group textarea:focus, .form-group select:focus {
      border-color: #ca5696; outline: none; box-shadow: 0 0 0 3px rgba(233,30,140,.08);
    }
    .form-group textarea { resize: vertical; min-height: 90px; }
    .btn-full { width: 100%; padding: 13px; background: linear-gradient(135deg,#e91e8c,#c2185b);
      color: white; border: none; border-radius: 9px; font-weight: 700;
      cursor: pointer; font-size: 15px; margin-top: 8px; transition: opacity .2s; }
    .btn-full:hover { opacity: .9; }

    /* ── Search & Filter Bar ── */
    .filter-bar {
      display: flex; flex-wrap: wrap; gap: 10px; align-items: center;
      background: #fff9fc; border: 1px solid #f8c8de; border-radius: 12px;
      padding: 14px 18px; margin-bottom: 20px;
    }
    .filter-bar .search-wrap { position: relative; flex: 1 1 200px; }
    .filter-bar .search-wrap span { position: absolute; left: 11px; top: 50%; transform: translateY(-50%); color: #e91e8c; font-size: 15px; pointer-events: none; }
    .filter-bar input[type="text"] {
      width: 100%; padding: 9px 12px 9px 34px; border: 1.5px solid #f0c0d8;
      border-radius: 8px; font-size: 14px; box-sizing: border-box; background: #fff; outline: none;
    }
    .filter-bar input[type="text"]:focus { border-color: #e91e8c; }
    .filter-bar select {
      padding: 9px 14px; border: 1.5px solid #f0c0d8; border-radius: 8px;
      font-size: 14px; background: #fff; color: #333; outline: none; cursor: pointer; min-width: 140px;
    }
    .filter-bar select:focus { border-color: #e91e8c; }
    .btn-filter { padding: 9px 20px; background: linear-gradient(135deg,#e91e8c,#c2185b); color: #fff; border: none; border-radius: 8px; font-weight: 700; font-size: 14px; cursor: pointer; white-space: nowrap; }
    .btn-filter:hover { opacity: .9; }
    .btn-clear { padding: 9px 16px; background: transparent; color: #e91e8c; border: 1.5px solid #f0c0d8; border-radius: 8px; font-weight: 600; font-size: 14px; cursor: pointer; text-decoration: none; white-space: nowrap; }
    .btn-clear:hover { background: #fff0f6; }

    /* ── Results meta ── */
    .results-meta { font-size: 13px; color: #888; margin-bottom: 10px; }
    .results-meta b { color: #e91e8c; }

    /* ── Table ── */
    .table-wrap { overflow-x: auto; border-radius: 10px; border: 1px solid #f0dde8; }
    table { width: 100%; border-collapse: collapse; font-size: 14px; }
    th { background: linear-gradient(90deg,#e91e8c,#c2185b); color: #fff; padding: 13px 14px; text-align: left; font-size: 13px; white-space: nowrap; }
    th a { color: #fff; text-decoration: none; display: inline-flex; align-items: center; }
    th a:hover { opacity: .85; }
    td { padding: 12px 14px; border-bottom: 1px solid #f5e0ec; vertical-align: middle; }
    tr:last-child td { border-bottom: none; }
    tr:nth-child(even) { background: #fff9fc; }
    tr:hover td { background: #fce4f0; transition: background .15s; }

    /* ── Badges ── */
    .badge { display: inline-block; padding: 3px 10px; border-radius: 20px; font-size: 12px; font-weight: 700; }
    .badge-active   { background: #e8f5e9; color: #2e7d32; }
    .badge-inactive { background: #fce4ec; color: #c62828; }

    /* ── Action buttons ── */
    .btn-edit   { background: #1565c0; color: white; padding: 7px 14px; border-radius: 7px; text-decoration: none; font-size: 13px; font-weight: 600; margin-right: 6px; display: inline-block; }
    .btn-delete { background: #c62828; color: white; padding: 7px 14px; border-radius: 7px; text-decoration: none; font-size: 13px; font-weight: 600; display: inline-block; }
    .btn-edit:hover   { background: #0d47a1; }
    .btn-delete:hover { background: #b71c1c; }

    /* ── Empty state ── */
    .empty-row td { text-align: center; padding: 48px; color: #aaa; font-size: 15px; }

    /* ── Table footer ── */
    .table-footer { padding: 11px 16px; background: #fff9fc; border-top: 1px solid #f0dde8; font-size: 13px; color: #aaa; display: flex; justify-content: space-between; border-radius: 0 0 10px 10px; }

    @media (max-width: 700px) {
      .form-grid { grid-template-columns: 1fr; }
      .filter-bar { flex-direction: column; }
      .filter-bar select, .filter-bar .search-wrap { width: 100%; }
    }
  </style>
</head>
<body class="admin-page">
<div class="admin-container">
  <h1>Manage Products</h1>

  <?php if ($message): ?>
    <div class="message" style="background:<?= strpos($message,'success')!==false?'#e8f5e9':'#ffebee' ?>">
      <?= $message ?>
    </div>
  <?php endif; ?>

  <!-- ── Add Product Form ── -->
  <div class="admin-form">
    <h2>➕ Add New Product</h2>
    <form method="POST" enctype="multipart/form-data">
      <div class="form-grid">

        <div class="form-group">
          <label for="name">Product Name</label>
          <input type="text" id="name" name="name" placeholder="e.g. Matte Lipstick" required>
        </div>

        <div class="form-group">
          <label for="brand_id">Brand</label>
          <select id="brand_id" name="brand_id" required>
            <option value="">Select Brand</option>
            <?php foreach ($brands as $b): ?>
              <option value="<?= $b['id'] ?>"><?= htmlspecialchars($b['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="category_id">Category</label>
          <select id="category_id" name="category_id" required>
            <option value="">Select Category</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="price">Price (Rs.)</label>
          <input type="number" id="price" name="price" step="0.01" min="0" placeholder="0.00" required>
        </div>

        <div class="form-group full">
          <label for="product_description">Product Description</label>
          <textarea id="product_description" name="product_description" placeholder="Describe the product..."></textarea>
        </div>

        <div class="form-group full">
          <label for="image">Product Image (JPG/PNG, max 2MB)</label>
          <input type="file" id="image" name="image" accept="image/*">
          <small style="color:#999;display:block;margin-top:6px;">Recommended size: 800×800 px</small>
        </div>

      </div>
      <button type="submit" name="add_product" class="btn-full">Add Product</button>
    </form>
  </div>

  <!-- ── Products List heading ── -->
  <h2>Products List
    <span style="color:#e91e8c;font-weight:500;font-size:15px;">
      (<?= count($products) ?> shown<?= count($products) != $total_count ? " of $total_count total" : " total" ?>)
    </span>
  </h2>

  <!-- ── Search & Filter Bar ── -->
  <form method="GET" action="products.php">
    <div class="filter-bar">

      <!-- Live search -->
      <div class="search-wrap">
        <span>🔍</span>
        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search by name or brand…">
      </div>

      <!-- Brand filter -->
      <select name="filter_brand">
        <option value="0">All Brands</option>
        <?php foreach ($brands as $b): ?>
          <option value="<?= $b['id'] ?>" <?= $filter_brand == $b['id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($b['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>

      <!-- Category filter -->
      <select name="filter_category">
        <option value="0">All Categories</option>
        <?php foreach ($categories as $cat): ?>
          <option value="<?= $cat['id'] ?>" <?= $filter_category == $cat['id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($cat['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>

      <!-- Status filter -->
      <select name="filter_status">
        <option value="" <?= $filter_status==='' ? 'selected' : '' ?>>All Statuses</option>
        <option value="1" <?= $filter_status==='1' ? 'selected' : '' ?>>Active</option>
        <option value="0" <?= $filter_status==='0' ? 'selected' : '' ?>>Inactive</option>
      </select>

      <!-- Keep sort params when filtering -->
      <input type="hidden" name="sort" value="<?= htmlspecialchars($sort_field) ?>">
      <input type="hidden" name="dir"  value="<?= htmlspecialchars($sort_dir) ?>">

      <button type="submit" class="btn-filter">Filter</button>

      <?php if ($search || $filter_brand || $filter_category || $filter_status !== ''): ?>
        <a href="products.php" class="btn-clear">✕ Clear</a>
      <?php endif; ?>
    </div>
  </form>

  <!-- ── Products Table ── -->
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th><a href="<?= sort_url('id',$sort_field,$sort_dir,$_GET) ?>">ID<?= sort_icon('id',$sort_field,$sort_dir) ?></a></th>
          <th>Image</th>
          <th><a href="<?= sort_url('name',$sort_field,$sort_dir,$_GET) ?>">Name<?= sort_icon('name',$sort_field,$sort_dir) ?></a></th>
          <th><a href="<?= sort_url('brand_name',$sort_field,$sort_dir,$_GET) ?>">Brand<?= sort_icon('brand_name',$sort_field,$sort_dir) ?></a></th>
          <th><a href="<?= sort_url('category_name',$sort_field,$sort_dir,$_GET) ?>">Category<?= sort_icon('category_name',$sort_field,$sort_dir) ?></a></th>
          <th><a href="<?= sort_url('price',$sort_field,$sort_dir,$_GET) ?>">Price (Rs.)<?= sort_icon('price',$sort_field,$sort_dir) ?></a></th>
          <th><a href="<?= sort_url('status',$sort_field,$sort_dir,$_GET) ?>">Status<?= sort_icon('status',$sort_field,$sort_dir) ?></a></th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($products)): ?>
          <tr class="empty-row">
            <td colspan="8">😕 No products found. Try adjusting your search or filters.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($products as $product): ?>
            <tr>
              <td style="color:#888;font-weight:600;"><?= $product['id'] ?></td>
              <td>
                <?php if ($product['image_url']): ?>
                  <img src="../images/<?= htmlspecialchars($product['image_url']) ?>" alt=""
                       style="width:56px;height:56px;object-fit:cover;border-radius:9px;border:2px solid #f8c8de;">
                <?php else: ?>
                  <span style="color:#ccc;font-size:12px;">No image</span>
                <?php endif; ?>
              </td>
              <td style="font-weight:600;color:#1a1a2e;"><?= htmlspecialchars($product['name']) ?></td>
              <td style="color:#555;"><?= htmlspecialchars($product['brand_name'] ?? 'N/A') ?></td>
              <td><?= htmlspecialchars($product['category_name'] ?? 'N/A') ?></td>
              <td style="font-weight:700;">Rs. <?= number_format($product['price'], 2) ?></td>
              <td>
                <span class="badge <?= $product['status'] ? 'badge-active' : 'badge-inactive' ?>">
                  <?= $product['status'] ? 'Active' : 'Inactive' ?>
                </span>
              </td>
              <td>
                <a href="edit_product.php?id=<?= $product['id'] ?>" class="btn-edit">Edit</a>
                <a href="?delete=<?= $product['id'] ?>&<?= http_build_query(array_diff_key($_GET, ['delete'=>''])) ?>"
                   onclick="return confirm('Delete this product?')" class="btn-delete">Delete</a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
    <div class="table-footer">
      <span>Showing <b><?= count($products) ?></b> product<?= count($products) != 1 ? 's' : '' ?></span>
      <span>Sorted by <b><?= htmlspecialchars($sort_field) ?></b> (<?= $sort_dir ?>)</span>
    </div>
  </div>

</div>
</body>
</html>