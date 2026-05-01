<?php
session_start();
// ডেটাবেস কানেকশন ফাইল নিশ্চিত করুন
include 'db.php'; 

// Default balance initialization
$user_balance = 0;

// Fetch balance if user is logged in
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];

    // Fetch balance from DB
    $stmt = $conn->prepare("SELECT balance FROM users WHERE id = ?");
    // Check if statement preparation was successful
    if ($stmt) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $stmt->bind_result($balance);
        if ($stmt->fetch()) {
            $user_balance = $balance;
        }
        $stmt->close();
    } 
    // Note: Add error handling for $conn->prepare failure in a real app
}
?>
<?php
include "auth_check.php"; 

// ইউজার আইডি নেওয়া
$user_id = $_SESSION['user_id'];

// ডাটাবেস থেকে লেটেস্ট ব্যালেন্স বের করা
$stmt = $conn->prepare("SELECT balance FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($balance);
$stmt->fetch();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Aviator Game Dashboard</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
    /* ------------------ Base & Global Styles ------------------ */
    :root {
        --navbar-height: 58px; 
    }
    html, body {
        height: 100%;
        margin: 0;
        padding: 0;
    }
    body { 
        background:#0d0f19; 
        color: #e0e0e0; 
        padding-top: var(--navbar-height); 
    }
    a { text-decoration: none; }
    
    /* ------------------ Navbar Styles ------------------ */
    .navbar {
        background:#11131f !important; 
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.4);
        padding: 6px 0;
    }
    .navbar-brand img{ 
        height: 40px; 
        width: auto;
    }
    
    /* Buttons */
    .btn-orange{ 
        background:#ff7a00; 
        color:white; 
        border-radius:20px; 
        font-weight: 600;
        padding: 6px 14px;
        line-height: 1.5;
    }
    .btn-blue{ 
        background:#007bff; 
        color:white; 
        border-radius:20px; 
        font-weight: 600;
        padding: 6px 14px;
        line-height: 1.5;
    }
    
    /* Balance Display (Integrated into Navbar) */
    .balance-display {
        color: #fff;
        font-weight: bold;
        padding: 5px 12px;
        font-size: 1rem;
        border: 1px solid #ff7a00;
        border-radius: 20px;
        background: #1c1f2c;
        display: flex;
        align-items: center;
        margin-right: 10px;
        line-height: 1.2;
    }
    
    /* Navbar Toggler Icon Fix */
    .navbar-toggler {
        border: none;
        padding: 0;
    }
    .navbar-toggler-icon i {
        font-size: 24px;
        line-height: 1;
        display: block;
        padding: 5px; 
    }

    /* ------------------ Content Styles ------------------ */
    .card-bg { 
        background: linear-gradient(180deg, #0d1b29, #020d18 70%); 
        border-radius: 22px; 
        padding: 20px; 
        box-shadow: 0px 0px 15px rgba(0,0,0,0.5); 
        max-width: 400px; 
        margin: 0 auto; 
    }
    .glow-title { 
        color: #97c9ff; 
        font-weight: 600; 
        text-shadow: 0px 0px 12px #4fa3ff; 
    }
    .aviator-box { 
        background: #09519e; 
        background-image: url('images/aviator-bg-rays.png'); 
        background-size: cover; 
        border-radius: 16px; 
        padding: 0; 
        overflow: hidden; 
    }
    .aviator-img { 
        width: 100%; 
        display: block; 
        cursor: pointer; 
    }

    /* ------------------ Footer & Utility Styles ------------------ */
    .footer { 
        background: #1c1f26; 
        padding: 40px 20px 40px; 
        color: #b8c0cc; 
    }
    .aviator-logo { width: 160px; margin-bottom: 30px; }
    .social-box { 
        background: #0d4a9f; 
        padding: 12px 25px; 
        border-radius: 30px; 
        display: inline-flex; 
        gap: 22px; 
        font-size: 20px; 
        margin-bottom: 25px; 
        flex-wrap: wrap; 
        justify-content: center;
    }
    .payment-row { 
        background: #0b3a7a; 
        padding: 12px 0; 
        margin-top: 40px; 
        display: flex; 
        justify-content: center; 
        flex-wrap: wrap; 
        gap: 30px; 
    }
    .payment-row img { height: 28px; }

    /* Support Button (Floating) */
    .support-btn { 
        position: fixed; 
        right: 20px; 
        bottom: 25px; 
        width: 60px; 
        height: 60px; 
        background: #0d73ff; 
        color: white; 
        border-radius: 50%; 
        display: flex; 
        align-items: center; 
        justify-content: center; 
        font-size: 26px; 
        box-shadow: 0 0 12px rgba(0,0,0,0.4); 
        cursor: pointer; 
        z-index: 1030; 
    }
    
    /* ------------------- Support Modal Styles ------------------- */
    .support-modal .modal-content {
        background-color: #1e2532; 
        color: white;
        border-radius: 10px;
    }
    .btn-close-white { filter: invert(1); } /* Dark button close icon for dark modal */
    .support-option {
        display: flex;
        align-items: center;
        padding: 15px;
        margin-bottom: 10px;
        border-radius: 8px;
        transition: background-color 0.3s;
        font-weight: bold;
        color: white; 
        text-decoration: none;
    }
    .support-option:hover {
        opacity: 0.9;
    }
    .support-option i {
        font-size: 24px;
        margin-right: 15px;
    }
    .telegram-bg { background-color: #0088cc; }
    .whatsapp-bg { background-color: #25d366; }

    /* ------------------ Responsiveness ------------------ */
    @media (min-width: 768px) {
        .desktop-balance-display {
            display: block !important;
            color: #fff;
            font-weight: bold;
            font-size: 1.1rem;
            margin-right: 15px; 
            padding: 5px 10px;
            border-bottom: 2px solid #ff7a00;
        }
        .mobile-balance-display {
            display: none !important;
        }
    }
    
    @media (max-width: 480px) {
        .btn-orange, .btn-blue {
            font-size: 0.7rem; 
            padding: 5px 10px; 
        }
        .balance-display {
            font-size: 0.85rem;
            padding: 4px 10px;
        }
         .support-btn {
             width: 50px;
             height: 50px;
             font-size: 22px;
        }
    }
</style>
</head>
<body class="d-flex flex-column min-vh-100">

<main class="flex-grow-1">

<nav class="navbar navbar-dark fixed-top">
    <div class="container-fluid d-flex justify-content-between align-items-center">
        <a class="navbar-brand" href="_aviatorapp_19279380.apk">
            <img src="image/logo.png" alt="Logo">
        </a>
        
        <div class="d-flex align-items-center">
            
            <div class="desktop-balance-display d-none d-md-block">
                <i class="fas fa-wallet me-1" style="color:#ff7a00"></i>
                <span><?php echo number_format($user_balance, 2); ?> BDT</span>
            </div>

            <div class="balance-display mobile-balance-display d-md-none">
                <i class="fas fa-wallet me-1" style="color:#ff7a00"></i>
                <span><?php echo number_format($user_balance, 2); ?></span>
            </div>

            <a href="deposit.php" class="btn btn-orange me-2">DEPOSIT</a>
            <a href="withdraw.php" class="btn btn-blue">WITHDRAW</a>
            
            <button class="navbar-toggler ms-2" type="button">
                <a href="profile.php" style="text-decoration:none;" aria-label="Profile">
                    <span class="navbar-toggler-icon"><i class="fa fa-bars" style="color:#fff"></i></span>
                </a>
            </button>
        </div>
    </div>
</nav>

<div class="container mt-3">
    <div id="gameSlider" class="carousel slide" data-bs-ride="carousel">
        <div class="carousel-indicators">
            <button type="button" data-bs-target="#gameSlider" data-bs-slide-to="0" class="active"></button>
            <button type="button" data-bs-target="#gameSlider" data-bs-slide-to="1"></button>
            <button type="button" data-bs-target="#gameSlider" data-bs-slide-to="2"></button>
        </div>
        <div class="carousel-inner rounded">
            <div class="carousel-item active">
                <img src="image/1.gif" class="d-block w-100" style="max-height: 200px; object-fit: cover;" alt="Slide 1">
            </div>
            <div class="carousel-item">
                <img src="image/2.jpg" class="d-block w-100" style="max-height: 200px; object-fit: cover;" alt="Slide 2">
            </div>
            <div class="carousel-item">
                <img src="image/3.jpg" class="d-block w-100" style="max-height: 200px; object-fit: cover;" alt="Slide 3">
            </div>
        </div>
    </div>
</div>

<div class="container mb-5">
    <div class="card-bg text-center mt-4">
        <h2 class="glow-title mb-3" style="font-size: 1.5rem;">Our Games</h2>
        <div class="aviator-box mb-4">
            <a href="game/aviator.php"><img src="image/aviator.png" class="aviator-img" alt="Aviator Game"/></a>
        </div>
    </div>
</div>

</main>



<footer class="footer mt-auto">
    <div class="footer-top text-center">
        <img src="image/logo.png" class="aviator-logo" alt="Logo">
        <div class="social-box">
            <a href="#" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
            <a href="#" aria-label="Telegram"><i class="fab fa-telegram-plane"></i></a>
            <a href="#" aria-label="YouTube"><i class="fab fa-youtube"></i></a>
            <a href="#" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
        </div>
        <div class="footer-links">
            <a href="#">About us</a>
            <a href="#">The rules</a>
            <a href="#">Contacts</a>
            <a href="#">Affiliate program</a>
            <a href="#">FAQ</a>
        </div>
    </div>
    <div class="payment-row text-center">
        <img src="image/mastercard.png" alt="Mastercard">
        <img src="image/visa.png" alt="Visa">
        <img src="image/webmoney.png" alt="Webmoney">
        <img src="image/upi.png" alt="UPI">
    </div>
    <div class="footer-bottom text-center">
        <img src="logo_badge.png" class="badge" alt="Badge" style="width: 50px; margin-top: 15px;">
        <p>Copyright © Aviator App<br>Limited. All rights reserved.</p>
    </div>
</footer>

<div class="modal fade support-modal" id="supportModal" tabindex="-1" aria-labelledby="supportModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header border-0">
        <h5 class="modal-title" id="supportModalLabel">Select Support Channel</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body pt-0">
        <p class="text-center text-muted">Choose your preferred way to contact us.</p>

        <a href="https://t.me/Aviatortriksbd005" class="support-option telegram-bg mb-3" target="_blank">
            <i class="fab fa-telegram-plane"></i>
            <span>Telegram Support</span>
        </a>

        <a href="https://wa.me/8801346314803" class="support-option whatsapp-bg" target="_blank">
            <i class="fab fa-whatsapp"></i>
            <span>WhatsApp Support</span>
        </a>

      </div>
      <div class="modal-footer border-0">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>


<!--Start of Tawk.to Script-->
<script type="text/javascript">
var Tawk_API=Tawk_API||{}, Tawk_LoadStart=new Date();
(function(){
var s1=document.createElement("script"),s0=document.getElementsByTagName("script")[0];
s1.async=true;
s1.src='https://embed.tawk.to/692a5633b154901962a52712/1jb6m1fan';
s1.charset='UTF-8';
s1.setAttribute('crossorigin','*');
s0.parentNode.insertBefore(s1,s0);
})();
</script>
<!--End of Tawk.to Script-->
</body>
</html>