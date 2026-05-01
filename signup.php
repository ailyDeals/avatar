<?php
// ================== DEBUG MODE ==================
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
// ================================================

session_start();
include 'db.php';

// ==================== CAPTCHA GENERATION ====================
function generateCaptcha() {
    return rand(10000, 99999);
}

if (!isset($_SESSION['captcha_code'])) {
    $_SESSION['captcha_code'] = generateCaptcha();
}

if (isset($_GET['refresh_captcha'])) {
    $_SESSION['captcha_code'] = generateCaptcha();
    header("Location: signup.php"); 
    exit;
}

// ==================== SIGNUP LOGIC ====================
$error = "";

if (isset($_POST['signup'])) {
    
    $email = trim($_POST['email'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $phone = trim($_POST['phone'] ?? '');
    $captcha_input = $_POST['captcha_input'] ?? '';

    // VALIDATION
    if ($captcha_input != $_SESSION['captcha_code']) {
        $error = "❌ Security Code Incorrect!";
        $_SESSION['captcha_code'] = generateCaptcha(); 
    } 
    elseif ($password !== $confirm_password) {
        $error = "❌ Passwords do not match!";
    }
    elseif (!preg_match('/^[0-9]{11}$/', $phone)) {
        $error = "❌ Phone must be 11 digits (e.g., 01712345678)!";
    }
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "❌ Invalid Email format!";
    }
    else {
        // DB CHECKS
        $phone_full = "+88" . $phone;
        $hashed = password_hash($password, PASSWORD_DEFAULT);

        $stmt_check = $conn->prepare("SELECT id FROM users WHERE username=? OR phone=? OR email=?");
        $stmt_check->bind_param("sss", $username, $phone_full, $email);
        $stmt_check->execute();
        $stmt_check->store_result();

        if ($stmt_check->num_rows > 0) {
            $error = "❌ User, Phone, or Email already registered!";
            $stmt_check->close();
        } else {
            $stmt_check->close();
            
            $sql = "INSERT INTO users(username, password, phone, email) VALUES(?, ?, ?, ?)";
            $stmt_insert = $conn->prepare($sql);
            $stmt_insert->bind_param("ssss", $username, $hashed, $phone_full, $email);

            if ($stmt_insert->execute()) {
                $_SESSION['user_logged_in'] = true;
                $_SESSION['username'] = $username;
                $_SESSION['user_id'] = $stmt_insert->insert_id;
                unset($_SESSION['captcha_code']);
                $stmt_insert->close();
                header("Location: dashboard.php");
                exit;
            } else {
                $error = "❌ Signup Failed: " . $conn->error;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Official Registration</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<meta name="viewport" content="width=device-width, initial-scale=1.0"> 
<style>
    body {
        background: radial-gradient(circle at top, #0f2027, #203a43, #2c5364);
        background-attachment: fixed;
        display: flex;
        justify-content: center;
        align-items: center;
        min-height: 100vh;
        font-family: 'Poppins', sans-serif;
        margin: 0;
        padding: 20px;
    }

    .signup-card {
        width: 100%;
        max-width: 440px;
        background: rgba(10, 15, 25, 0.98);
        padding: 35px;
        border-radius: 20px;
        color: #fff;
        box-shadow: 0 20px 50px rgba(0,0,0,0.7);
        border: 1px solid rgba(255, 255, 255, 0.1);
    }

    .logo-container {
        text-align: center;
        margin-bottom: 15px;
    }

    .logo-img {
        max-width: 130px;
        height: auto;
    }

    .trusted-badge {
        font-size: 10px;
        background: #28a745;
        color: white;
        padding: 2px 12px;
        border-radius: 20px;
        text-transform: uppercase;
        letter-spacing: 1px;
        display: inline-block;
        margin-bottom: 15px;
    }

    h4 {
        font-weight: 700;
        margin-bottom: 5px;
        color: #fff;
    }

    label {
        font-size: 0.85rem;
        color: #cbd5e0;
        margin-bottom: 5px;
        margin-top: 12px;
        display: block;
    }

    .form-control {
        background: #161e2e;
        border: 1px solid #334155;
        color: #fff;
        padding: 12px;
        border-radius: 10px;
        font-size: 0.95rem;
    }

    .form-control:focus {
        background: #161e2e;
        color: #fff;
        border-color: #ffcc48;
        box-shadow: 0 0 0 2px rgba(255, 204, 72, 0.2);
    }

    /* Input Group with Eye Icon */
    .password-wrapper {
        position: relative;
    }
    .password-wrapper .toggle-eye {
        position: absolute;
        right: 15px;
        top: 50%;
        transform: translateY(-50%);
        cursor: pointer;
        color: #888;
        z-index: 10;
    }
    .password-wrapper .toggle-eye:hover {
        color: #ffcc48;
    }

    .input-group-text {
        background: #334155;
        border: 1px solid #334155;
        color: #ffcc48;
        font-weight: bold;
        border-radius: 10px 0 0 10px;
    }

    .btn-signup { 
        width: 100%; 
        background: linear-gradient(45deg, #ffcc48, #d4af37);
        border: none; 
        padding: 14px; 
        font-weight: 700;
        color: #000;
        border-radius: 10px;
        margin-top: 25px;
        transition: 0.3s;
        text-transform: uppercase;
    }

    .btn-signup:hover {
        transform: scale(1.02);
        box-shadow: 0 5px 15px rgba(255, 204, 72, 0.4);
    }

    /* CAPTCHA STYLING */
    .captcha-row {
        display: flex;
        gap: 10px;
        margin-top: 5px;
    }

    .captcha-display {
        background: #f8f9fa;
        color: #1a202c;
        font-weight: 800;
        font-size: 26px;
        letter-spacing: 10px;
        text-align: center;
        flex: 1;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-family: 'Verdana', sans-serif;
        user-select: none;
        border: 2px solid #334155;
    }

    .refresh-btn {
        background: #334155;
        color: #fff;
        width: 50px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 8px;
        text-decoration: none;
        font-size: 20px;
    }

    .text-link {
        color: #ffcc48;
        text-decoration: none;
        font-size: 0.9rem;
    }
</style>
</head>

<body>

<div class="signup-card">
    <div class="logo-container">
        <img src="image/logo.png" alt="Logo" class="logo-img">
        <br>
        <span class="trusted-badge">✓ Verified & Secure</span>
        <h4>Registration</h4>
    </div>

    <?php if($error): ?>
        <div class="alert alert-danger py-2 text-center" style="font-size: 0.85rem;"><?= $error ?></div>
    <?php endif; ?>

    <form method="POST">

        <label>Email Address</label>
        <input type="email" name="email" class="form-control" required placeholder="name@gmail.com"
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">

        <label>Username</label>
        <input type="text" name="username" class="form-control" required placeholder="User123"
               value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">

        <label>Password</label>
        <div class="password-wrapper">
            <input type="password" name="password" id="password" class="form-control" required>
            <i class="fa-solid fa-eye toggle-eye" onclick="togglePassword('password', this)"></i>
        </div>

        <label>Confirm Password</label>
        <div class="password-wrapper">
            <input type="password" name="confirm_password" id="confirm_password" class="form-control" required>
            <i class="fa-solid fa-eye toggle-eye" onclick="togglePassword('confirm_password', this)"></i>
        </div>

        <label>Phone Number</label>
        <div class="input-group">
            <span class="input-group-text">+88</span>
            <input type="number" name="phone" class="form-control" required placeholder="01XXXXXXXXX"
                   value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
        </div>

        <label>Security Code</label>
        <div class="captcha-row">
            <div class="captcha-display">
                <?= $_SESSION['captcha_code'] ?>
            </div>
            <a href="signup.php?refresh_captcha=1" class="refresh-btn">↻</a>
        </div>
        <input type="number" name="captcha_input" class="form-control mt-2" placeholder="Type numbers above" required>

        <button type="submit" name="signup" class="btn-signup">REGISTER NOW</button>

        <div class="text-center mt-4">
            <span style="color:#aaa; font-size:0.85rem;">Already have an account?</span> 
            <a href="login.php" class="text-link">Login Here</a>
        </div>

    </form>
</div>

<script>
function togglePassword(inputId, icon) {
    const input = document.getElementById(inputId);
    if (input.type === "password") {
        input.type = "text";
        icon.classList.remove("fa-eye");
        icon.classList.add("fa-eye-slash");
    } else {
        input.type = "password";
        icon.classList.remove("fa-eye-slash");
        icon.classList.add("fa-eye");
    }
}
</script>

</body>
</html>