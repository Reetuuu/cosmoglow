<?php
include 'config.php';  // PDO connection
$is_logged_in = isset($_SESSION['user_id']);
$user_name = $is_logged_in ? $_SESSION['full_name'] : 'Guest';



// Min-Heap Class (DSA - Priority Queue for Top-K Trending)

class MinHeap {
    private $heap = [];

    public function insert($item, $score) {
        $this->heap[] = ['item' => $item, 'score' => $score];
        $this->bubbleUp(count($this->heap) - 1);
    }

    public function extractMin() {
        if (empty($this->heap)) return null;
        $min = $this->heap[0];
        $last = array_pop($this->heap);
        if (!empty($this->heap)) {
            $this->heap[0] = $last;
            $this->bubbleDown(0);
        }
        return $min['item'];
    }

    public function getMin() {
        return !empty($this->heap) ? $this->heap[0] : null;
    }

    public function size() {
        return count($this->heap);
    }

    private function bubbleUp($index) {
        $parent = (int)(($index - 1) / 2);
        if ($parent >= 0 && $this->heap[$index]['score'] < $this->heap[$parent]['score']) {
            [$this->heap[$index], $this->heap[$parent]] = [$this->heap[$parent], $this->heap[$index]];
            $this->bubbleUp($parent);
        }
    }

    private function bubbleDown($index) {
        $smallest = $index;
        $left = 2 * $index + 1;
        $right = 2 * $index + 2;

        if ($left < count($this->heap) && $this->heap[$left]['score'] < $this->heap[$smallest]['score']) {
            $smallest = $left;
        }
        if ($right < count($this->heap) && $this->heap[$right]['score'] < $this->heap[$smallest]['score']) {
            $smallest = $right;
        }

        if ($smallest !== $index) {
            [$this->heap[$index], $this->heap[$smallest]] = [$this->heap[$smallest], $this->heap[$index]];
            $this->bubbleDown($smallest);
        }
    }

    // Get top K in descending order
    public function getTopK() {
        $result = [];
        $temp = $this->heap;
        usort($temp, function($a, $b) { return $b['score'] <=> $a['score']; });
        foreach ($temp as $entry) {
            $result[] = $entry['item'];
        }
        return $result;
    }
}

