<?php
include 'config.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: shop.php');
    exit;
}

$product_id = (int)$_GET['id'];
$is_logged_in = isset($_SESSION['user_id']);
$user_name = $is_logged_in ? $_SESSION['full_name'] : 'Guest';

// Fetch categories for footer
$categories = $pdo->query("SELECT id, name FROM categories WHERE status = 1 ORDER BY name")->fetchAll();

// Fetch product
$stmt = $pdo->prepare("SELECT p.*, b.name as brand_name, c.name as category_name 
                       FROM products p 
                       LEFT JOIN brands b ON p.brand_id = b.id 
                       LEFT JOIN categories c ON p.category_id = c.id 
                       WHERE p.id = ? AND p.status = 1");
$stmt->execute([$product_id]);
$product = $stmt->fetch();

if (!$product) {
    header('Location: shop.php');
    exit;
}

// ==================== REVIEW FORM ONLY FROM ACCOUNT ====================
$show_review_form = false;
if ($is_logged_in && isset($_GET['review']) && $_GET['review'] === 'true') {
    $buyer_stmt = $pdo->prepare("SELECT id FROM orders WHERE user_id = ? AND items_json LIKE ?");
    $buyer_stmt->execute([$_SESSION['user_id'], '%"product_id":' . $product_id . '%']);
    $show_review_form = $buyer_stmt->rowCount() > 0;
}

// ==================== HANDLE REVIEW SUBMISSION ====================
$review_success = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_review']) && $show_review_form) {
    $rating = (float)$_POST['rating'];
    $comment = trim($_POST['comment']);

    if ($rating >= 1 && $rating <= 5) {
        $stmt = $pdo->prepare("INSERT INTO reviews (product_id, user_id, rating, comment) VALUES (?, ?, ?, ?)");
        $stmt->execute([$product_id, $_SESSION['user_id'], $rating, $comment]);

        // Update aggregates for popularity algorithm
        $stmt = $pdo->prepare("UPDATE products SET reviews_count = reviews_count + 1, total_rating = total_rating + ? WHERE id = ?");
        $stmt->execute([$rating, $product_id]);

        // Recalculate popularity score
        $stmt = $pdo->prepare("UPDATE products SET popularity_score = (views * 0.2) + (purchases * 0.5) + (reviews_count * 0.2) + (total_rating * 0.1) WHERE id = ?");
        $stmt->execute([$product_id]);

        $review_success = 'Thank you! Your review has been submitted.';
    }
}

// ==================== HANDLE ADD TO CART (NOW FIXED) ====================
$cart_message = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_to_cart']) && $is_logged_in) {
    $quantity = (int)$_POST['quantity'];
    if ($quantity > 0) {
        $stmt = $pdo->prepare("INSERT INTO cart (user_id, product_id, quantity) 
                               VALUES (?, ?, ?) 
                               ON DUPLICATE KEY UPDATE quantity = quantity + ?");
        if ($stmt->execute([$_SESSION['user_id'], $product_id, $quantity, $quantity])) {
            header('Location: cart.php');   // Redirect to cart after adding
            exit;
        } else {
            $cart_message = 'Failed to add to cart. Please try again.';
        }
    }
}

// Track view for popularity algorithm
$stmt = $pdo->prepare("UPDATE products SET views = views + 1 WHERE id = ?");
$stmt->execute([$product_id]);
$stmt = $pdo->prepare("UPDATE products SET popularity_score = (views * 0.2) + (purchases * 0.5) + (reviews_count * 0.2) + (total_rating * 0.1) WHERE id = ?");
$stmt->execute([$product_id]);

