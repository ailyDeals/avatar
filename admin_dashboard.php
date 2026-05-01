<?php
session_start();
include "../db.php"; // database connection

// =====================
// 🔐 Admin Login / Auth
// =====================
if (!isset($_SESSION['admin_logged_in'])) {
    if (!isset($_SERVER['PHP_AUTH_USER'])) {
        header('WWW-Authenticate: Basic realm="Admin Area"');
        header('HTTP/1.0 401 Unauthorized');
        exit("🔒 Access Denied");
    }
    $auth_user = $_SERVER['PHP_AUTH_USER'];
    $auth_pass = $_SERVER['PHP_AUTH_PW'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE username=? AND role='admin'");
    $stmt->bind_param("s", $auth_user);
    $stmt->execute();
    $res = $stmt->get_result();
    $admin = $res->fetch_assoc();

    if (!$admin || !password_verify($auth_pass, $admin['password'])) {
        header('HTTP/1.0 401 Unauthorized');
        exit("❌ Invalid credentials.");
    }
    $_SESSION['admin_logged_in'] = true;
    $_SESSION['admin_user'] = $auth_user;
} else {
    $auth_user = $_SESSION['admin_user'];
}

// Logout
if(isset($_GET['logout'])){
    session_destroy();
    header("Location: admin_dashboard.php");
    exit;
}

// =====================
// ➕ Add Admin / User
// =====================
if(isset($_POST['add_admin'])){
    $username = $_POST['username'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $phone = $_POST['phone'] ?? '';
    $email = $_POST['email'] ?? '';
    $stmt = $conn->prepare("INSERT INTO users(username,password,role,balance,phone,email) VALUES(?,?,'admin',0,?,?)");
    $stmt->bind_param("ssss", $username, $password, $phone, $email);
    $stmt->execute();
}

if(isset($_POST['add_user'])){
    $username = $_POST['username'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $phone = $_POST['phone'] ?? '';
    $email = $_POST['email'] ?? '';
    $stmt = $conn->prepare("INSERT INTO users(username,password,role,balance,phone,email) VALUES(?,?,'user',0,?,?)");
    $stmt->bind_param("ssss", $username, $password, $phone, $email);
    $stmt->execute();
}

// =====================
// 🗑 Delete User
// =====================
if(isset($_GET['delete_user'])){
    $uid = intval($_GET['delete_user']);
    $conn->query("DELETE FROM users WHERE id=$uid");
    header("Location: admin_dashboard.php?tab=users"); 
    exit;
}

// =====================
// ✅ / ❌ Transactions (Logic Fixed: Refund on Reject)
// =====================
if(isset($_GET['action']) && isset($_GET['id'])){
    $action = $_GET['action'];
    $tx_id = intval($_GET['id']);
    $tx = $conn->query("SELECT * FROM transactions WHERE id=$tx_id")->fetch_assoc();
    if($tx && $tx['status']=='pending'){
        $user_id = $tx['user_id'];
        $amount = $tx['amount'];
        $type = $tx['type'];
        if($action=='approve'){
            $conn->query("UPDATE transactions SET status='approved' WHERE id=$tx_id");
            if($type=='deposit') $conn->query("UPDATE users SET balance=balance+$amount WHERE id=$user_id");
        } elseif($action=='reject'){
            $conn->query("UPDATE transactions SET status='rejected' WHERE id=$tx_id");
            // 💰 Withdraw রিজেক্ট করলে ইউজারের ব্যালেন্সে টাকা ফেরত যাবে
            if($type=='withdraw') $conn->query("UPDATE users SET balance=balance+$amount WHERE id=$user_id");
        }
    }
    header("Location: admin_dashboard.php?tab=transactions");
    exit;
}

// =====================
// Delete Transaction (Fixed)
// =====================
if(isset($_GET['delete_tx'])){
    $tid = intval($_GET['delete_tx']);
    $conn->query("DELETE FROM transactions WHERE id=$tid");
    header("Location: admin_dashboard.php?tab=transactions");
    exit;
}

// =====================
// Update Payment Numbers
// =====================
$msg = '';
if($_SERVER['REQUEST_METHOD']=='POST' && isset($_POST['numbers'])){
    foreach($_POST['numbers'] as $method=>$number){
        $stmt = $conn->prepare("UPDATE payment_numbers SET number=? WHERE method=?");
        $stmt->bind_param("ss",$number,$method);
        $stmt->execute();
    }
    $msg = "✅ Payment numbers updated successfully!";
}

// =====================
// Fetch Data (Search & Tabs Fixed)
// =====================
$search_term = trim($_GET['user_search'] ?? '');
$user_query_sql = "SELECT id, username, role, balance, phone, email FROM users ORDER BY id DESC";
if (!empty($search_term)) {
    $search_sql = $conn->real_escape_string($search_term);
    $user_query_sql = "SELECT id, username, role, balance, phone, email FROM users WHERE username LIKE '%$search_sql%' OR phone LIKE '%$search_sql%' OR email LIKE '%$search_sql%' ORDER BY id DESC";
}
$users = $conn->query($user_query_sql); 
$admins = $conn->query("SELECT id, username, phone, email FROM users WHERE role='admin' ORDER BY id DESC");
$transactions = $conn->query("SELECT t.id,u.username,t.type,t.amount,t.status,t.created_at,t.method,t.trxid FROM transactions t JOIN users u ON t.user_id=u.id ORDER BY t.created_at DESC");
$methods = $conn->query("SELECT * FROM payment_numbers ORDER BY id ASC");
$total_users = $conn->query("SELECT COUNT(*) as c FROM users WHERE role='user'")->fetch_assoc()['c'];
$total_tx = $conn->query("SELECT COUNT(*) as c FROM transactions")->fetch_assoc()['c'];
$total_balance = $conn->query("SELECT SUM(balance) as total FROM users WHERE role='user'")->fetch_assoc()['total'];

?>
<!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin Dashboard</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<style>
:root {
    --bg-dark-primary: #1E1E2D; --bg-dark-secondary: #27293D; --text-white: #FFFFFF;
    --text-muted: #ADB5BD; --accent-blue: #007BFF; --accent-green: #28A745;
    --accent-red: #DC3545; --input-bg: #15151F; --border-color: #343A40;
    --font-family: 'Arial', sans-serif;
}
body { background: var(--bg-dark-primary); font-family: var(--font-family); color: var(--text-white); }
.container { max-width: 1300px; }
h2, h5 { color: var(--accent-blue); font-weight: bold; }
.card { border-radius: 8px; box-shadow: 0 4px 15px rgba(0, 0, 0, 0.5); background-color: var(--bg-dark-secondary); border: 1px solid var(--accent-blue); }
.card strong { font-size: 1.5rem; color: var(--text-white); }
.nav-tabs { border-bottom: 2px solid var(--accent-blue); }
.nav-link { color: var(--text-white); border: none; }
.nav-link.active { background-color: var(--accent-blue) !important; color: var(--text-white) !important; font-weight: bold; }
.table { background-color: var(--bg-dark-secondary); color: var(--text-white); border: 1px solid var(--border-color); }
.table-dark { background-color: var(--bg-dark-primary); color: var(--text-white); border-bottom: 2px solid var(--accent-blue); }
.form-control, .form-select { background-color: var(--input-bg); border: 1px solid var(--border-color); color: var(--text-white); }
.btn-primary { background-color: var(--accent-blue); border-color: var(--accent-blue); color: var(--text-white); font-weight: 700; }
.btn-warning { background-color: #FFC107; border-color: #FFC107; color: var(--bg-dark-primary) !important; font-weight: 700; }
.messenger-box { max-height: 400px; overflow-y: auto; background: var(--input-bg); border: 1px solid var(--accent-blue); padding: 15px; border-radius: 8px; color: var(--text-white); }
.messenger-message { padding: 8px 12px; margin-bottom: 8px; border-radius: 10px; max-width: 80%; color: var(--text-white); }
.messenger-message.admin { background: var(--accent-blue); margin-left: auto; text-align: right; }
.messenger-message.user { background: #6C757D; text-align: left; }
</style>
</head>
<body>
<div class="container py-4">

<h2 class="mb-4 text-center">
    <i class="fas fa-lock me-2"></i> 💼 Admin Dashboard 
    <a href="admin_dashboard.php" class="btn btn-outline-info btn-sm ms-2"><i class="fas fa-sync-alt"></i> Refresh</a>
</h2>

<div class="text-end mb-3">
Logged in as <strong><?= htmlspecialchars($auth_user) ?></strong> 
<a href="?logout=1" class="btn btn-warning btn-sm ms-2"><i class="fas fa-sign-out-alt"></i> Logout</a>
</div>

<?php if($msg): ?><div class="alert alert-success"><?= $msg ?></div><?php endif; ?>

<ul class="nav nav-tabs mb-3" id="adminTabs" role="tablist">
  <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#dashboard"><i class="fas fa-chart-line"></i> Dashboard</button></li>
  <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#users"><i class="fas fa-users"></i> Users</button></li>
  <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#admins"><i class="fas fa-user-shield"></i> Admins</button></li>
  <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#transactions"><i class="fas fa-exchange-alt"></i> Transactions</button></li>
  <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#payments"><i class="fas fa-mobile-alt"></i> Payment Numbers</button></li>
  <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#messenger"><i class="fas fa-comment-dots"></i> Messenger</button></li>
</ul>

<div class="tab-content" id="adminTabsContent">
    <div class="tab-pane fade show active" id="dashboard">
        <div class="row text-center mb-3 g-3">
          <div class="col-md-4"><div class="card p-4"><h5><i class="fas fa-users-cog"></i> Total Users</h5><strong><?= $total_users ?></strong></div></div>
          <div class="col-md-4"><div class="card p-4"><h5><i class="fas fa-history"></i> Total Transactions</h5><strong><?= $total_tx ?></strong></div></div>
          <div class="col-md-4"><div class="card p-4"><h5><i class="fas fa-wallet"></i> Total User Balance</h5><strong><?= number_format($total_balance,2) ?> ৳</strong></div></div> 
        </div>
    </div>

    <div class="tab-pane fade" id="users">
        <h5>Users List</h5>
        <form method="get" class="row g-2 mb-3">
            <input type="hidden" name="tab" value="users">
            <div class="col-md-5"><input type="search" name="user_search" class="form-control" placeholder="Search by Username, Phone, Email..." value="<?= htmlspecialchars($search_term) ?>"></div>
            <div class="col-md-2"><button type="submit" class="btn btn-primary w-100"><i class="fas fa-search"></i> Search</button></div>
        </form>
        <table class="table table-bordered mb-4 table-responsive">
            <thead class="table-dark"><tr><th>ID</th><th>Username</th><th>Phone</th><th>Email</th><th>Balance</th><th>Action</th></tr></thead>
            <tbody>
                <?php $users->data_seek(0); while($u = $users->fetch_assoc()): ?>
                <tr>
                    <td><?= $u['id'] ?></td>
                    <td><?= htmlspecialchars($u['username']) ?></td>
                    <td><?= htmlspecialchars($u['phone']) ?></td>
                    <td><?= htmlspecialchars($u['email']) ?></td>
                    <td><?= number_format($u['balance'],2) ?> ৳</td>
                    <td>
                        <?php if($u['role']!=='admin'): ?>
                        <a href="?delete_user=<?= $u['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete user?')"><i class="fas fa-trash"></i> Delete</a>
                        <?php else: ?><button class="btn btn-secondary btn-sm" disabled>Admin</button><?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
        <h6>Add New User</h6>
        <form method="post" class="row g-2 mb-4">
            <div class="col-md-3"><input type="text" name="username" class="form-control" placeholder="Username" required></div>
            <div class="col-md-3"><input type="password" name="password" class="form-control" placeholder="Password" required></div>
            <div class="col-md-3"><input type="text" name="phone" class="form-control" placeholder="Phone"></div>
            <div class="col-md-2"><input type="email" name="email" class="form-control" placeholder="Email"></div>
            <div class="col-md-1"><button name="add_user" class="btn btn-primary w-100"><i class="fas fa-plus"></i></button></div>
        </form>
    </div>

    <div class="tab-pane fade" id="admins">
        <h5>Admins List</h5>
        <table class="table table-bordered mb-4">
            <thead class="table-dark"><tr><th>ID</th><th>Username</th><th>Email</th></tr></thead>
            <tbody>
                <?php while($a = $admins->fetch_assoc()): ?>
                <tr><td><?= $a['id'] ?></td><td><?= htmlspecialchars($a['username']) ?></td><td><?= htmlspecialchars($a['email']) ?></td></tr>
                <?php endwhile; ?>
            </tbody>
        </table>
        <h6>Add New Admin</h6>
        <form method="post" class="row g-2 mb-4">
            <div class="col-md-3"><input type="text" name="username" class="form-control" placeholder="Username" required></div>
            <div class="col-md-3"><input type="password" name="password" class="form-control" placeholder="Password" required></div>
            <div class="col-md-3"><input type="text" name="phone" class="form-control" placeholder="Phone"></div>
            <div class="col-md-2"><input type="email" name="email" class="form-control" placeholder="Email"></div>
            <div class="col-md-1"><button name="add_admin" class="btn btn-success w-100"><i class="fas fa-user-plus"></i></button></div>
        </form>
    </div>

    <div class="tab-pane fade" id="transactions">
        <h5>Transactions List</h5>
        <table class="table table-bordered table-responsive">
            <thead class="table-dark"><tr><th>ID</th><th>User</th><th>Type</th><th>Method</th><th>TxID</th><th>Amount</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
                <?php while($t=$transactions->fetch_assoc()): ?>
                <tr>
                    <td><?= $t['id'] ?></td>
                    <td><?= htmlspecialchars($t['username']) ?></td>
                    <td><span class="badge bg-<?= $t['type']=='deposit'?'success':'danger' ?>"><?= ucfirst($t['type']) ?></span></td>
                    <td><?= htmlspecialchars($t['method']) ?></td>
                    <td><span class="badge bg-secondary"><?= htmlspecialchars($t['trxid']) ?></span></td>
                    <td><?= number_format($t['amount'],2) ?> ৳</td>
                    <td><span class="badge bg-<?= $t['status']=='approved'?'success':($t['status']=='pending'?'warning':'danger') ?>"><?= ucfirst($t['status']) ?></span></td>
                    <td>
                        <?php if($t['status']=='pending'): ?>
                        <a href="?action=approve&id=<?= $t['id'] ?>" class="btn btn-success btn-sm">Approve</a>
                        <a href="?action=reject&id=<?= $t['id'] ?>" class="btn btn-danger btn-sm">Reject</a>
                        <?php endif; ?>
                        <a href="?delete_tx=<?= $t['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete history?')"><i class="fas fa-trash"></i></a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <div class="tab-pane fade" id="payments">
        <h5>Payment Numbers Setup</h5>
        <form method="post">
            <table class="table table-bordered">
                <thead class="table-dark"><tr><th>Method</th><th>Number</th></tr></thead>
                <tbody>
                <?php $methods->data_seek(0); while($m=$methods->fetch_assoc()): ?>
                <tr><td><?= htmlspecialchars($m['method']) ?></td><td><input type="text" name="numbers[<?= htmlspecialchars($m['method']) ?>]" value="<?= htmlspecialchars($m['number']) ?>" class="form-control" required></td></tr>
                <?php endwhile; ?>
                </tbody>
            </table>
            <button class="btn btn-primary"><i class="fas fa-save"></i> Save Changes</button>
        </form>
    </div>

    <div class="tab-pane fade" id="messenger">
        <h5><i class="fas fa-comment-dots"></i> Live Messenger</h5>
        <div class="row mb-3"><div class="col-md-4">
            <select id="select_user" class="form-select">
                <option value="">-- Select User --</option>
                <?php $u_chat = $conn->query("SELECT id, username FROM users WHERE role='user' ORDER BY username ASC");
                while($row=$u_chat->fetch_assoc()): ?>
                    <option value="<?= $row['id'] ?>"><?= htmlspecialchars($row['username']) ?></option>
                <?php endwhile; ?>
            </select>
        </div></div>
        <div id="messenger_box" class="messenger-box">Select a user to view the conversation.</div>
        <div class="input-group mt-3"><input type="text" id="msg_input" class="form-control" placeholder="Type message..."><button id="send_msg_btn" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Send</button></div>
    </div>
</div>

</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
let current_user_id = null;
const MESSENGER_URL = 'message/admin_send_message.php';

$('#select_user').change(function(){
    current_user_id = $(this).val();
    if(current_user_id){ loadMessages(); } else { $('#messenger_box').html('Select a user to view the conversation.'); }
});

function loadMessages(){
    if(!current_user_id) return;
    $.post(MESSENGER_URL, {action:'get_messages', user_id: current_user_id}, function(data){
        $('#messenger_box').html(data);
        $('#messenger_box').scrollTop($('#messenger_box')[0].scrollHeight);
    });
}

$('#send_msg_btn').click(function(){
    let msg = $('#msg_input').val().trim();
    if(msg && current_user_id) {
        $.post(MESSENGER_URL, {action:'send_message', user_id: current_user_id, message: msg}, function(){
            $('#msg_input').val('');
            loadMessages();
        });
    }
});

setInterval(function(){ if(current_user_id) loadMessages(); }, 2000);

$(document).ready(function() {
    const urlParams = new URLSearchParams(window.location.search);
    const tab = urlParams.get('tab');
    if (tab) { 
        $('#adminTabs button[data-bs-target="#' + tab + '"]').tab('show'); 
    } else if (urlParams.has('user_search')) {
        $('#adminTabs button[data-bs-target="#users"]').tab('show');
    }
});
</script>
</body>
</html>