// ========================
// Fetch ALL active products once (only for Min-Heap trending)
// ========================
$all_stmt = $pdo->query("SELECT p.*, p.image_url, b.name as brand_name, c.name as category_name 
                         FROM products p 
                         LEFT JOIN brands b ON p.brand_id = b.id 
                         LEFT JOIN categories c ON p.category_id = c.id 
                         WHERE p.status = 1");
$all_products = $all_stmt->fetchAll();

// ========================
// Trending Section: Min-Heap Top-4 (DSA-driven)
// ========================
$heap = new MinHeap();
$k = 4; // Top 4 trending

foreach ($all_products as $product) {
$score = ($product['views'] * 0.2) +
             ($product['purchases'] * 0.5) +
             (($product['reviews_count'] > 0 ? $product['total_rating'] * $product['reviews_count'] / 5 : 0) * 0.2) +
             ($product['total_rating'] * 0.1); // Weighted good reviews (rating * count / max)

    if ($heap->size() < $k) {
        $heap->insert($product, $score);
    } elseif ($score > $heap->getMin()['score']) {
        $heap->extractMin();
        $heap->insert($product, $score);
    }
}

$trending_products = $heap->getTopK();
// Fetch products (with image_url)
$query = "SELECT p.*, p.image_url, b.name as brand_name, c.name as category_name FROM products p 
          LEFT JOIN brands b ON p.brand_id = b.id 
          LEFT JOIN categories c ON p.category_id = c.id 
          WHERE p.status = 1";
$params = [];
if ($current_category > 0) {
  $query .= " AND p.category_id = ?";
  $params[] = $current_category;
}
$query .= " ORDER BY popularity_score DESC LIMIT 20";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$products = $stmt->fetchAll();



// Fetch all categories 
$categories = $pdo->query("SELECT id, name FROM categories WHERE status = 1 ORDER BY name")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>CosmoGlow - Premium Beauty</title>
  <link rel="stylesheet" href="style.css">

  <script src="script.js" defer></script>
  <script src="back-nav.js" defer></script>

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

          <li><a href="shop_trending.php">Trending</a></li>  <!-- MinHeap Top 4 algo -->

    <li><a href="shop.php">Products</a></li>
    
  </ul>
</nav>
     <div class="header-right">
  <button class="header-icon" aria-label="Search" onclick="toggleSearch()">
  <svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
    <circle cx="11" cy="11" r="8"/>
    <path d="m21 21-4.35-4.35"/>
  </svg>
</button>
<!-- Add search bar below nav  -->
<div id="search-bar" class="search-bar" style="display: none; margin: 16px 0; position: relative;">
  <form method="GET" action="shop.php" style="display: flex; gap: 8px;">
    <input type="search" name="search" placeholder="Search products..." style="flex: 1; padding: 12px; border: 1px solid var(--gray-200); border-radius: 8px; font-size: 16px;" required>
    <button type="submit" style="background: var(--baby-pink-500); color: white; padding: 12px 16px; border: none; border-radius: 8px; cursor: pointer;">Search</button>
  </form>
</div>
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
    <?php if (in_array($_SESSION['role'], [2, 3])): ?>  <!-- Only for admins (role 2 or 3) -->
      <a href="admin/login.php" class="sign-in">Admin Panel</a>
    <?php endif; ?>
  <?php else: ?>
    <a href="login.php" class="sign-in" style="margin-right: 16px;">Sign In</a>
    <a href="register.php" class="sign-up">Sign Up</a>
  <?php endif; ?>
</div>
    </div>
  </header>
  <main style="flex: 1;">
 <!-- Hero Slider -->
  <div class="hero">
    <div class="slide active">
      <img src="https://images.pexels.com/photos/3785147/pexels-photo-3785147.jpeg" alt="Skincare">
      <div class="overlay"></div>
      <div class="hero-content">
        <h2>Discover Your Natural Glow</h2>
        <p>Premium Skincare that transforms</p>
        <a href="shop.php?category=5" class="hero-btn">Shop Skincare</a>  <!-- Assume ID 5 = Skincare -->
      </div>
    </div>
    <div class="slide">
      <img src="https://images.pexels.com/photos/2113855/pexels-photo-2113855.jpeg" alt="Makeup">
      <div class="overlay"></div>
      <div class="hero-content">
        <h2>Luxury Makeup Collection</h2>
        <p>Express your unique beauty</p>
        <a href="shop.php?category=4" class="hero-btn">Explore Makeup</a>  <!-- ID 4 = Makeup -->
      </div>
    </div>
    <div class="slide">
      <img src="https://images.pexels.com/photos/1961795/pexels-photo-1961795.jpeg" alt="Fragrances">
      <div class="overlay"></div>
      <div class="hero-content">
        <h2>Captivating Fragrances</h2>
        <p>Leave a lasting impression</p>
        <a href="shop.php?category=1" class="hero-btn">Shop Perfumes</a>  <!-- ID 1 = Fragrance -->
      </div>
    </div>
    <button class="arrow left">&lt;</button>
    <button class="arrow right">&gt;</button>
  </div>
</main>

  
 <!-- Trending Section (Dynamic Top 4 by Popularity) -->
<section class="trending-section" style="padding: 80px 0; background: #fff;">
  <div class="container" style="text-align: center;">
    <div style="display: inline-flex; align-items: center; gap: 12px; background: rgba(240,80,136,0.1); padding: 12px 24px; border-radius: 9999px; color: #f05088; font-weight: 600; margin-bottom: 32px;">
      <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
      </svg>
      Trending Now
    </div>
    <h2 style="font-size: 56px; font-weight: bold; color: #1F2937; margin-bottom: 24px;">Most Popular Products</h2>
    <p style="color: #6B7280; font-size: 18px; max-width: 800px; margin: 0 auto 60px;">
      Discover what everyone loves. Our trending collection features the most viewed and highest-rated beauty essentials.
    </p>
    <div class="product-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 24px; max-width: 1200px; margin: 0 auto;">  <!-- Added grid styles for alignment -->
      <?php foreach ($trending_products as $product): ?>
        <div class="product-card" style="background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.1); max-width: 280px; height: 480px; display: flex; flex-direction: column;">  <!-- Increased height to 480px for full button space -->
          <div class="product-img" style="flex-shrink: 0;">
            <?php $image_src = !empty($product['image_url']) ? 'images/' . htmlspecialchars($product['image_url']) : 'images/placeholder.jpg'; ?>
            <img src="<?php echo $image_src; ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" style="width: 100%; height: 280px; object-fit: cover; border-radius: 8px 8px 0 0;" onerror="this.src='images/placeholder.jpg';">
            <?php if (isset($product['original_price']) && $product['original_price'] > $product['price']): ?>
              <div class="discount-badge"><?php echo round((1 - $product['price'] / $product['original_price']) * 100); ?>% OFF</div>
            <?php endif; ?>
          </div>
          <div class="product-info" style="padding: 16px; flex: 1; display: flex; flex-direction: column; justify-content: space-between; min-height: 200px;">  <!-- Min-height to ensure space for button -->
            <div>
              <h3 style="font-size: 18px; margin-bottom: 8px; color: var(--gray-800);"><?php echo htmlspecialchars($product['name']); ?></h3>
              <div class="rating" style="color: #FFD700; margin-bottom: 8px;">
  <?php if ($product['reviews_count'] > 0): ?>
    ⭐ <?php echo number_format($product['total_rating'] / $product['reviews_count'], 1); ?> (<?php echo $product['reviews_count']; ?>)
  <?php else: ?>
    No reviews yet
  <?php endif; ?>
</div>
              <div class="price" style="font-size: 20px; font-weight: bold; color: var(--baby-pink-600); margin-bottom: 12px;">
                Rs. <?php echo number_format($product['price'], 2); ?>
                <?php if (isset($product['original_price']) && $product['original_price'] > $product['price']): ?>
                  <span class="original-price" style="text-decoration: line-through; color: var(--gray-500); font-size: 16px; margin-left: 8px;">Rs. <?php echo number_format($product['original_price'], 2); ?></span>
                <?php endif; ?>
              </div>
            </div>
            <a href="product-detail.php?id=<?php echo $product['id']; ?>" class="btn" style="margin-top: auto; background: var(--baby-pink-500); color: white; padding: 16px; text-align: center; border-radius: 8px; text-decoration: none; font-weight: 600; flex-shrink: 0;">Add to Cart</a>  <!-- Increased padding, flex-shrink:0 to prevent clipping -->
          </div>
        </div>
      <?php endforeach; ?>
      <?php if (empty($trending_products)): ?>
        <p style="text-align: center; grid-column: 1 / -1; color: var(--gray-500);">No trending products yet. Add some in admin!</p>
      <?php endif; ?>
    </div>
  </div>
</section>


<!-- Our Collection Section (Dynamic Categories & Products) -->
<section style="padding: 80px 0; background: #fff;">
  <div class="container" style="text-align: center;">
    <h2 style="font-size: 56px; font-weight: bold; color: #1F2937; margin-bottom: 24px;">Our Collection</h2>
    <p style="color: #6B7280; font-size: 18px; max-width: 800px; margin: 0 auto 60px;">
      Explore our curated selection of premium beauty products
    </p>
    <!-- Dynamic Category Buttons -->
    <div style="display: flex; justify-content: center; gap: 16px; flex-wrap: wrap; margin-bottom: 60px;">
      <a href="shop.php?category=0" class="filter-btn active" style="background: #f05088; color: white; padding: 12px 32px; border-radius: 9999px; font-weight: 600; border: none; cursor: pointer; text-decoration: none;">All Products</a>
      <?php foreach ($categories as $cat): ?>
        <a href="shop.php?category=<?php echo $cat['id']; ?>" class="filter-btn" style="background: #f3f4f6; color: #6B7280; padding: 12px 32px; border-radius: 9999px; font-weight: 600; border: none; cursor: pointer; text-decoration: none;"><?php echo htmlspecialchars($cat['name']); ?></a>
      <?php endforeach; ?>
    </div>
    <!-- Dynamic Product Grid (All Products) -->
    <div class="product-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 24px; max-width: 1200px; margin: 0 auto;">  <!-- Grid styles for alignment -->
      <?php 
        $collection_stmt = $pdo->query("SELECT p.*, b.name as brand_name, c.name as category_name FROM products p LEFT JOIN brands b ON p.brand_id = b.id LEFT JOIN categories c ON p.category_id = c.id WHERE p.status = 1 ORDER BY popularity_score DESC LIMIT 8");
        $collection_products = $collection_stmt->fetchAll();
      ?>
      <?php if (empty($collection_products)): ?>
        <p style="text-align: center; grid-column: 1 / -1; color: var(--gray-500);">No products yet. <a href="admin/products.php" style="color: var(--baby-pink-600);">Add in admin!</a></p>
      <?php else: ?>
        <?php foreach ($collection_products as $product): ?>
          <div class="product-card" style="background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.1); max-width: 280px; height: 480px; display: flex; flex-direction: column;">  <!-- Increased height to 480px for full button space -->
            <div class="product-img" style="flex-shrink: 0;">
              <?php $image_src = !empty($product['image_url']) ? 'images/' . htmlspecialchars($product['image_url']) : 'images/placeholder.jpg'; ?>
              <img src="<?php echo $image_src; ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" style="width: 100%; height: 280px; object-fit: cover; border-radius: 8px 8px 0 0;" onerror="this.src='images/placeholder.jpg';">  <!-- Bigger height -->
              <?php if (isset($product['original_price']) && $product['original_price'] > $product['price']): ?>
                <div class="discount-badge"><?php echo round((1 - $product['price'] / $product['original_price']) * 100); ?>% OFF</div>
              <?php endif; ?>
            </div>
            <div class="product-info" style="padding: 16px; flex: 1; display: flex; flex-direction: column; justify-content: space-between; min-height: 200px;">  <!-- Min-height to ensure space for button -->
              <div>
                <h3 style="font-size: 18px; margin-bottom: 8px; color: var(--gray-800);"><?php echo htmlspecialchars($product['name']); ?></h3>
                <div class="rating" style="color: #FFD700; margin-bottom: 8px;">
  <?php if ($product['reviews_count'] > 0): ?>
    ⭐ <?php echo number_format($product['total_rating'] / $product['reviews_count'], 1); ?> (<?php echo $product['reviews_count']; ?>)
  <?php else: ?>
    No reviews yet
  <?php endif; ?>
</div>
                <div class="price" style="font-size: 20px; font-weight: bold; color: var(--baby-pink-600); margin-bottom: 12px;">
                  Rs. <?php echo number_format($product['price'], 2); ?>
                  <?php if (isset($product['original_price']) && $product['original_price'] > $product['price']): ?>
                    <span class="original-price" style="text-decoration: line-through; color: var(--gray-500); font-size: 16px; margin-left: 8px;">Rs. <?php echo number_format($product['original_price'], 2); ?></span>
                  <?php endif; ?>
                </div>
              </div>
              <a href="product-detail.php?id=<?php echo $product['id']; ?>" class="btn" style="margin-top: auto; background: var(--baby-pink-500); color: white; padding: 16px; text-align: center; border-radius: 8px; text-decoration: none; font-weight: 600; flex-shrink: 0;">Add to Cart</a>  <!-- Increased padding, flex-shrink:0 to prevent clipping -->
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</section>
  <!-- Footer (Dynamic Categories) -->
<footer style="margin-top: auto; background: #1a1a1a; color: #ccc;">
  <div class="container footer-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 40px; padding: 60px 0 40px; border-bottom: 1px solid #333;">
    <div>
      <div class="footer-logo" style="display: flex; align-items: center; gap: 12px; margin-bottom: 20px;">
        <svg width="36" height="36" fill="none" stroke="#FFB6C1" viewBox="0 0 24 24" stroke-width="2">
          <path d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
        </svg>
        <h1 style="font-size: 28px; color: #FFB6C1; margin: 0;">CosmoGlow</h1>
      </div>
      <p class="footer-desc" style="line-height: 1.6; margin-bottom: 32px;">
        Your destination for luxury beauty products. We bring you the finest selection of skincare, makeup, and fragrances.
      </p>
      <div class="social" style="display: flex; gap: 16px;">
        <a href="#" aria-label="Facebook" style="background: var(--baby-pink-500); width: 48px; height: 48px; border-radius: 50%; display: flex; align-items: center; justify-content: center; transition: background 0.3s;">
          <svg width="24" height="24" fill="white" viewBox="0 0 24 24">
            <path d="M9 8h-3v4h3v12h5v-12h3.642l.358-4h-4v-1.667c0-.955.192-1.333 1.115-1.333h2.885v-5h-3.808c-3.596 0-5.192 1.583-5.192 4.615v3.385z"/>
          </svg>
        </a>
        <a href="#" aria-label="Instagram" style="background: var(--baby-pink-500); width: 48px; height: 48px; border-radius: 50%; display: flex; align-items: center; justify-content: center; transition: background 0.3s;">
          <svg width="24" height="24" fill="white" viewBox="0 0 24 24">
            <path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.059 1.689.073 4.948.073 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/>
          </svg>
        </a>
        <a href="mailto:info@cosmoglow.com.np" aria-label="Email" style="background: var(--baby-pink-500); width: 48px; height: 48px; border-radius: 50%; display: flex; align-items: center; justify-content: center; transition: background 0.3s;">
          <svg width="24" height="24" fill="white" viewBox="0 0 24 24">
            <path d="M20 4H4c-1.1 0-1.99.9-1.99 2L2 18c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z"/>
          </svg>
        </a>
      </div>
    </div>

    <div class="footer-links">
      <h4 style="color: #FFB6C1; margin-bottom: 20px;">Quick Links</h4>
      <ul style="list-style: none; padding: 0; margin: 0;">
        <li style="margin-bottom: 12px;"><a href="index.php" style="color: #ccc; text-decoration: none; transition: color 0.3s;">Home</a></li>
        <li style="margin-bottom: 12px;"><a href="shop.php?sort=popularity" style="color: #ccc; text-decoration: none; transition: color 0.3s;">Trending Products</a></li>
        <li style="margin-bottom: 12px;"><a href="shop.php" style="color: #ccc; text-decoration: none; transition: color 0.3s;">All Products</a></li>
        <li style="margin-bottom: 12px;"><a href="contact.php" style="color: #ccc; text-decoration: none; transition: color 0.3s;">Contact Us</a></li>
      </ul>
    </div>

    <div class="footer-links">
      <h4 style="color: #FFB6C1; margin-bottom: 20px;">Categories</h4>
      <ul style="list-style: none; padding: 0; margin: 0;">
        <?php foreach ($categories as $cat): ?>
          <li style="margin-bottom: 12px;"><a href="shop.php?category=<?php echo $cat['id']; ?>" style="color: #ccc; text-decoration: none; transition: color 0.3s;"><?php echo htmlspecialchars($cat['name']); ?></a></li>
        <?php endforeach; ?>
      </ul>
    </div>

    <div class="footer-links">
      <h4 style="color: #FFB6C1; margin-bottom: 20px;">Contact Info</h4>
      <ul style="list-style: none; padding: 0; margin: 0;">
        <li style="margin-bottom: 20px; display: flex; align-items: start; gap: 12px;">
          <svg width="20" height="20" fill="none" stroke="#FFB6C1" viewBox="0 0 24 24" stroke-width="2">
            <path d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
            <path d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
          </svg>
          <span>Banepa, Kavre District<br>Bagmati Province, Nepal</span>
        </li>
        <li style="margin-bottom: 20px; display: flex; align-items: center; gap: 12px;">
          <svg width="20" height="20" fill="none" stroke="#FFB6C1" viewBox="0 0 24 24" stroke-width="2">
            <path d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
          </svg>
          <span>+011-661234</span>
        </li>
        <li style="display: flex; align-items: center; gap: 12px;">
          <svg width="20" height="20" fill="none" stroke="#FFB6C1" viewBox="0 0 24 24" stroke-width="2">
            <path d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
          </svg>
          <span>info@cosmoglow.com.np</span>
        </li>
      </ul>
    </div>
  </div>

  <!-- Copyright with Separator Line -->
  <div class="container" style="text-align: center; padding: 20px 0;">
    <p style="color: #666; font-size: 14px; margin: 0;">© 2025 CosmoGlow. All rights reserved.</p>
  </div>
</footer>
  <?php if ($is_logged_in && in_array($_SESSION['role'], [2, 3])): ?>
    <a href="admin/login.php" class="sign-in" style="position: fixed; bottom: 20px; right: 20px; background: var(--baby-pink-600); color: white; padding: 10px 16px; border-radius: 50%; text-decoration: none; box-shadow: 0 4px 12px rgba(240,80,136,0.3);">Admin</a>
  <?php endif; ?>
</body>
<script>
function openSearch() {
  const searchTerm = prompt("Search products:");
  if (searchTerm) {
    window.location.href = 'shop.php?search=' + encodeURIComponent(searchTerm);
  }
}
</script>
</html>