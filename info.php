<?php
// ১. সেশন এবং এরর রিপোর্টিং
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

// লগইন চেক
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// ২. ডাটাবেস কানেকশন (db.php ফাইল থাকলে include 'db.php'; দিন)
$servername = "localhost";
$username_db = "aviatora_aviator";
$password_db = "aviatora_aviator";
$dbname = "aviatora_aviator";

$conn = new mysqli($servername, $username_db, $password_db, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$user_id = $_SESSION['user_id'];

// ৩. PHPMailer লোড করা (OTP পাঠানোর জন্য)
require 'phpmailer/src/PHPMailer.php';
require 'phpmailer/src/SMTP.php';
require 'phpmailer/src/Exception.php';

// --- AJAX: OTP পাঠানো ---
if (isset($_POST['send_otp_ajax'])) {
    // ডাটাবেস থেকে ইমেইল নেওয়া
    $res = $conn->query("SELECT email FROM users WHERE id = $user_id");
    $user = $res->fetch_assoc();
    $email = $user['email'];
    
    $otp = rand(100000, 999999);
    $_SESSION['verify_otp_code'] = $otp;

    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'node18.xendns.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'info@aviatorapp.space';
        $mail->Password   = 'aviatora_aviator';
        $mail->SMTPSecure = 'tls';
        $mail->Port       = 587;

        $mail->setFrom('info@aviatorapp.space', 'Aviator Security');
        $mail->addAddress($email);
        $mail->isHTML(true);
        $mail->Subject = "Verification Code";
        $mail->Body    = "Your OTP code is: <b>$otp</b>";

        $mail->send();
        echo "sent";
    } catch (Exception $e) {
        echo "error";
    }
    exit;
}

// --- AJAX: OTP ভেরিফাই করা ---
if (isset($_POST['verify_otp_ajax'])) {
    $input_otp = $_POST['otp'];
    if (isset($_SESSION['verify_otp_code']) && $input_otp == $_SESSION['verify_otp_code']) {
        $conn->query("UPDATE users SET is_verified = 1 WHERE id = $user_id");
        unset($_SESSION['verify_otp_code']);
        echo "success";
    } else {
        echo "invalid";
    }
    exit;
}

// ৪. প্রোফাইল ডাটা ফেচ করা (Error handling সহ)
// আপনার টেবিলে currency কলাম না থাকলে নিচ থেকে currency শব্দটি কেটে দিন
$sql = "SELECT username, email, phone, balance, created_at, is_verified FROM users WHERE id = ?";
$stmt = $conn->prepare($sql);

if ($stmt === false) {
    die("SQL Error: " . $conn->error); // এখানে আপনার এররটি ধরা পড়বে যদি কলামের নাম ভুল থাকে
}

$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user_data = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <title>Profile Info</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        body { font-family: 'Segoe UI', sans-serif; background-color: #0f172a; color: #fff; margin: 0; display: flex; justify-content: center; align-items: center; min-height: 100vh; }
        .profile-box { background: #1e293b; border-radius: 12px; padding: 30px; width: 90%; max-width: 400px; box-shadow: 0 10px 30px rgba(0,0,0,0.5); }
        h2 { color: #38bdf8; text-align: center; border-bottom: 2px solid #334155; padding-bottom: 10px; }
        .detail-row { display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #334155; align-items: center; }
        .label { color: #94a3b8; font-size: 0.9em; }
        .value { font-weight: bold; }
        .verify-btn { padding: 4px 10px; border-radius: 5px; border: none; font-size: 0.8em; cursor: pointer; font-weight: bold; }
        .not-verified { background: #ef4444; color: #fff; }
        .verified { background: #22c55e; color: #fff; cursor: default; }
        #otp-input-area { display: none; margin-top: 15px; background: #0f172a; padding: 15px; border-radius: 8px; text-align: center; }
        input { width: 100%; padding: 8px; border-radius: 5px; border: none; margin-bottom: 10px; text-align: center; }
        .confirm-btn { background: #38bdf8; color: #000; padding: 8px 20px; border: none; border-radius: 5px; font-weight: bold; width: 100%; }
    </style>
</head>
<body>

<div class="profile-box">
    <h2>Profile Info</h2>

    <div class="detail-row">
        <span class="label">Username:</span>
        <span class="value"><?= htmlspecialchars($user_data['username']) ?></span>
    </div>

    <div class="detail-row">
        <span class="label">Gmail:</span>
        <span class="value" style="font-size: 0.85em;">
            <?= htmlspecialchars($user_data['email']) ?>
            <br>
            <?php if($user_data['is_verified'] == 1): ?>
                <span class="verify-badge verified"><i class="fas fa-check-circle"></i> Verified</span>
            <?php else: ?>
                <button id="send-otp-btn" onclick="sendOTP()" class="verify-btn not-verified">Not Verified</button>
            <?php endif; ?>
        </span>
    </div>

    <div id="otp-input-area">
        <p style="color: #38bdf8; font-size: 0.8em;">OTP sent to Gmail!</p>
        <input type="number" id="otp_val" placeholder="Enter 6-digit OTP">
        <button class="confirm-btn" onclick="verifyOTP()">Confirm</button>
    </div>

    <div class="detail-row">
        <span class="label">Phone:</span>
        <span class="value"><?= htmlspecialchars($user_data['phone']) ?></span>
    </div>

    <div class="detail-row">
        <span class="label">Balance:</span>
        <span class="value" style="color: #22c55e;">৳ <?= number_format($user_data['balance'], 2) ?></span>
    </div>

    <div class="detail-row" style="border:none;">
        <span class="label">Joined:</span>
        <span class="value" style="font-size: 0.8em; color: #64748b;"><?= $user_data['created_at'] ?></span>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
function sendOTP() {
    const btn = $("#send-otp-btn");
    btn.prop("disabled", true).text("Sending...");
    
    $.post("info.php", { send_otp_ajax: 1 }, function(data) {
        if(data.trim() === "sent") {
            $("#otp-input-area").slideDown();
            btn.text("Resend OTP").prop("disabled", false);
        } else {
            alert("Mail delivery failed!");
            btn.text("Not Verified").prop("disabled", false);
        }
    });
}

function verifyOTP() {
    const otp = $("#otp_val").val();
    if(!otp) { alert("Enter OTP!"); return; }

    $.post("info.php", { verify_otp_ajax: 1, otp: otp }, function(data) {
        if(data.trim() === "success") {
            alert("Verification Successful!");
            location.reload();
        } else {
            alert("Invalid OTP code!");
        }
    });
}
</script>

</body>
</html>