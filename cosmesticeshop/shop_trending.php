<?php
include 'config.php';
session_start();
$is_logged_in = isset($_SESSION['user_id']);
$user_name = $is_logged_in ? $_SESSION['full_name'] : 'Guest';

// Copy MinHeap from index.php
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
        if ($left < count($this->heap) && $this->heap[$left]['score'] < $this->heap[$smallest]['score']) $smallest = $left;
        if ($right < count($this->heap) && $this->heap[$right]['score'] < $this->heap[$smallest]['score']) $smallest = $right;
        if ($smallest !== $index) {
            [$this->heap[$index], $this->heap[$smallest]] = [$this->heap[$smallest], $this->heap[$index]];
            $this->bubbleDown($smallest);
        }
    }
    public function getTopK() {
        $result = [];
        $temp = $this->heap;
        usort($temp, function($a, $b) { return $b['score'] <=> $a['score']; });
        foreach ($temp as $entry) $result[] = $entry['item'];
        return $result;
    }
}

// Fetch ALL products and calculate MinHeap top 4 (same algo as homepage)
$all_stmt = $pdo->query("SELECT p.*, b.name as brand_name, c.name as category_name FROM products p LEFT JOIN brands b ON p.brand_id = b.id LEFT JOIN categories c ON p.category_id = c.id WHERE p.status = 1");
$all_products = $all_stmt->fetchAll();

$heap = new MinHeap();
$k = 4;
foreach ($all_products as $product) {
    $score = ($product['views'] * 0.2) + ($product['purchases'] * 0.5) + (($product['reviews_count'] > 0 ? $product['total_rating'] * $product['reviews_count'] / 5 : 0) * 0.2) + ($product['total_rating'] * 0.1);
    if ($heap->size() < $k) $heap->insert($product, $score);
    elseif ($score > $heap->getMin()['score']) {
        $heap->extractMin();
        $heap->insert($product, $score);
    }
}
$trending_products = $heap->getTopK();

// Fetch categories
$categories = $pdo->query("SELECT id, name FROM categories WHERE status = 1 ORDER BY name")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <title>Trending - CosmoGlow</title>

  <link rel="stylesheet" href="style.css">
  <script src="back-nav.js" defer></script>

</head>
<body>
  <header>
    <div class="container header-inner">
      <div class="logo">
        <h1>CosmoGlow</h1>
      </div>
      <nav>
        <ul style="justify-content: center;">
          <li class="active">Trending Products</li>
        </ul>
      </nav>
    </div>
  </header>

  <section style="padding: 80px 0;">
    <div class="container">
      <h1 style="text-align: center; font-size: 36px; margin-bottom: 16px;">Top 4 Trending Products</h1>
      <div class="product-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 24px; max-width: 1200px; margin: 0 auto;">
        <?php if (empty($trending_products)): ?>
          <p style="text-align: center; grid-column: 1 / -1; color: var(--gray-500);">No trending products yet.</p>
        <?php else: ?>
          <?php foreach ($trending_products as $product): ?>
            <div class="product-card" style="background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.1); max-width: 280px; height: 480px; display: flex; flex-direction: column;">
              <div class="product-img" style="flex-shrink: 0;">
                <?php $image_src = !empty($product['image_url']) ? 'images/' . htmlspecialchars($product['image_url']) : 'images/placeholder.jpg'; ?>
                <img src="<?= $image_src ?>" alt="<?= htmlspecialchars($product['name']) ?>" style="width: 100%; height: 280px; object-fit: cover; border-radius: 8px 8px 0 0;" onerror="this.src='images/placeholder.jpg';">
                <?php if (isset($product['original_price']) && $product['original_price'] > $product['price']): ?>
                  <div class="discount-badge" style="position: absolute; top: 8px; left: 8px; background: var(--baby-pink-600); color: white; padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: bold;"><?= round((1 - $product['price'] / $product['original_price']) * 100) ?>% OFF</div>
                <?php endif; ?>
              </div>
              <div class="product-info" style="padding: 16px; flex: 1; display: flex; flex-direction: column; justify-content: space-between; min-height: 200px;">
                <div>
                  <h3 style="font-size: 18px; margin-bottom: 8px; color: var(--gray-800);"><?= htmlspecialchars($product['name']) ?></h3>
                  <div class="rating" style="color: #FFD700; margin-bottom: 8px;">
                    <?php if ($product['reviews_count'] > 0): ?>
                      ⭐ <?= number_format($product['total_rating'], 1) ?> (<?= $product['reviews_count'] ?>)
                    <?php else: ?>
                      No reviews yet
                    <?php endif; ?>
                  </div>
                  <div class="price" style="font-size: 20px; font-weight: bold; color: var(--baby-pink-600); margin-bottom: 12px;">
                    Rs. <?= number_format($product['price'], 2) ?>
                    <?php if (isset($product['original_price']) && $product['original_price'] > $product['price']): ?>
                      <span class="original-price" style="text-decoration: line-through; color: var(--gray-500); font-size: 16px; margin-left: 8px;">Rs. <?= number_format($product['original_price'], 2) ?></span>
                    <?php endif; ?>
                  </div>
                </div>
                <a href="product-detail.php?id=<?= $product['id'] ?>" class="btn" style="margin-top: auto; background: var(--baby-pink-500); color: white; padding: 16px; text-align: center; border-radius: 8px; text-decoration: none; font-weight: 600; flex-shrink: 0;">Add to Cart</a>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </section>
</body>
</html>
