<?php
// ЁЯзй Step 1: Session start and login check
session_start();
$is_logged_in = isset($_SESSION['user_id']); // ржпржжрж┐ рж▓ржЧржЗржи ржХрж░рж╛ ржерж╛ржХрзЗ рждрж╛рж╣рж▓рзЗ true рж╣ржмрзЗ
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Aviator App | অনলাইন বেটিং ও ক্যাসিনো অ্যাপ</title>
<link rel="manifest" href="manifest.json">

<!-- ===== SEO ===== -->
<meta name="description" content="Aviator App অনলাইন বেটিং ও ক্যাসিনো অ্যাপ। ক্রিকেট, স্পোর্টস, ক্যাসিনো, স্লট ও লাইভ গেম খেলুন।">
<meta name="keywords" content="
অনলাইন বেটিং,
অনলাইন ক্যাসিনো,
বাংলাদেশ বেটিং সাইট,
ক্রিকেট বেটিং বাংলাদেশ,
লাইভ ক্যাসিনো,
স্লট গেম অনলাইন,
স্পোর্টস বেটিং,
মোবাইল ক্যাসিনো অ্যাপ,
Aviator App
">
<meta name="robots" content="index, follow">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
    body { background:#0d0f19; }
    .navbar-brand img{ height:40px; }
    .top-bar{ background:#1c1f2c; padding:10px; color:white; }
    .btn-orange{ background:#ff7a00; color:white; border-radius:20px; }
    .btn-blue{ background:#007bff; color:white; border-radius:20px; }
    .game-box{ background:#11131f; border-radius:10px; padding:20px; }
    .aviator-bg{ background:#bd0c2e; border-radius:10px; padding:40px; }

    /* Outer dark gradient card */
    .card-bg {
      background: linear-gradient(180deg, #0d1b29, #020d18 70%);
      border-radius: 22px;
      padding: 20px;
      box-shadow: 0px 0px 15px rgba(0,0,0,0.5);
    }

    /* Red aviator section */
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

    .login-btn {
      background: linear-gradient(180deg, #ff7b00, #ff4d00);
      padding: 10px 24px;
      border-radius: 25px;
      color: white;
      font-weight: 600;
      margin: 14px auto 20px auto;
      width: 85%;
      box-shadow: 0px 0px 10px rgba(255, 115, 0, 0.7);
      display: block;
      text-align: center;
      text-decoration: none;
    }
    .login-btn:hover { opacity: 0.9; }

    .glow-title {
      color: #97c9ff;
      font-weight: 600;
      text-shadow: 0px 0px 12px #4fa3ff;
    }

    .footer {
        background: #1c1f26;
        padding: 40px 20px 40px;
        color: #b8c0cc;
        font-family: 'Poppins', sans-serif;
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
    }

    .social-box a { color: #fff; transition: 0.3s; }
    .social-box a:hover { opacity: 0.7; }

    .footer-links {
        margin-top: 10px;
        display: flex;
        gap: 25px;
        flex-wrap: wrap;
        justify-content: center;
    }
    .footer-links a { color: #b8c0cc; font-size: 14px; transition: 0.3s; }
    .footer-links a:hover { color: #ffffff; }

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

    .footer-bottom { margin-top: 25px; display: flex; flex-direction: column; gap: 8px; align-items: center; font-size: 14px; }
    .footer-bottom .badge { width: 70px; }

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
    }
    .support-btn:hover { opacity:0.8; }

    @media (max-width: 480px) {
        .payment-row img { height: 22px; }
        .social-box { gap: 15px; padding: 10px 18px; }
    }
    
    /* প্রফেশনাল সেন্টারড পপ-আপ ডিজাইন */
#appPopup {
    display: none; /* JS দিয়ে শো হবে */
    position: fixed;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%); /* স্ক্রিনের ঠিক মাঝখানে রাখার জন্য */
    width: 85%;
    max-width: 340px;
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px); /* ঝাপসা ব্যাকগ্রাউন্ড ইফেক্ট */
    padding: 30px 20px;
    box-shadow: 0 20px 40px rgba(0,0,0,0.4);
    border-radius: 20px;
    z-index: 10000;
    text-align: center;
    border: 1px solid rgba(255,255,255,0.3);
    animation: zoomIn 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
}

@keyframes zoomIn {
    from { opacity: 0; transform: translate(-50%, -50%) scale(0.8); }
    to { opacity: 1; transform: translate(-50%, -50%) scale(1); }
}

#appPopup img {
    width: 80px;
    height: 80px;
    margin-bottom: 15px;
    border-radius: 15px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}

#appPopup h5 {
    font-weight: 700;
    color: #333;
    margin-bottom: 10px;
}

#appPopup p {
    font-size: 14px;
    color: #666;
    margin-bottom: 25px;
    line-height: 1.4;
}

/* প্রফেশনাল ইন্সটল বাটন */
#pwaInstallBtn {
    background: linear-gradient(135deg, #e91e63, #c2185b);
    color: white;
    border: none;
    padding: 12px 30px;
    border-radius: 12px;
    font-size: 16px;
    font-weight: 600;
    width: 100%;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(233, 30, 99, 0.3);
}

#pwaInstallBtn:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(233, 30, 99, 0.4);
}

/* ক্লোজ বাটন */
.btn-close-pwa {
    background: none;
    border: none;
    color: #888;
    margin-top: 15px;
    font-size: 14px;
    cursor: pointer;
    font-weight: 500;
}

.btn-close-pwa:hover {
    color: #333;
}
</style>
</head>
<body class="d-flex flex-column min-vh-100">

<main class="flex-grow-1">

<!-- NAVBAR -->
<nav class="navbar navbar-dark fixed-top" style="background:#11131f; padding:6px 0;">
	<div class="container-fluid d-flex justify-content-between align-items-center">
		<a class="navbar-brand d-flex align-items-center">
			<img src="image/logo.png" alt="" class="img-fluid" style="max-height:170px; width:100px;">
		</a>
		<div class="d-flex">
			<a href="signup.php" class="btn btn-orange me-2">REGISTER</a>
			<a href="login.php" class="btn btn-blue">LOGIN</a>
		</div>
	</div>
</nav>



<!-- GAME UI BOX (IMAGE SLIDER) -->
<div class="container mt-3">
<div id="gameSlider" class="carousel slide" data-bs-ride="carousel">
<div class="carousel-indicators">
<button type="button" data-bs-target="#gameSlider" data-bs-slide-to="0" class="active"></button>
<button type="button" data-bs-target="#gameSlider" data-bs-slide-to="1"></button>
<button type="button" data-bs-target="#gameSlider" data-bs-slide-to="2"></button>
</div>
<div class="carousel-inner rounded">
<div class="carousel-item active">
    <img src="image/1.gif" class="d-block w-100" alt="Slide 1" onclick="window.location='login.php';">
</div>
<div class="carousel-item">
    <img src="image/2.jpg" class="d-block w-100" alt="Slide 2" onclick="window.location='login.php';">
</div>
<div class="carousel-item">
    <img src="image/3.jpg" class="d-block w-100" alt="Slide 3" onclick="window.location='login.php';">
</div>
</div>
<button class="carousel-control-prev" type="button" data-bs-target="#gameSlider" data-bs-slide="prev">
<span class="carousel-control-prev-icon"></span>
</button>
<button class="carousel-control-next" type="button" data-bs-target="#gameSlider" data-bs-slide="next">
<span class="carousel-control-next-icon"></span>
</button>
</div>
</div>

<!-- OUR GAMES -->
<div class="card-bg w-full max-w-sm text-center mt-4 mx-auto">
    <h2 class="text-xl glow-title mb-3">Our Games</h2>
    <div class="image/aviator-box mb-4">
        <img src="image/aviator.png" class="aviator-img" onclick="window.location='login.php';" />
        <a href="image/login.php" class="login-btn">LOGIN</a>
    </div>
</div>

</main>

<!-- FOOTER -->
<footer class="footer mt-auto">
    <div class="footer-top text-center">
        <img src="image/logo.png" class="aviator-logo" alt="">
        <div class="social-box">
            <a href="#"><i class="fab fa-facebook-f"></i></a>
            <a href="#"><i class="fab fa-telegram-plane"></i></a>
            <a href="#"><i class="fab fa-youtube"></i></a>
            <a href="#"><i class="fab fa-twitter"></i></a>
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
        <img src="image/mastercard.png" alt="">
        <img src="image/visa.png" alt="">
        <img src="image/webmoney.png" alt="">
        <img src="image/upi.png" alt="">
    </div>
    <div class="footer-bottom text-center">
        <img src="logo_badge.png" class="badge" alt="">
        <p>Copyright ├В┬й Aviator App<br>Limited. All rights reserved.</p>
    </div>
     <a href="signup.php"><div class="support-btn" onclick="alert('Signup First!')">
        <i class="fas fa-headset"></i>
    </div></a>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <div id="appPopup">
        <p>সেরা গেমিং অভিজ্ঞতার জন্য অ্যাপটি ইন্সটল করুন</p>
        <button id="pwaInstallBtn">ইন্সটল করুন</button>
        <button onclick="closeAppPopup()">পরে</button>
    </div>
    
        <script>
        // ১. Service Worker Register
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('sw.js')
                .then(() => console.log("PWA Active"))
                .catch(err => console.log("PWA Error", err));
        }

        let deferredPrompt;
        const pwaBtn = document.getElementById('pwaInstallBtn');
        const appPopup = document.getElementById('appPopup');

        // ২. ইন্সটল করার যোগ্য হলে ইভেন্ট ফায়ার হবে
        window.addEventListener('beforeinstallprompt', (e) => {
            console.log("Install Prompt Ready");
            e.preventDefault();
            deferredPrompt = e;
            appPopup.style.display = 'block'; // পপআপ দেখাবে
        });

        // ৩. ইন্সটল বাটনে ক্লিক করলে
        pwaBtn.addEventListener('click', async () => {
            if (deferredPrompt) {
                deferredPrompt.prompt();
                const { outcome } = await deferredPrompt.userChoice;
                if (outcome === 'accepted') {
                    console.log('User accepted the install prompt');
                }
                deferredPrompt = null;
                appPopup.style.display = 'none';
            }
        });

        window.addEventListener('appinstalled', () => {
            console.log('App successfully installed');
            appPopup.style.display = 'none';
        });

        function closeAppPopup() {
            appPopup.style.display = 'none';
        }
    </script>
</body>
</html>
