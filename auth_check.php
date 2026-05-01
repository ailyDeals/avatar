<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include "db.php"; // আপনার ডাটাবেস কানেকশন ফাইল

// যদি ইউজার ইতিমধ্যে লগইন করা না থাকে, তবে কুকি চেক করুন
if (!isset($_SESSION['user_logged_in'])) {
    
    if (isset($_COOKIE['remember_me'])) {
        $token = $_COOKIE['remember_me'];

        // কুকি ভ্যালিড কিনা চেক করা
        $stmt = $conn->prepare("SELECT id FROM users WHERE remember_token = ? AND token_expiry > NOW()");
        $stmt->bind_param("s", $token);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows === 1) {
            // ভ্যালিড টোকেন পাওয়া গেছে, সেশন সেট করুন
            $stmt->bind_result($user_id);
            $stmt->fetch();
            
            $_SESSION['user_logged_in'] = true;
            $_SESSION['user_id'] = $user_id;

            // (অপশনাল) টোকেন রিনিউ করা যেতে পারে এখানে, তবে এখনকার জন্য এটি যথেষ্ট
        } else {
            // টোকেন ইনভ্যালিড বা মেয়াদ শেষ, লগইন পেজে পাঠান
            header("Location: login.php");
            exit;
        }
        $stmt->close();
    } else {
        // সেশন নেই এবং কুকিও নেই -> লগইন পেজে পাঠান
        header("Location: login.php");
        exit;
    }
}
?>