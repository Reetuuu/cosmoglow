<?php
include 'config.php';
if (!isset($_SESSION['user_id'])) {
  header('Location: login.php?redirect=cart.php');
  exit;
}

$is_logged_in = true;
$user_name = $_SESSION['full_name'] ?? 'Guest';




// Fetch cart items & total (for logged-in only)
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT c.*, p.name, p.price FROM cart c LEFT JOIN products p ON c.product_id = p.id WHERE c.user_id = ? AND c.quantity > 0");
$stmt->execute([$user_id]);
$cart_items = $stmt->fetchAll();
$total = 0;
foreach ($cart_items as $item) {
  $total += $item['price'] * $item['quantity'];
};

// Fetch categories for footer (fixes warning)
$categories = $pdo->query("SELECT id, name FROM categories WHERE status = 1 ORDER BY name")->fetchAll();
// Handle Update/Remove
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
  if (isset($_POST['update_cart'])) {
    $item_id = (int)$_POST['item_id'];
    $quantity = (int)$_POST['quantity'];
    if ($quantity > 0) {
      $stmt = $pdo->prepare("UPDATE cart SET quantity = ? WHERE id = ? AND (user_id = ? OR session_id = ?)");
      $stmt->execute([$quantity, $item_id, $user_id, $session_id]);
    } else {
      $stmt = $pdo->prepare("DELETE FROM cart WHERE id = ? AND (user_id = ? OR session_id = ?)");
      $stmt->execute([$item_id, $user_id, $session_id]);
    }
    header('Location: cart.php');
    exit;
  }
}

