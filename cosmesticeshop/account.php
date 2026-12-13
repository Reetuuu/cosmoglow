<?php
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$error = $success = '';

// Fetch current user data
$stmt = $pdo->prepare("SELECT firstname, email, mobile, address FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch() ?: ['firstname' => '', 'email' => '', 'mobile' => '', 'address' => ''];

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $new_name    = trim($_POST['firstname']);
    $new_email   = trim($_POST['email']);
    $new_mobile  = trim($_POST['mobile']);
    $new_address = trim($_POST['address'] ?? '');

    if (empty($new_name)) {
        $error = 'Full name is required.';
    } elseif (!filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Valid email is required.';
    } else {
        $check = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $check->execute([$new_email, $user_id]);

        if ($check->rowCount() > 0) {
            $error = 'Email already in use by another account.';
        } else {
            $stmt = $pdo->prepare("UPDATE users SET firstname = ?, email = ?, mobile = ?, address = ? WHERE id = ?");
            if ($stmt->execute([$new_name, $new_email, $new_mobile, $new_address, $user_id])) {
                $success = 'Profile updated successfully!';
                $_SESSION['full_name'] = $new_name;

                // Update the displayed data immediately
                $user['firstname'] = $new_name;
                $user['email']     = $new_email;
                $user['mobile']    = $new_mobile;
                $user['address']   = $new_address;
            } else {
                $error = 'Update failed. Please try again.';
            }
        }
    }
}

