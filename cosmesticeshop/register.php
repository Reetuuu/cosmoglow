<?php
include 'config.php'; // Make sure this has your $pdo connection

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['fullName']);
    $mobile = trim($_POST['mobile']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm = $_POST['confirmPassword'];

    // Validation steps
    if (empty($fullName)) {
        $error = 'Full name is required';
    }
    elseif (!preg_match("/^[a-zA-Z ]+$/", $fullName)) {
        $error = 'Full name can only contain letters and spaces';
    }
    elseif (empty($mobile)) {
        $error = 'Mobile number is required';
    }
    elseif (!preg_match("/^(97|98)[0-9]{8}$/", $mobile)) {
        $error = 'Invalid Nepali mobile number. Must start with 97 or 98 and be 10 digits';
    }
    elseif (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Valid email is required';
    }
    elseif (!str_ends_with(strtolower($email), '@gmail.com')) {
        $error = 'Only Gmail accounts are allowed (example@gmail.com)';
    }
    elseif (empty($password)) {
        $error = 'Password is required';
    }
    elseif (
        strlen($password) < 6 ||
        !preg_match("/[A-Z]/", $password) ||
        !preg_match("/[a-z]/", $password) ||
        !preg_match("/[0-9]/", $password)
    ) {
        $error = 'Password must be at least 6 characters and contain uppercase, lowercase, and number';
    }
    elseif ($password !== $confirm) {
        $error = 'Passwords do not match';
    }
    else {
        // Check if email already exists
        $checkStmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $checkStmt->execute([$email]);
        if ($checkStmt->rowCount() > 0) {
            $error = 'This Gmail address is already registered';
        } else {
            // All good - register user
            $hash = password_hash($password, PASSWORD_DEFAULT);
          $stmt = $pdo->prepare("INSERT INTO users (firstname, mobile, email, password, role, date_created) VALUES (?, ?, ?, ?, 1, NOW())");  // Fixed: 'user' to 1 (INT for buyer role)
            
if ($stmt->execute([$fullName, $mobile, $email, $hash])) {
    $success = 'Registration successful! Redirecting to login...';
    // Redirect after 2 seconds
    header("Refresh: 2; url=login.php");
} else {
    $error = 'Registration failed. Please try again.';
}
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - CosmoGlow</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .error { color: #e74c3c; background: #ffeaea; padding: 10px; border-radius: 5px; margin: 15px 0; }
        .success { color: #27ae60; background: #eafaf1; padding: 10px; border-radius: 5px; margin: 15px 0; }
    </style>
</head>
<body class="auth-page">
    <div class="auth-box">
        <h2>Create Account</h2>
        <p>Join CosmoGlow today</p>

        <?php if ($error): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Full Name</label>
                <div style="position:relative;">
                    <input type="text" name="fullName" placeholder="Your full name" value="<?php echo isset($_POST['fullName']) ? htmlspecialchars($_POST['fullName']) : ''; ?>" required>
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                </div>
                
            </div>

            <div class="form-group">
                <label>Mobile Number</label>
                <div style="position:relative;">
                    <input type="text" name="mobile" placeholder="+977" value="<?php echo isset($_POST['mobile']) ? htmlspecialchars($_POST['mobile']) : ''; ?>" maxlength="10" required>
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                </div>
               
            </div>

            <div class="form-group">
                <label>Email Address </label>
                <div style="position:relative;">
                    <input type="email" name="email" placeholder="example@gmail.com" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                </div>
            </div>

            <div class="form-group">
                <label>Password</label>
                <div style="position:relative;">
                    <input type="password" name="password" id="password" placeholder="••••••" required>
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v2h8z"/></svg>
                    <span class="toggle-pw" onclick="togglePassword('password')">👁</span>
                </div>
                <small>Must have uppercase, lowercase, number & min 6 chars</small>
            </div>

            <div class="form-group">
                <label>Confirm Password</label>
                <div style="position:relative;">
                    <input type="password" name="confirmPassword" id="confirmPassword" placeholder="••••••" required>
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v2h8z"/></svg>
                    <span class="toggle-pw" onclick="togglePassword('confirmPassword')">👁</span>
                </div>
            </div>

            <button type="submit" class="btn-full">Create Account</button>
        </form>

        <p style="text-align:center;margin-top:32px;">
            Already have an account? <a href="login.php" style="color:var(--baby-pink-600);">Sign in</a>
        </p>
    </div>

    <script>
        function togglePassword(id) {
            const field = document.getElementById(id);
            if (field.type === "password") {
                field.type = "text";
            } else {
                field.type = "password";
            }
        }
    </script>
</body>
</html>