// Fetch existing reviews
$reviews_stmt = $pdo->prepare("SELECT r.*, u.firstname FROM reviews r 
                               LEFT JOIN users u ON r.user_id = u.id 
                               WHERE r.product_id = ? ORDER BY r.date_created DESC");
$reviews_stmt->execute([$product_id]);
$reviews = $reviews_stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($product['name']); ?> - CosmoGlow</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .review-form { background:#f8f1f4; padding:30px; border-radius:12px; margin:40px 0; }
        .review-btn { background:var(--baby-pink-500); color:white; padding:12px 28px; border-radius:8px; text-decoration:none; font-weight:600; }
        .star { color:#ffd700; font-size:22px; }
    </style>
</head>
<body>
    <!-- Your header here -->

    <div class="container" style="max-width:1200px; margin:100px auto 60px;">
        <div style="display:flex; gap:60px;">
            <div style="flex:1;">
                <img src="images/<?php echo htmlspecialchars($product['image_url']); ?>" 
                     alt="<?php echo htmlspecialchars($product['name']); ?>" 
                     style="width:100%; border-radius:16px;">
            </div>
            <div style="flex:1;">
                <h1 style="font-size:42px;"><?php echo htmlspecialchars($product['name']); ?></h1>
                <p><strong>Brand:</strong> <?php echo htmlspecialchars($product['brand_name']); ?> | 
                   <strong>Category:</strong> <?php echo htmlspecialchars($product['category_name']); ?></p>
                <div style="font-size:28px; color:var(--baby-pink-600);">
                    Rs. <?php echo number_format($product['price'], 2); ?>
                </div>

                <!-- ADD TO CART FORM -->
                <?php if ($is_logged_in): ?>
                    <?php if ($cart_message): ?>
                        <div style="background:#ffebee;color:#c62828;padding:15px;border-radius:8px;margin:20px 0;">
                            <?php echo $cart_message; ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" style="margin:30px 0;">
                        <input type="hidden" name="add_to_cart" value="1">
                        <label>Quantity</label><br>
                        <input type="number" name="quantity" value="1" min="1" style="width:100px;padding:12px;font-size:18px;">
                        <button type="submit" class="btn" style="padding:14px 40px;margin-left:15px;">Add to Cart</button>
                    </form>
                <?php else: ?>
                    <a href="login.php?redirect=product-detail.php?id=<?php echo $product_id; ?>" class="btn">Login to Add to Cart</a>
                <?php endif; ?>
            </div>
        </div>

        <!-- REVIEW SECTION -->
        <h2 style="margin:60px 0 20px;">Customer Reviews</h2>

        <?php if ($review_success): ?>
            <div style="background:#e8f5e9;color:#2e7d32;padding:20px;border-radius:10px;margin-bottom:30px;">
                <?php echo $review_success; ?>
            </div>
        <?php endif; ?>

        <?php if ($show_review_form): ?>
            <div class="review-form">
                <h3>Write Your Review</h3>
                <form method="POST">
                    <label>Rating (1-5 stars)</label><br>
                    <select name="rating" required style="padding:12px;font-size:18px;margin-bottom:20px;width:100%;">
                        <option value="5">⭐⭐⭐⭐⭐ Excellent</option>
                        <option value="4">⭐⭐⭐⭐ Very Good</option>
                        <option value="3">⭐⭐⭐ Good</option>
                        <option value="2">⭐⭐ Fair</option>
                        <option value="1">⭐ Poor</option>
                    </select>

                    <label>Your Review</label>
                    <textarea name="comment" rows="4" placeholder="Write your honest review here..." required style="width:100%;padding:14px;border-radius:8px;"></textarea>

                    <button type="submit" name="submit_review" class="review-btn" style="margin-top:20px;">Submit Review</button>
                </form>
            </div>
        <?php endif; ?>

        <!-- Existing reviews -->
        <?php if (count($reviews) > 0): ?>
            <?php foreach ($reviews as $r): ?>
                <div style="background:#fff;border:1px solid #eee;padding:20px;border-radius:10px;margin-bottom:20px;">
                    <div class="star"><?php echo str_repeat('⭐', (int)$r['rating']); ?></div>
                    <strong><?php echo htmlspecialchars($r['firstname']); ?></strong> 
                    <small style="color:#777;">• <?php echo date('d M Y', strtotime($r['date_created'])); ?></small>
                    <p><?php echo nl2br(htmlspecialchars($r['comment'])); ?></p>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="color:#777;">No reviews yet.</p>
        <?php endif; ?>
    </div>

    <!-- Your footer here -->
</body>
</html>