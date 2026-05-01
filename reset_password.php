<?php
session_start();
include "db.php"; // নিশ্চিত করুন db.php কানেকশন ভেরিয়েবল $conn সরবরাহ করে

$message = '';

if(isset($_POST['reset_password'])){
    // ১. নিরাপত্তার জন্য ইনপুট চেক ও স্যানিটাইজ করা
    $otp = trim($_POST['otp']);
    $password = trim($_POST['password']);
    $confirm = trim($_POST['confirm_password']);

    // ২. প্রাথমিক যাচাই
    if(empty($_SESSION['reset_email'])){
        $message = "❌ Error: Please start the password reset process from the Forgot Password page.";
    } elseif($otp != ($_SESSION['reset_otp'] ?? '')){
        $message = "❌ Wrong OTP! Please check your email.";
    } elseif($password != $confirm){
        $message = "❌ Passwords do not match!";
    } elseif(strlen($password) < 6 || strlen($password) > 20) {
        $message = "❌ Password must be between 6 and 20 characters.";
    } else {
        // ৩. ডেটাবেস আপডেট (নিরাপদ পদ্ধতি)
        $email = $_SESSION['reset_email'];
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        
        // Prepared Statement ব্যবহার করে SQL Injection প্রতিরোধ করা
        $stmt = $conn->prepare("UPDATE users SET password=? WHERE email=?");
        $stmt->bind_param("ss", $hashed, $email);
        
        if($stmt->execute()){
            // ৪. সফল হলে সেশন ক্লিয়ার এবং বার্তা প্রদর্শন
            unset($_SESSION['reset_otp'], $_SESSION['reset_email']);
            $message = "✔ Password reset successful! <a href='login.php' style='color:#00FF7F; font-weight:bold;'>Login now</a>";
        } else {
            $message = "❌ Database update failed: " . $conn->error;
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Reset Password</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <meta name="viewport" content="width=device-width, initial-scale=1.0"> 
    <style>
        /* ⭐️ Full Screen & Responsive Base Styles */
        html, body {
            height: 100%; 
            margin: 0;
            padding: 0;
            overflow-x: hidden;
        }

        body {
            background: #171c26 !important;
            display:flex; 
            justify-content:center; 
            align-items:center; 
            min-height:100vh; /* ভার্টিকালি পূর্ণ স্ক্রিন নিশ্চিত করতে */
            color:white;
            /* ⭐️ নতুন: ছোট ডিভাইসে চারদিকে প্যাডিং */
            padding: 15px; 
        }

        /* ------------------ Custom Dark Theme Styles ------------------ */
        .card-dark {
            background: #1e2532 !important; /* কার্ড ব্যাকগ্রাউন্ড */
            border: 1px solid #405068;
            color: white; /* কার্ডের সব টেক্সট সাদা */
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.5);
            border-radius: 10px;
            /* ⭐️ নতুন: ছোট স্ক্রিনে পূর্ণ প্রশস্ততা নিশ্চিত করতে */
            max-width: 350px; 
            width: 100%; 
        }
        .form-control-dark {
            background-color: #2a3447; /* ইনপুট ফিল্ড ব্যাকগ্রাউন্ড */
            color: white;
            border-color: #405068;
        }
        .form-control-dark::placeholder {
            color: #b0b0b0; 
            opacity: 1;
        }
        .form-control-dark:focus {
            background-color: #2a3447;
            color: white;
            border-color: #4c9eff; /* ফোকাস বর্ডার রং */
            box-shadow: 0 0 0 0.25rem rgba(76, 158, 255, 0.25);
        }
        .btn-custom-blue {
            background-color: #4c9eff; /* কাস্টম নীল বাটন রং */
            border-color: #4c9eff;
            color: white;
            font-weight: bold;
            transition: background-color 0.3s;
        }
        .btn-custom-blue:hover {
            background-color: #3b7cd4; 
            border-color: #3b7cd4;
            color: white;
        }
        .alert-info {
            background-color: #2a3447; /* অ্যালার্ট ব্যাকগ্রাউন্ড */
            color: #4c9eff; /* অ্যালার্ট টেক্সট রং */
            border-color: #405068;
        }
        .text-center {
            color: white; /* নিশ্চিত করা হলো শিরোনাম সাদা থাকবে */
        }
    </style>
</head>
<body>

<div class="card p-4 card-dark">
    <h4 class="text-center mb-3">Reset Password</h4> 
    <?php if($message) echo "<div class='alert alert-info'>$message</div>"; ?>
    <form method="POST">
        <div class="mb-3">
            <label>OTP</label>
            <input type="text" name="otp" class="form-control form-control-dark" placeholder="Enter OTP" required>
        </div>
        <div class="mb-3">
            <label>New Password</label>
            <input type="password" name="password" class="form-control form-control-dark" placeholder="6–20 characters" required>
        </div>
        <div class="mb-3">
            <label>Confirm Password</label>
            <input type="password" name="confirm_password" class="form-control form-control-dark" placeholder="Confirm Password" required>
        </div>
        <button type="submit" name="reset_password" class="btn btn-custom-blue w-100">Reset Password</button>
    </form>
</div>

</body>
</html>