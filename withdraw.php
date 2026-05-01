<?php
ob_start(); // Output buffering শুরু
include "auth_check.php"; // লগইন চেক এবং ডাটাবেস কানেকশন

$user_id = $_SESSION['user_id'];
$user_phone = $_SESSION['user_phone'] ?? 'Not Set'; // সেশনে ফোন না থাকলে ডিফল্ট হ্যান্ডেলিং
$user_balance = 0;

// 1. ডাটাবেস থেকে লেটেস্ট ব্যালেন্স এবং ফোন নম্বর নিয়ে আসা
$stmt = $conn->prepare("SELECT phone, balance FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    $user_balance = $row['balance'];
    $user_phone = $row['phone'];
    $_SESSION['user_phone'] = $user_phone;
}
$stmt->close();

// LocalStorage/DB থেকে ফোন নম্বরের লিস্ট লোড
$phone_list = [$user_phone];

// ---------------------------------------------------
// 2. Withdraw Request Process
// ---------------------------------------------------
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $method = $_POST['method'] ?? '';
    $amount = (float)$_POST['amount'];
    $selected_phone = $_POST['selected_phone'] ?? $user_phone;

    // Validation
    if (empty($method)) {
        $error = "একটি পেমেন্ট মেথড অবশ্যই নির্বাচন করুন।";
    } elseif (empty($selected_phone)) {
        $error = "একটি ফোন নম্বর নির্বাচন করুন।";
    } elseif ($amount < 500 || $amount > 25000) {
        $error = "সর্বনিম্ন ৫০০ টাকা এবং সর্বোচ্চ ২৫,০০০ টাকার মধ্যে অ্যামাউন্ট দিন।";
    } elseif ($amount > $user_balance) {
        $error = "❌ আপনার ব্যালেন্সের চেয়ে বেশি Withdraw করা যাবে না!";
    } else {
        // --- Transaction and Balance Update ---
        $status = 'pending';
        $type = 'withdraw';
        $currency = 'BDT';
        $final_method = $method . " (" . $selected_phone . ")";

        $stmt = $conn->prepare("INSERT INTO transactions (user_id, type, method, amount, currency, status, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
        $stmt->bind_param("issdss", $user_id, $type, $final_method, $amount, $currency, $status);
        $stmt->execute();
        $stmt->close();

        // ব্যালেন্স আপডেট
        $new_balance = $user_balance - $amount;
        $update = $conn->prepare("UPDATE users SET balance = ? WHERE id = ?");
        $update->bind_param("di", $new_balance, $user_id);
        $update->execute();
        $update->close();

        $_SESSION['withdraw_success'] = "Withdraw request সফলভাবে পাঠানো হয়েছে।";
        header("Location: withdraw_success.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>💸 Withdraw Request</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { background: #171c26; color: #e0e0e0; font-family: 'Inter', sans-serif; display:flex; justify-content:center; align-items:center; min-height:100vh; padding:15px; }
.card-dark { background:#1e2532; border:1px solid #405068; border-radius:12px; max-width:500px; width:100%; padding:25px; box-shadow:0 4px 20px rgba(0,0,0,0.5); }
h2 { color:#4c9eff; border-bottom:2px solid #405068; padding-bottom:10px; text-align:center; }
.wallet-option { background:#2a3447; border:2px solid transparent; padding:10px; border-radius:10px; cursor:pointer; text-align:center; margin-bottom:10px; transition:0.3s; }
.wallet-option.selected { border-color:#00FF7F; background:#3c465a; }
.wallet-option img { width:60px; margin-bottom:5px; }
.form-control { background-color:#2a3447; color:white; border:1px solid #405068; padding:10px; margin-bottom:10px; }
.btn-success { background-color:#00FF7F; border:none; color:#171c26; font-weight:bold; padding:12px; width:100%; margin-top:10px; }
.phone-list-item { background:#2a3447; border:1px solid #405068; padding:10px; margin-bottom:5px; border-radius:8px; cursor:pointer; display:flex; justify-content:space-between; align-items:center; }
.phone-list-item.active { border-color:#00FF7F; background:#32415a; }
.delete-btn { color:#ff4d4d; font-size:20px; cursor:pointer; line-height:1; margin-left:10px; }
</style>
</head>
<body>
<div class="card-dark">
<h2>💸 Withdraw Request</h2>

<?php if($error): ?>
<div class="alert alert-danger"><?= $error ?></div>
<?php endif; ?>

<form method="post" id="withdrawForm">
<p class="mb-2" style="color:#4c9eff;">পেমেন্ট মেথড:</p>
<div class="row g-2 mb-3">
<div class="col-4"><div class="wallet-option" data-method="bKash"><img src="image/pay1.png" alt=""><br>bKash</div></div>
<div class="col-4"><div class="wallet-option" data-method="Nagad"><img src="image/pay2.png" alt=""><br>Nagad</div></div>
<div class="col-4"><div class="wallet-option" data-method="Rocket"><img src="image/pay3.png" alt=""><br>Rocket</div></div>
</div>
<input type="hidden" name="method" id="method" required>

<p class="mb-2" style="color:#4c9eff;">নম্বর নির্বাচন করুন:</p>
<div id="phone_container">
<div class="phone-list-item active" onclick="selectPhone(this, '<?= htmlspecialchars($user_phone) ?>')">
<span><?= htmlspecialchars($user_phone) ?> (Main)</span>
<input type="radio" name="selected_phone" value="<?= htmlspecialchars($user_phone) ?>" checked style="display:none;">
<span class="delete-btn" onclick="deleteNumber(event, '<?= $user_phone ?>', this)">&times;</span>
</div>
</div>
<button type="button" id="add_number_btn" class="btn btn-success mt-2">+ নতুন নম্বর যোগ করুন</button>

<div class="mb-3 mt-3">
<label class="form-label">Withdraw Amount (BDT):</label>
<input type="number" name="amount" class="form-control" placeholder="৫০০ - ২৫,০০০ টাকা" min="500" max="25000" required>
<div class="mt-2 small text-info">ব্যালেন্স: <?= number_format($user_balance,2) ?> BDT</div>
</div>

<button type="submit" class="btn btn-success">Confirm Withdraw</button>
</form>
</div>

<script>
const methodInput = document.getElementById('method');
document.querySelectorAll('.wallet-option').forEach(opt=>{
    opt.addEventListener('click', ()=>{
        document.querySelectorAll('.wallet-option').forEach(o=>o.classList.remove('selected'));
        opt.classList.add('selected');
        methodInput.value = opt.dataset.method;
    });
});

// ফোন নম্বর select/add/delete
const phoneContainer = document.getElementById('phone_container');
const storageKey = 'saved_phones_<?= $user_id ?>';
window.onload = ()=>{ 
    let saved = JSON.parse(localStorage.getItem(storageKey))||[];
    saved.forEach(n=>appendNumberUI(n));
};

document.getElementById('add_number_btn').addEventListener('click', ()=>{
    let saved = JSON.parse(localStorage.getItem(storageKey))||[];
    if(saved.length>=5) return;
    let newNum = prompt("নতুন নম্বর লিখুন:");
    if(newNum && newNum.length>=11 && !saved.includes(newNum)){
        saved.push(newNum);
        localStorage.setItem(storageKey, JSON.stringify(saved));
        appendNumberUI(newNum);
    }
});

function appendNumberUI(num){
    const div = document.createElement('div');
    div.className = 'phone-list-item';
    div.onclick = ()=>selectPhone(div,num);
    div.innerHTML = `<span>${num}</span><input type="radio" name="selected_phone" value="${num}" style="display:none;"><span class="delete-btn" onclick="deleteNumber(event,'${num}',this)">&times;</span>`;
    phoneContainer.appendChild(div);
}

function deleteNumber(e,num,el){
    e.stopPropagation();
    let saved = JSON.parse(localStorage.getItem(storageKey))||[];
    saved = saved.filter(n=>n!==num);
    localStorage.setItem(storageKey, JSON.stringify(saved));
    el.parentElement.remove();
}

function selectPhone(el,val){
    document.querySelectorAll('.phone-list-item').forEach(i=>i.classList.remove('active'));
    el.classList.add('active');
    el.querySelector('input').checked = true;
}

// ফরম সাবমিট চেক
document.getElementById('withdrawForm').addEventListener('submit', function(e){
    if(!methodInput.value){
        alert('একটি পেমেন্ট মেথড নির্বাচন করুন।');
        e.preventDefault();
    }
});
</script>
</body>
</html>
