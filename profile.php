<?php
session_start();
// auth_check.php ফাইলটি প্রয়োজন হলে এখানে include করতে পারেন, তবে নিশ্চিত করুন সেশন শুরু হয়েছে।
// include "auth_check.php"; 

// MCW Database Connection
$host = "localhost";
$user = "aviatora_aviator"; // আপনার ডাটাবেস ইউজার (সার্ভার লগইন)
$pass = "aviatora_aviator"; // আপনার ডাটাবেস পাসওয়ার্ড (সার্ভার লগইন)
$db = "aviatora_aviator";
$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    // ডেটাবেস সংযোগ ব্যর্থ হলে ত্রুটি
    die("Database failed: " . $conn->connect_error);
}

// ইউজার আইডি নেওয়া, সেশন না থাকলে বা 0 হলে ডিফল্ট মান সেট করা
$uid = $_SESSION['user_id'] ?? 0;
$username = 'Guest'; 
$balance = 0;

// শুধুমাত্র বৈধ ইউজার আইডি থাকলেই ডাটাবেস থেকে তথ্য আনা হবে
if ($uid > 0) {
    // ⚠️ নিরাপত্তা: SQL Injection প্রতিরোধ করার জন্য Prepared Statements ব্যবহার করা হয়েছে।
    $stmt = $conn->prepare("SELECT username, balance FROM users WHERE id = ?");
    $stmt->bind_param("i", $uid); // 'i' মানে integer
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $userData = $result->fetch_assoc();
        // **এটাই সেই গুরুত্বপূর্ণ ভেরিয়েবল যা UI তে ইউজারের নাম দেখাবে**
        $username = $userData['username']; 
        $balance = $userData['balance']; 
    }
    $stmt->close();
}
$conn->close();

// ব্যালেন্স ফরম্যাট করা হলো
$balance_formatted = number_format($balance, 2); 
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>User Profile</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
<style>
    /* ------------------- PROFESSIONAL STYLING ------------------- */
    body {
        margin: 0;
        font-family: 'Open Sans', Arial, sans-serif;
        background: #171c26;
        color: #e0e0e0;
        display: flex;
        justify-content: center;
        align-items: center;
        min-height: 100vh;
    }
    .sidebar {
        width: 320px;
        background: #1e2532;
        padding: 25px 20px;
        border: 1px solid #405068;
        border-radius: 10px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.5);
        transition: 0.3s;
    }
    .user-header {
        text-align: center;
        margin-bottom: 20px;
        padding-bottom: 15px;
        border-bottom: 1px solid #405068;
    }
    .user-header h3 {
        font-size: 22px;
        margin: 0 0 5px 0;
        font-weight: 700;
        color: #FFFFFF;
    }
    .user-header .balance {
        margin: 0;
        font-size: 14px;
        color: #00FF7F;
        font-weight: bold;
    }
    .menu-item{
        padding: 15px 10px;
        display:flex;
        align-items:center;
        cursor:pointer;
        font-size: 16px;
        text-decoration: none;
        color: #e0e0e0;
        border-bottom:1px solid rgba(64,80,104,0.3);
        transition: background-color .3s, color .3s, padding-left .3s;
    }
    .menu-item a {
        color: inherit;
        text-decoration: none;
        display: flex;
        align-items: center;
        width: 100%;
    }
    .menu-item:last-child {
        border-bottom: none;
    }
    .menu-item:hover{
        background-color: #2a3447;
        color: #4c9eff;
        padding-left:15px;
    }
    .menu-item i, .menu-item span.icon {
        margin-right:15px;
        font-size:20px;
        color: #6a95cc;
    }
    .menu-item:hover i, .menu-item:hover span.icon {
        color: #4c9eff;
    }
    .notification{
        background:#ff445a;
        border-radius:12px;
        padding:2px 8px;
        font-size: 11px;
        margin-left:auto;
        font-weight: bold;
        color: #fff;
    }
    @media(max-width:768px){
        body {
            align-items: flex-start;
        }
        .sidebar{
            width:90%;
            margin: 20px auto;
            border: 1px solid #405068;
        }
        .menu-item{
            justify-content: flex-start;
            padding-left: 10px;
        }
        .menu-item:hover{
            padding-left: 15px;
        }
    }
</style>
</head>
<body>
<div class="sidebar">
    <div class="user-header">
        <h3><?php echo htmlspecialchars($username); ?></h3>
        <p class="balance">৳ <?php echo $balance_formatted; ?></p>
    </div>
    <div class="menu-item"><a href="transaction.php"><i class="fas fa-file-invoice-dollar"></i> Transaction Records</a></div>
    <div class="menu-item"><a href="info.php"><i class="fas fa-user"></i> Personal Info</a></div>
    <div class="menu-item"><a href="forgot_password.php"><i class="fas fa-key"></i> Change Password</a></div>
    <div class="menu-item"><a href="message/user_inbox.php"><i class="fas fa-envelope"></i> Inbox <span class="notification">0</span></a></div>
    <div class="menu-item"><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Log Out</a></div>
</div>
</body>
</html>