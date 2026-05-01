<?php
session_start();
include "db.php"; // Must include $conn database connection

// Helper function to generate a secure random token
function generateRememberToken() {
    // Generates a 64-character hex string (32 bytes)
    return bin2hex(random_bytes(32)); 
}

// ----------------------------------------------------
// 1. CHECK FOR EXISTING SESSION
// ----------------------------------------------------
if (isset($_SESSION['user_logged_in']) && $_SESSION['user_logged_in'] === true) {
    header("Location: dashboard.php");
    exit;
}

// ----------------------------------------------------
// 2. CHECK FOR "REMEMBER ME" COOKIE (Auto-Login)
// ----------------------------------------------------
if (isset($_COOKIE['remember_me'])) {
    $token = $_COOKIE['remember_me'];
    // Check if the token exists and is not expired
    $stmt = $conn->prepare("SELECT id FROM users WHERE remember_token = ? AND token_expiry > NOW()");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows === 1) {
        // Token is valid, log the user in
        $stmt->bind_result($user_id);
        $stmt->fetch();
        $_SESSION['user_logged_in'] = true;
        $_SESSION['user_id'] = $user_id;
        
        // Optional Security: Re-issue a new token (Token Rotation)
        $new_token = generateRememberToken();
        $expiry_timestamp = time() + (24 * 60 * 60); // 24 hours from now
        $expiry_datetime = date('Y-m-d H:i:s', $expiry_timestamp);
        
        $update_stmt = $conn->prepare("UPDATE users SET remember_token = ?, token_expiry = ? WHERE id = ?");
        $update_stmt->bind_param("ssi", $new_token, $expiry_datetime, $user_id);
        $update_stmt->execute();
        $update_stmt->close();

        // Set the new token cookie (secure, HTTP-only)
        setcookie('remember_me', $new_token, $expiry_timestamp, "/", "", true, true);
        
        header("Location: dashboard.php");
        exit;
    }
    $stmt->close();
    
    // If invalid token found, clear the old cookie
    setcookie('remember_me', '', time() - 3600, "/");
}

$error = null; // Initialize error variable

// ----------------------------------------------------
// 3. HANDLE POST LOGIN REQUEST
// ----------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    // User check query
    $stmt = $conn->prepare("SELECT id, password FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $stmt->bind_result($user_id, $hash_pass);
        $stmt->fetch();

        if (password_verify($password, $hash_pass)) {
            // SUCCESSFUL LOGIN
            $_SESSION['user_logged_in'] = true;
            $_SESSION['user_id'] = $user_id;
            
            // --- REMEMBER ME LOGIC ---
            $token = generateRememberToken();
            $expiry_timestamp = time() + (24 * 60 * 60); 
            $expiry_datetime = date('Y-m-d H:i:s', $expiry_timestamp); 

            // 1. Update DB
            $update_stmt = $conn->prepare("UPDATE users SET remember_token = ?, token_expiry = ? WHERE id = ?");
            $update_stmt->bind_param("ssi", $token, $expiry_datetime, $user_id);
            $update_stmt->execute();
            $update_stmt->close();

            // 2. Set Cookie
            setcookie('remember_me', $token, $expiry_timestamp, "/", "", true, true);
            // --- END REMEMBER ME LOGIC ---

            header("Location: dashboard.php");
            exit;
        } else {
            $error = "Wrong Password!";
        }
    } else {
        $error = "User Not Found!";
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">

<style>
body {
    background: url('images/bg-dark.jpg') center center/cover no-repeat fixed;
    background-color: #0a0f1a;
    font-family: "Inter", sans-serif;
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
}
.login-card {
    width: 100%;
    max-width: 380px;
    background-color: #0f1724;
    border: 1px solid rgba(255,255,255,0.05);
    border-radius: 10px;
    padding: 28px;
    color: #fff;
    box-shadow: 0 0 15px rgba(0,0,0,0.3);
}
.login-card .logo {
    display: flex;
    justify-content: center;
    margin-bottom: 16px;
}
.login-card .logo img {
    height: 60px;
}
.login-card h4 {
    text-align: center;
    margin-bottom: 20px;
    color: #ffcc48;
    font-weight: 700;
}

/* --- START OF UPDATED INPUT CSS --- */

.form-control {
    background-color: #141b2c !important;
    border: 1px solid rgba(255,255,255,0.08);
    color: #ffffff !important; /* Force White Text */
}

.form-control:focus {
    background-color: #141b2c !important;
    border-color: #ffcc48;
    box-shadow: none;
    color: #ffffff !important; /* Ensure text remains white on focus */
}

/* Fix for Chrome/Browser Autofill making text black */
input:-webkit-autofill,
input:-webkit-autofill:hover, 
input:-webkit-autofill:focus, 
input:-webkit-autofill:active {
    -webkit-box-shadow: 0 0 0 30px #141b2c inset !important; /* Matches background color */
    -webkit-text-fill-color: #ffffff !important; /* Forces text to be white */
    transition: background-color 5000s ease-in-out 0s;
}

.form-control::placeholder {
    color: #6c757d; /* Optional: Placeholder color */
    opacity: 1;
}

/* --- END OF UPDATED INPUT CSS --- */

.btn-login {
    width: 100%;
    background-color: #ffcc48;
    border: none;
    color: #000;
    font-weight: 600;
    padding: 10px;
    border-radius: 5px;
}
.btn-login:hover {
    background-color: #e5b930;
}
.text-muted {
    color: #9ca3af !important;
}
.link-signup {
    color: #ffcc48;
    text-decoration: none;
}
.link-signup:hover {
    text-decoration: underline;
}
.error-msg {
    background: rgba(255,0,0,0.1);
    color: #ff7b7b;
    padding: 8px 10px;
    border-radius: 6px;
    margin-bottom: 10px;
    text-align: center;
}
.form-check-label {
    color: #9ca3af !important;
}
</style>
</head>
<body>

<div class="login-card">
    <div class="logo">
        <img src="image/logo.png" alt="Logo">
    </div>
    <h4>Login</h4>

    <?php if(!empty($error)): ?>
        <div class="error-msg"><?php echo $error; ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="mb-3">
            <label class="form-label">Username</label>
            <input type="text" name="username" class="form-control" placeholder="4–16 Characters or Number" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" placeholder="6–20 characters" required>
            
            <div class="form-check mt-2 mb-2">
                <input class="form-check-input" type="checkbox" name="remember_me" id="rememberMeCheckbox" checked disabled>
                <label class="form-check-label text-muted" for="rememberMeCheckbox" style="font-size:14px;">
                    Keep me logged in for 24 hours (Always On)
                </label>
            </div>
            <div class="text-end mt-1">
                <a href="forgot_password.php" class="text-muted" style="font-size:13px;">Forgot password?</a>
            </div>
        </div>
        <button type="submit" class="btn-login">Login</button>
    </form>

    <div class="text-center mt-3 text-muted" style="font-size:14px;">
        Do not have an account? 
        <a href="signup.php" class="link-signup">Sign up</a>
    </div>
</div>

</body>
</html>