// Handle Remove (GET)
if (isset($_GET['remove']) && is_numeric($_GET['remove'])) {
  $item_id = (int)$_GET['remove'];
  $stmt = $pdo->prepare("DELETE FROM cart WHERE id = ? AND (user_id = ? OR session_id = ?)");
  $stmt->execute([$item_id, $user_id, $session_id]);
  header('Location: cart.php');
  exit;
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Cart - CosmoGlow</title>
  <link rel="stylesheet" href="style.css">
  <script src="script.js" defer></script>
</head>
<script>
function toggleSearch() {
  const bar = document.getElementById('search-bar');
  bar.style.display = bar.style.display === 'none' ? 'block' : 'none';
}
</script>
<body>
  <header>
    <div class="container header-inner">
      <div class="logo">
        <svg width="36" height="36" fill="none" stroke="#FFB6C1" viewBox="0 0 24 24" stroke-width="2">
          <path d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
        </svg>
        <h1>CosmoGlow</h1>
      </div>
      <nav>
        <ul>
          <li><a href="index.php">Home</a></li>
          <li><a href="shop.php">Trending</a></li>
          <li><a href="shop.php">Products</a></li>
          <li><a href="contact.php">Contact</a></li>
        </ul>
      </nav>
      <div class="header-right">
        <button class="header-icon" aria-label="Search" onclick="openSearch()">
          <svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
            <circle cx="11" cy="11" r="8"/>
            <path d="m21 21-4.35-4.35"/>
          </svg>
        </button>
        <button class="header-icon" aria-label="Cart" onclick="window.location.href='cart.php'">
          <svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
            <circle cx="8" cy="21" r="1"/>
            <circle cx="19" cy="21" r="1"/>
            <path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.54-7.78H5.9"/>
          </svg>
        </button>
        <?php if ($is_logged_in): ?>
          <span class="user-greeting" style="color: var(--gray-700); font-weight: 500; margin-right: 16px;">
            Welcome, <?php echo htmlspecialchars($user_name); ?>!
          </span>
          <a href="account.php" class="sign-in" style="margin-right: 16px;">Account</a>
          <a href="logout.php" class="sign-in">Logout</a>
          <?php if (in_array($_SESSION['role'], [2, 3])): ?>
            <a href="admin/login.php" class="sign-in">Admin Panel</a>
          <?php endif; ?>
        <?php else: ?>
          <a href="login.php" class="sign-in" style="margin-right: 16px;">Sign In</a>
          <a href="register.php" class="sign-up">Sign Up</a>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <section style="padding: 80px 0;">
    <div class="container">
      <h1 style="text-align: center; font-size: 48px; margin-bottom: 32px; color: var(--gray-800);">Your Cart</h1>
      <?php if (empty($cart_items)): ?>
        <div style="text-align: center; padding: 60px; color: var(--gray-500);">
          <p>Your cart is empty. <a href="shop.php" style="color: var(--baby-pink-600);">Continue Shopping</a></p>
        </div>
      <?php else: ?>
        <table class="admin-table" style="margin-bottom: 32px;">  <!-- Reuse admin table style -->
          <thead>
            <tr>
              <th>Product</th>
              <th>Price</th>
              <th>Quantity</th>
              <th>Total</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php $grand_total = 0; foreach ($cart_items as $item): $subtotal = $item['price'] * $item['quantity']; $grand_total += $subtotal; ?>
              <tr>
  <td><?php echo htmlspecialchars($item['name']); ?></td>
  <td>Rs. <?php echo number_format($item['price'], 2); ?></td>
  <td>
    <form method="POST" style="display: inline;">
      <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
      <input type="number" name="quantity" value="<?php echo $item['quantity']; ?>" min="1" style="width: 60px;">
      <button type="submit" name="update_cart" class="btn-admin btn-edit">Update</button>
    </form>
  </td>
  <td>Rs. <?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
  <td>
    <a href="?remove=<?php echo $item['id']; ?>" onclick="return confirm('Remove?')" class="btn-admin btn-delete">Remove</a>
  </td>
</tr>
            <?php endforeach; ?>
            <tr style="background: var(--gray-50); font-weight: bold;">
              <td colspan="3" style="text-align: right; padding: 16px;">Grand Total</td>
              <td style="padding: 16px;">Rs. <?php echo number_format($grand_total, 2); ?></td>
              <td></td>
            </tr>
          </tbody>
        </table>
        <div style="text-align: center; margin-top: 32px;">
          <a href="checkout.php" class="btn" style="background: var(--baby-pink-500); color: white; padding: 16px 32px; border-radius: 8px; text-decoration: none; font-size: 18px;">Proceed to Checkout</a>
        </div>
      <?php endif; ?>
    </div>
  </section>

  <footer>
    <div class="container footer-grid">
      <div>
        <div class="footer-logo">
          <svg width="36" height="36" fill="none" stroke="#FFB6C1" viewBox="0 0 24 24" stroke-width="2">
            <path d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
          </svg>
          <h1>CosmoGlow</h1>
        </div>
        <p class="footer-desc">
          Your destination for luxury beauty products. We bring you the finest selection of skincare, makeup, and fragrances.
        </p>
        <div class="social">
          <a href="#" aria-label="Facebook">
            <svg width="20" height="20" fill="white" viewBox="0 0 24 24">
              <path d="M9 8h-3v4h3v12h5v-12h3.642l.358-4h-4v-1.667c0-.955.192-1.333 1.115-1.333h2.885v-5h-3.808c-3.596 0-5.192 1.583-5.192 4.615v3.385z"/>
            </svg>
          </a>
          <a href="#" aria-label="LinkedIn">
            <svg width="20" height="20" fill="white" viewBox="0 0 24 24">
              <path d="M4.98 3.5c0 1.381-1.11 2.5-2.48 2.5s-2.48-1.119-2.48-2.5c0-1.38 1.11-2.5 2.48-2.5s2.48 1.12 2.48 2.5zm.02 4.5h-5v16h5v-16zm7.982 0h-4.968v16h4.969v-8.399c0-4.67 6.029-5.052 6.029 0v8.399h4.988v-10.131c0-7.88-8.922-7.593-11.018-3.714v-2.155z"/>
            </svg>
          </a>
          <a href="mailto:info@cosmoglow.com.np" aria-label="Email">
            <svg width="20" height="20" fill="none" stroke="white" viewBox="0 0 24 24" stroke-width="2">
              <path d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
            </svg>
          </a>
        </div>
      </div>
      <div class="footer-links">
        <h4>Quick Links</h4>
        <ul>
          <li><a href="index.php">Home</a></li>
          <li><a href="shop.php">Trending Products</a></li>
          <li><a href="shop.php">All Products</a></li>
          <li><a href="contact.php">Contact Us</a></li>
        </ul>
      </div>

      <div class="footer-links">
        <h4>Categories</h4>
        <ul>
          <?php foreach ($categories as $cat): ?>
            <li><a href="shop.php?category=<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></a></li>
          <?php endforeach; ?>
        </ul>
      </div>

      <div class="footer-links">
        <h4>Contact Info</h4>
        <ul>
          <li>
            <svg width="20" height="20" fill="none" stroke="#FFB6C1" viewBox="0 0 24 24" stroke-width="2">
              <path d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
              <path d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
            </svg>
            <span>Banepa, Kavre District<br>Bagmati Province, Nepal</span>
          </li>
          <li>
            <svg width="20" height="20" fill="none" stroke="#FFB6C1" viewBox="0 0 24 24" stroke-width="2">
              <path d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
            </svg>
            <span>+011-661234</span>
          </li>
          <li>
            <svg width="20" height="20" fill="none" stroke="#FFB6C1" viewBox="0 0 24 24" stroke-width="2">
              <path d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
            </svg>
            <span>info@cosmoglow.com.np</span>
          </li>
        </ul>
      </div>
    </div>

    <div class="container" style="text-align:center;padding:40px 0;">
      <p style="color:#666;font-size:14px;">© 2025 CosmoGlow. All rights reserved.</p>
    </div>
  </footer>

  <?php if ($is_logged_in && in_array($_SESSION['role'], [2, 3])): ?>
    <a href="admin/login.php" class="sign-in" style="position: fixed; bottom: 20px; right: 20px; background: var(--baby-pink-600); color: white; padding: 10px 16px; border-radius: 50%; text-decoration: none; box-shadow: 0 4px 12px rgba(240,80,136,0.3);">Admin</a>
  <?php endif; ?>
</body>