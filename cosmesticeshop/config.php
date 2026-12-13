<?php
session_start();
try {
    $pdo = new PDO('mysql:host=localhost;dbname=cosmestic_db;charset=utf8mb4', 'root', 'root');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) {
    die('DB Error: ' . $e->getMessage());
}
// INT Role helper (for sessions/loops)
function checkAdminRole($min_role) {
  if (!isset($_SESSION['admin_id'])) return false;
  $user_role = $_SESSION['admin_role'] ?? 1;  // INT from login
  return $user_role >= $min_role;  // e.g., >=3 for superadmin, >=2 for editor
}