// Fetch orders for Order History
$stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY date_created DESC");
$stmt->execute([$user_id]);
$orders = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Account - CosmoGlow</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .account-container { max-width: 1100px; margin: 80px auto 40px; padding: 0 20px; }
        .account-header h1 { font-size: 38px; color: #333; margin-bottom: 10px; }
        .tabs { display: flex; justify-content: center; margin-bottom: 40px; border-bottom: 1px solid #eee; }
        .tab-btn { padding: 14px 40px; background: none; border: none; font-size: 18px; font-weight: 600; cursor: pointer; color: #777; }
        .tab-btn.active { color: var(--baby-pink-600); border-bottom: 3px solid var(--baby-pink-600); }
        .tab-content { display: none; }
        .tab-content.active { display: block; }
        .profile-form input, .profile-form textarea { width: 100%; padding: 14px; border: 1px solid #ddd; border-radius: 8px; margin-bottom: 20px; }
        .btn-full { background: var(--baby-pink-500); color: white; padding: 16px; border-radius: 8px; font-weight: 600; width: 100%; }
        .profile-record { background: #f8f1f4; border: 2px solid var(--baby-pink-200); border-radius: 12px; padding: 20px; margin-top: 30px; }
        .review-btn { background: var(--baby-pink-500); color: white; padding: 10px 20px; border-radius: 6px; text-decoration: none; font-weight: 600; }
        .reviewed { color: #4CAF50; font-weight: bold; }
    </style>
</head>
<body>
    <!-- Your header here (same as before) -->

    <div class="account-container">
        <div class="account-header">
            <h1>My Account</h1>
        </div>

        <div class="tabs">
            <button class="tab-btn active" onclick="openTab('profile')">Profile Management</button>
            <button class="tab-btn" onclick="openTab('orders')">Order History</button>
        </div>

        <!-- ==================== PROFILE TAB ==================== -->
        <div id="profile" class="tab-content active">
            <?php if ($error): ?>
                <div style="background:#ffebee;color:#c62828;padding:16px;border-radius:8px;margin-bottom:20px;"><?php echo $error; ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div style="background:#e8f5e9;color:#2e7d32;padding:16px;border-radius:8px;margin-bottom:20px;text-align:center;"><?php echo $success; ?></div>
            <?php endif; ?>

            <form method="POST" class="profile-form">
                <label>Full Name</label>
                <input type="text" name="firstname" value="<?php echo htmlspecialchars($user['firstname']); ?>" required>

                <label>Email Address</label>
                <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>

                <label>Mobile Number</label>
                <input type="text" name="mobile" value="<?php echo htmlspecialchars($user['mobile'] ?? ''); ?>">

                <label>Delivery Address</label>
                <textarea name="address" rows="3"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>

                <button type="submit" name="update_profile" class="btn-full">Update Profile</button>
            </form>

            <!-- NEW: Updated Profile Record Box -->
            <div class="profile-record">
                <h3 style="margin:0 0 15px 0;color:var(--baby-pink-700);">✅ Updated Profile Record</h3>
                <p><strong>Name:</strong> <?php echo htmlspecialchars($user['firstname']); ?></p>
                <p><strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?></p>
                <p><strong>Mobile:</strong> <?php echo htmlspecialchars($user['mobile'] ?? 'Not provided'); ?></p>
                <p><strong>Address:</strong> <?php echo htmlspecialchars($user['address'] ?? 'Not provided'); ?></p>
                <small style="color:#777;">Last updated just now</small>
            </div>
        </div>

               <!-- ==================== ORDER HISTORY TAB ==================== -->
        <div id="orders" class="tab-content">
            <h2 style="margin-bottom: 32px; color: #333;">Purchase History</h2>

            <?php if (empty($orders)): ?>
                <div class="no-orders" style="text-align:center; padding:60px 20px; background:#f9f9f9; border-radius:12px;">
                    <p style="font-size:18px; color:#777;">No orders yet.</p>
                    <a href="shop.php" style="color:var(--baby-pink-600); font-weight:600; text-decoration:none;">Start shopping now! →</a>
                </div>
            <?php else: ?>
                <div class="orders-grid">
                    <?php foreach ($orders as $order): ?>
                        <div class="order-card" style="background:#fff; border:1px solid #eee; border-radius:12px; padding:24px; margin-bottom:24px;">
                            <div class="order-header" style="display:flex; justify-content:space-between; align-items:start; margin-bottom:20px;">
                                <div>
                                    <strong style="font-size:18px;">Order #<?php echo htmlspecialchars($order['ref_code']); ?></strong><br>
                                    <small style="color:#777;"><?php echo date('d M Y, h:i A', strtotime($order['date_created'])); ?></small>
                                </div>
                                <div style="text-align:right;">
                                    <strong style="font-size:18px;">Rs. <?php echo number_format($order['total_amount'], 2); ?></strong><br>
                                    <span style="color:<?php echo $order['status'] >= 2 ? '#4CAF50' : '#FF9800'; ?>; font-weight:600;">
                                        <?php echo $order['status'] == 1 ? 'Pending' : 'Confirmed'; ?>
                                    </span>
                                </div>
                            </div>

                            <?php
                            $items = json_decode($order['items_json'], true) ?? [];
                            foreach ($items as $item):
                                // Safety check for deleted products
                                $prod_stmt = $pdo->prepare("SELECT id, name, image_url FROM products WHERE id = ?");
                                $prod_stmt->execute([$item['product_id']]);
                                $prod = $prod_stmt->fetch();

                                if ($prod === false) {
                                    $prod = ['name' => 'Deleted Product', 'image_url' => ''];
                                }

                                $rev_check = $pdo->prepare("SELECT id FROM reviews WHERE user_id = ? AND product_id = ?");
                                $rev_check->execute([$user_id, $item['product_id']]);
                                $reviewed = $rev_check->rowCount() > 0;
                            ?>
                                <div class="product-item" style="display:flex; align-items:center; gap:16px; padding:16px; background:#f8f1f4; border-radius:10px; margin-bottom:12px;">
                                    <img src="<?php echo !empty($prod['image_url']) ? 'images/' . htmlspecialchars($prod['image_url']) : 'images/placeholder.jpg'; ?>" 
                                         alt="<?php echo htmlspecialchars($prod['name']); ?>" 
                                         style="width:70px; height:70px; object-fit:cover; border-radius:8px;">

                                    <div style="flex:1;">
                                        <h4 style="margin:0; font-size:16px;"><?php echo htmlspecialchars($prod['name']); ?></h4>
                                        <small style="color:#777;">Qty: <?php echo $item['quantity']; ?> • Rs. <?php echo number_format($item['price'], 2); ?></small>
                                    </div>

                                    <?php if (!$reviewed): ?>
                                        <a href="product-detail.php?id=<?php echo $item['product_id'];?>&review=true" 
                                           class="review-btn"
                                           style="background:var(--baby-pink-500); color:white; padding:10px 24px; border-radius:6px; text-decoration:none; font-weight:600; white-space:nowrap;">
                                            Write Review
                                        </a>
                                    <?php else: ?>
                                        <span class="reviewed" style="color:#4CAF50; font-weight:bold; padding:10px 20px;">Reviewed</span>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

    <script>
        function openTab(tabId) {
            document.querySelectorAll('.tab-content').forEach(t => t.classList.remove('active'));
            document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
            document.getElementById(tabId).classList.add('active');
            event.currentTarget.classList.add('active');
        }
    </script>

    <!-- Your footer here -->
</body>
</html>