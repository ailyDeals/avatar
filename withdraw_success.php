<?php
session_start();
if (!isset($_SESSION['withdraw_success'])) {
    header("Location: withdraw.php");
    exit;
}
unset($_SESSION['withdraw_success']);
?>
<!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="UTF-8">
<title>Withdraw Processing</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<meta http-equiv="refresh" content="5;url=dashboard.php">
</head>
<body class="text-center p-5">
    <div class="container mt-5">
        <h2 class="text-warning">⏳ অনুগ্রহ করে অপেক্ষা করুন...</h2>
        <p>আপনার Withdraw রিকোয়েস্ট সফলভাবে পাঠানো হয়েছে।</p>
        <p>অনুগ্রহ করে ৫ মিনিট অপেক্ষা করুন, তারপর Dashboard-এ ফিরে যান।</p>
        <p class="text-muted">(৫ সেকেন্ড পর স্বয়ংক্রিয়ভাবে Dashboard এ চলে যাবে)</p>
        <a href="dashboard.php" class="btn btn-primary mt-3">Go to Dashboard</a>
    </div>
</body>
</html>
