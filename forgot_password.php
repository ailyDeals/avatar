<?php
// ===========================
// 🧩 Inline Database Connection
// ===========================
$message = ""; // ডিফল্ট মান

$host = "localhost";
$dbname = "mcw";
$username = "root";
$password = "";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("❌ Database Connection Failed: " . $e->getMessage());
}

// ===========================
// 🔐 Handle Admin Password Reset
// ===========================
if(isset($_POST['username']) && isset($_POST['new_password'])){
    $username = $_POST['username'];
    $new_password = $_POST['new_password'];

    // Check if admin exists
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username=? AND role='admin' LIMIT 1");
    $stmt->execute([$username]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if($admin){
        // Update password
        $hashed_pass = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt2 = $pdo->prepare("UPDATE users SET password=? WHERE id=?");
        $stmt2->execute([$hashed_pass, $admin['id']]);

        $message = "✅ Password has been reset successfully!";
    } else {
        $message = "❌ Admin not found!";
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Reset Admin Password</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-dark text-light">
<div class="container py-5">
  <div class="card bg-secondary p-4 mx-auto" style="max-width:400px;">
    <h4 class="mb-3">🔑 Reset Admin Password</h4>

    <?php if($message): ?>
      <div class="alert alert-info"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <form method="post">
      <div class="mb-3">
        <label class="form-label">Admin Username</label>
        <input type="text" name="username" class="form-control" placeholder="Enter admin username" required>
      </div>
      <div class="mb-3">
        <label class="form-label">New Password</label>
        <input type="password" name="new_password" class="form-control" placeholder="Enter new password" required>
      </div>
      <button type="submit" class="btn btn-warning w-100">Reset Password</button>
      <a href="admin_dashboard.php" class="btn btn-light w-100 mt-2">Back to Dashboard</a>
    </form>
  </div>
</div>
</body>
</html>
