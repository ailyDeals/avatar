<?php
// ... (আপনার সম্পূর্ণ অপরিবর্তিত PHP কোড - শুধু নতুন CSS উপরে ব্যবহার হবে) ...
session_start();
include 'db.php'; 

if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1;
    $_SESSION['user_phone'] = '018XXXXXXXX';
}
$user_id = (int) $_SESSION['user_id'];
$user_phone = $_SESSION['user_phone'] ?? '018XXXXXXXX';

$numberMap = [
    'bKash'  => '01700000000',
    'Nagad'  => '01800000000',
    'Rocket' => '01900000000',
];
if (isset($conn) && $res = $conn->query("SELECT method, number FROM payment_numbers")) {
    while ($row = $res->fetch_assoc()) {
        $methodName = $row['method'];
        $numberMap[$methodName] = $row['number'];
    }
    $res->free();
}

$error = '';
$method = $_POST['method'] ?? '';
$amount = $_POST['amount'] ?? '';
$trxid  = $_POST['trxid'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $method = trim($method);
    $trxid  = trim($trxid);
    $amount = is_numeric($amount) ? (float)$amount : 0;

    if (empty($method)) {
        $error = "একটি পেমেন্ট অপশন নির্বাচন করুন।";
    } elseif (!array_key_exists($method, $numberMap)) {
        $error = "ভুল পেমেন্ট অপশন।";
    } elseif ($amount < 500 || $amount > 25000) {
        $error = "সর্বনিম্ন ৫০০ টাকা এবং সর্বোচ্চ ২৫,০০০ টাকার মধ্যে দিন।";
    } elseif (empty($trxid)) {
        $error = "ট্রানজেকশন আইডি দিতে হবে।";
    } else {
        $type = 'deposit';
        $status = 'pending';
        $currency = 'BDT';

        if (isset($conn)) {
            $stmt = $conn->prepare("INSERT INTO transactions (user_id, type, method, amount, currency, status, created_at, trxid) VALUES (?, ?, ?, ?, ?, ?, NOW(), ?)");
            if ($stmt === false) {
                $error = "Database prepare error: " . htmlspecialchars($conn->error);
            } else {
                $stmt->bind_param("issdsss", $user_id, $type, $method, $amount, $currency, $status, $trxid);
                $ok = $stmt->execute();
                if ($ok) {
                    $_SESSION['deposit_success'] = "Deposit request সফলভাবে পাঠানো হয়েছে।";
                    $stmt->close();
                    header("Location: deposit_success.php");
                    exit;
                } else {
                    $error = "Insert failed: " . htmlspecialchars($stmt->error);
                    $stmt->close();
                }
            }
        } else {
             $error = "Database connection error.";
        }
    }
}
?>

<?php
include "auth_check.php"; 

$user_id = $_SESSION['user_id'];

$balance = 0; // Default
if (isset($conn)) {
    $stmt = $conn->prepare("SELECT balance FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->bind_result($balance);
    $stmt->fetch();
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <title>Deposit - Beast Mode</title>
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
    /* ------------------------------------------------------------------ */
    /* BEAST MODE DARK THEME STYLES (High Contrast / Action Focus) */
    /* ------------------------------------------------------------------ */
    :root {
        --dark-bg: #14141d; /* Deep Black/Dark Blue Background */
        --card-bg: #1f222b; /* Slightly Lighter Card Background */
        --primary-color: #dc3545; /* Fire Red / Danger Accent */
        --text-color: #f8f9fa; /* Off-White Text (Input/General) */
        --secondary-text: #adb5bd;
        --border-color: #343a40;
    }

    body {
        background: var(--dark-bg);
        font-family: 'Arial', sans-serif;
        color: var(--text-color);
        padding: 0;
        margin: 0;
    }
    
    .container { 
        max-width: 700px !important; 
    }

    /* Header: Aggressive Look */
    .header-section {
        background-color: var(--card-bg);
        color: var(--text-color);
        padding: 20px 0;
        border-bottom: 3px solid var(--primary-color); /* Red Underline */
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.6);
        margin-bottom: 40px;
    }
    .balance-box {
        background: var(--dark-bg);
        padding: 10px 18px;
        border-radius: 8px;
        font-weight: 700;
        border: 2px solid var(--primary-color);
        box-shadow: 0 0 10px rgba(220, 53, 69, 0.5); /* Red Glow */
        color: var(--primary-color);
    }
    .header-section h3 {
        color: var(--text-color);
        font-weight: bold;
    }

    /* Card/Form Container */
    .card {
        background-color: var(--card-bg);
        border: 1px solid var(--border-color);
        border-radius: 8px; /* Slightly squarer edges */
        box-shadow: 0 0 30px rgba(0, 0, 0, 0.8);
    }
    .card-body {
        padding: 35px;
    }

    /* Progress Indicator: Bold and Red */
    .progress-indicator {
        justify-content: space-around;
        margin-bottom: 40px;
        position: relative;
        display: flex;
    }
    .progress-indicator::before {
        content: '';
        position: absolute;
        height: 4px;
        background: var(--border-color);
        width: 70%; 
        left: 15%;
        top: 17px;
        z-index: 1;
    }
    .progress-indicator > div {
        position: relative;
        z-index: 2;
    }
    .step {
        width: 35px; /* Larger dot */
        height: 35px;
        background: var(--border-color);
        font-weight: 700;
        border: 2px solid var(--border-color);
        z-index: 2;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--text-color);
        margin: 0 auto;
    }
    .step.active {
        background: var(--primary-color); 
        border-color: var(--text-color);
        box-shadow: 0 0 10px var(--primary-color);
    }
    .step-label {
        color: var(--secondary-text);
        font-weight: 600;
        margin-top: 8px;
        font-size: 0.9rem;
    }
    .step.active + .step-label {
        color: var(--primary-color);
    }
    
    /* Option Card: High Contrast Dark Boxes */
    .wallet-option {
        background: var(--dark-bg);
        border: 2px solid var(--border-color);
        border-radius: 6px;
        transition: all 0.2s;
        min-height: 160px;
        cursor: pointer;
        text-align: center;
        display: flex;
        flex-direction: column;
        justify-content: center;
    }
    .wallet-option:hover {
        transform: scale(1.05); /* Stronger hover effect */
        box-shadow: 0 0 15px rgba(220, 53, 69, 0.5);
    }
    .wallet-option.selected {
        border: 2px solid var(--primary-color); /* Red border */
        background: #282a36; 
        box-shadow: 0 0 20px var(--primary-color); /* Strong red glow */
    }
    .wallet-option img {
        width: 70px;
        height: 70px;
        object-fit: contain;
        border-radius: 4px;
        filter: grayscale(10%);
        margin: 0 auto 5px;
    }
    .wallet-option strong {
        font-size: 1.1rem;
        color: var(--text-color);
    }
    .wallet-option small {
        color: var(--primary-color); /* Bonus in Red */
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        display: block;
    }

    /* Inputs and Labels */
    .form-label {
        color: var(--secondary-text);
        font-weight: 600;
    }
    .form-control-lg {
        background-color: var(--dark-bg);
        border: 1px solid var(--border-color);
        color: var(--text-color); /* ✅ ইনপুট টেক্সট সাদা */
        border-radius: 6px;
        padding: 12px 15px;
    }
    .form-control-lg:focus {
        background-color: var(--dark-bg);
        border-color: var(--primary-color);
        box-shadow: 0 0 0 0.25rem rgba(220, 53, 69, 0.4);
        color: var(--text-color); /* ফোকাসেও সাদা নিশ্চিত করা হলো */
    }
    .form-text {
        color: var(--secondary-text) !important;
    }
    /* Placeholder Text কালার পরিবর্তন */
    .form-control-lg::placeholder {
        color: var(--primary-color) !important; /* Red/Fire Accent */
        opacity: 0.6; 
    }

    /* Buttons: Red Accent, High Contrast */
    .btn-primary, .btn-success {
        background-color: var(--primary-color);
        border-color: var(--primary-color);
        font-weight: 800;
        border-radius: 6px;
        letter-spacing: 1px;
        padding: 12px 20px;
        text-transform: uppercase;
        box-shadow: 0 4px 10px rgba(220, 53, 69, 0.4);
        transition: all 0.2s;
    }
    .btn-primary:hover, .btn-success:hover {
        background-color: #c82333;
        border-color: #c82333;
        box-shadow: 0 4px 15px rgba(220, 53, 69, 0.7);
        transform: translateY(-2px);
    }
    .btn-secondary {
        background-color: #495057;
        border-color: #495057;
        padding: 12px 20px;
        font-weight: 600;
        border-radius: 6px;
    }

    /* Instruction/Alerts */
    .alert-info {
        background-color: #282a36;
        border: 1px solid var(--primary-color);
        color: var(--secondary-text);
        border-radius: 6px;
    }
    .alert-info strong {
        color: var(--primary-color) !important;
    }
    .alert-danger {
        background-color: #3b1f24;
        border: 1px solid var(--primary-color);
        color: var(--primary-color);
        font-weight: 600;
        border-radius: 6px;
    }

    /* Copy Group (Phone Number Display) */
    .copy-group {
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: var(--dark-bg); 
        border: 1px dashed var(--primary-color); /* Dashed Red Border */
        padding: 12px;
        border-radius: 6px;
    }
    .copy-group strong {
        color: var(--text-color); 
        font-size: 1.5rem; /* Bigger number */
        letter-spacing: 1px;
    }
    #copyBtn {
        color: var(--primary-color);
        border: 1px solid var(--primary-color);
        background: var(--card-bg);
        font-weight: 600;
        padding: 5px 10px;
        transition: all 0.2s;
        border-radius: 4px;
    }
    #copyBtn:hover {
        background: var(--primary-color);
        color: var(--text-color);
    }
    
    /* Toast Style */
    #toast {
        visibility: hidden;
        min-width: 250px;
        background-color: #333;
        color: var(--text-color);
        text-align: center;
        border-radius: 8px;
        padding: 16px;
        position: fixed;
        z-index: 9999;
        left: 50%;
        bottom: 30px;
        transform: translateX(-50%);
        font-size: 17px;
        opacity: 0;
        transition: opacity 0.5s, visibility 0s 0.5s;
    }
</style>
</head>
<body class="p-0">
    <div class="header-section">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center">
                <a href="#" class="text-white"><i class="fas fa-arrow-left fa-lg"></i></a>
                <h3 class="my-0 fw-bold text-uppercase"></h3>
                <div class="balance-box">
                    <i class="fas fa-coins me-2"></i> ব্যালেন্স: ৳<span id="currentBalance"><?= number_format((float)$balance, 2) ?></span>
                </div>
            </div>
        </div>
    </div>
    
    <div class="container">
        <div class="card border-0">
            <div class="card-body">

                <div class="progress-indicator">
                    <div class="text-center">
                        <div class="step active" id="step1Circle">1</div>
                        <div class="step-label">পেমেন্ট মেথড</div>
                    </div>
                    <div class="text-center">
                        <div class="step" id="step2Circle">2</div>
                        <div class="step-label">ট্রানজেকশন তথ্য</div>
                    </div>
                    <div class="text-center">
                        <div class="step" id="step3Circle">3</div>
                        <div class="step-label">সাবমিট ফাইনাল</div>
                    </div>
                </div>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger mb-4"><i class="fas fa-exclamation-triangle me-2"></i><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <form method="post" id="depositForm" novalidate>
                    
                    <div id="step1">
                        <h5 class="card-title mb-4 text-center text-uppercase" style="color: var(--primary-color);"><i class="fas fa-cogs me-2"></i>ডিপোজিট অপশন</h5>
                        <div class="row text-center mb-4 g-4">
                            <div class="col-md-4">
                                <div class="wallet-option <?= ($method == 'bKash') ? 'selected' : '' ?>" data-method="bKash">
                                    <img src="image/pay1.png" alt="bKash">
                                    <strong class="mb-0">bKash</strong>
                                    <small>১০০০টাকা ডিপোজিট ৪০০ টাকা বোনাস</small>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="wallet-option <?= ($method == 'Nagad') ? 'selected' : '' ?>" data-method="Nagad">
                                    <img src="image/pay2.png" alt="Nagad">
                                    <strong class="mb-0">Nagad</strong>
                                    <small>১০০০টাকা ডিপোজিট ৫৫০ টাকা বোনাস</small>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="wallet-option <?= ($method == 'Rocket') ? 'selected' : '' ?>" data-method="Rocket">
                                    <img src="image/pay3.png" alt="Rocket">
                                    <strong class="mb-0">Rocket</strong>
                                    <small>১০০০টাকা ডিপোজিট ৬৫০ টাকা বোনাস</small>
                                </div>
                            </div>
                        </div>

                        <input type="hidden" name="method" id="method" value="<?= htmlspecialchars($method) ?>" required>

                        <div class="mb-5">
                            <label for="amount" class="form-label"><i class="fas fa-hand-holding-usd me-1"></i> এমাউন্ট নির্ধারণ (৳):</label>
                            <input type="number" name="amount" id="amount" class="form-control form-control-lg" min="500" max="25000" placeholder="৫০০ - ২৫,০০০" value="<?= ($amount > 0) ? htmlspecialchars($amount) : '' ?>" required>
                            <div class="form-text">সঠিক এমাউন্ট দিয়ে পরবর্তী ধাপে যান।</div>
                        </div>
                        
                        <button type="button" id="nextBtn" class="btn btn-primary w-100 btn-lg"><i class="fas fa-fire me-2"></i> পরবর্তী ধাপ</button>
                    </div>

                    <div id="step2" style="display:none;">
                        <h5 class="card-title mb-4 text-center text-uppercase" style="color: var(--primary-color);"><i class="fas fa-arrow-alt-circle-right me-2"></i>টাকা পাঠিয়ে TxID দিন</h5>
                        
                        <div class="alert alert-info" role="alert" id="paymentInstruction">
                            <i class="fas fa-exclamation-circle me-1"></i> <strong style="color: var(--primary-color);">অ্যাকশন:</strong> প্রথমে নির্বাচিত <strong id="selectedMethodName"></strong> নম্বরে ঠিক <strong id="enteredAmountDisplay"></strong> টাকা সেন্ড মানি করুন। 
                        </div>

                        <div class="mb-4">
                            <label class="form-label"><i class="fas fa-mobile-alt me-1"></i> আমাদের <span id="currentMethodName">bKash</span> নাম্বার (কপি করে সেন্ড করুন):</label>
                            <div class="copy-group">
                                <strong id="phoneNumber" data-number="<?= htmlspecialchars($numberMap['bKash']) ?>">
                                    <?= htmlspecialchars($numberMap['bKash']) ?>
                                </strong>
                                <button type="button" id="copyBtn" class="btn btn-sm" title="Copy number">
                                     <i class="far fa-copy"></i> কপি করুন
                                </button>
                            </div>
                        </div>
                        
                        <div class="mb-5">
                            <label for="trxid" class="form-label"><i class="fas fa-receipt me-1"></i> Transaction ID (TxID):</label>
                            <input type="text" name="trxid" id="trxid" class="form-control form-control-lg" placeholder="সঠিক TxID লিখুন" value="<?= htmlspecialchars($trxid) ?>" required>
                            <div class="form-text text-danger fw-bold">সঠিকভাবে TxID না দিলে রিকোয়েস্ট ব্যর্থ হবে।</div>
                        </div>
                        
                        <div class="d-flex justify-content-between pt-3">
                            <button type="button" id="backBtn" class="btn btn-secondary btn-lg"><i class="fas fa-chevron-left me-2"></i> পিছনে যান</button>
                            <button type="submit" id="submitBtn" class="btn btn-success btn-lg"><i class="fas fa-bolt me-2"></i> ডিপোজিট রিকোয়েস্ট সাবমিট</button>
                        </div>
                    </div>

                </form>
            </div>
        </div>
    </div>
    
    <div id="toast"></div>
    
    <script>
    const numberMap = <?= json_encode($numberMap, JSON_UNESCAPED_UNICODE); ?>;

    const options = document.querySelectorAll('.wallet-option');
    const phoneEl = document.getElementById('phoneNumber');
    const copyBtn = document.getElementById('copyBtn');
    const toast = document.getElementById('toast');
    const methodInput = document.getElementById('method');
    const amountInput = document.getElementById('amount');
    const step1 = document.getElementById('step1');
    const step2 = document.getElementById('step2');
    const nextBtn = document.getElementById('nextBtn');
    const backBtn = document.getElementById('backBtn');
    const step1Circle = document.getElementById('step1Circle');
    const step2Circle = document.getElementById('step2Circle');
    const step3Circle = document.getElementById('step3Circle');
    const selectedMethodName = document.getElementById('selectedMethodName');
    const currentMethodName = document.getElementById('currentMethodName');
    const enteredAmountDisplay = document.getElementById('enteredAmountDisplay');


    // 1. Option Selection Logic
    options.forEach(opt => {
        opt.addEventListener('click', function(){
            options.forEach(o => o.classList.remove('selected'));
            this.classList.add('selected');
            const method = this.dataset.method;
            methodInput.value = method;

            // Update displayed number dynamically
            if (numberMap[method]) {
                const number = numberMap[method];
                phoneEl.textContent = number;
                phoneEl.setAttribute('data-number', number);
                currentMethodName.textContent = method;
            } else {
                phoneEl.textContent = '---';
                phoneEl.removeAttribute('data-number');
                currentMethodName.textContent = 'পেমেন্ট';
            }
        });
    });

    // 2. Next Step Validation and Transition
    nextBtn.addEventListener('click', function(){
        const method = methodInput.value;
        const amount = amountInput.value.trim();

        if(!method){ 
            showToast('❌ একটি পেমেন্ট অপশন নির্বাচন করুন।', 'danger'); 
            return; 
        }
        
        const numAmount = Number(amount);
        if(amount === '' || isNaN(numAmount) || numAmount < 500 || numAmount > 25000){ 
            showToast('❌ এমাউন্ট ৫০০ থেকে ২৫,০০০ টাকার মধ্যে দিন।', 'danger'); 
            return; 
        }

        // Update Step 2 text
        selectedMethodName.textContent = method;
        enteredAmountDisplay.textContent = numAmount.toLocaleString('bn-BD') + ' ৳'; // Format amount
        
        // Transition to Step 2
        step1.style.display = 'none';
        step2.style.display = 'block';
        
        step1Circle.classList.remove('active');
        step2Circle.classList.add('active');
        step3Circle.classList.remove('active');
    });

    // 3. Back Button
    backBtn.addEventListener('click', function() {
        step1.style.display = 'block';
        step2.style.display = 'none';
        
        step1Circle.classList.add('active');
        step2Circle.classList.remove('active');
        step3Circle.classList.remove('active');
    });
    
    // 4. Form Submission (Client-side validation update)
    document.getElementById('depositForm').addEventListener('submit', function(e) {
        const trxid = document.getElementById('trxid').value.trim();
        if (trxid.length < 8) {
            e.preventDefault();
            step3Circle.classList.remove('active');
            showToast('❌ ট্রানজেকশন আইডিটি কমপক্ষে 8 অক্ষরের হতে হবে।', 'danger');
        } else {
            step3Circle.classList.add('active'); 
        }
    });

    // 5. Copy to Clipboard Utility
    copyBtn.addEventListener('click', async () => {
        const number = phoneEl.getAttribute('data-number') || phoneEl.textContent.trim();
        try {
            if (!number || number === '---') { showToast('❌ কপি করার জন্য কোনো নাম্বার নেই।', 'danger'); return; }
            
            if (navigator.clipboard && navigator.clipboard.writeText) {
                await navigator.clipboard.writeText(number);
            } else {
                const ta = document.createElement('textarea');
                ta.value = number;
                ta.style.position = 'fixed';
                ta.style.top = '-9999px';
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                document.body.removeChild(ta);
            }
            showToast('✅ সফলভাবে কপি করা হয়েছে: ' + number);
        } catch (e) {
            showToast('❌ কপি ব্যর্থ হয়েছে!', 'danger');
        }
    });

    // 6. Toast/Notification Function
    function showToast(msg, type = 'success') {
        toast.textContent = msg;
        
        if(type === 'danger') {
            toast.style.backgroundColor = 'var(--primary-color)'; // Red
            toast.style.color = 'var(--text-color)';
        } else {
            toast.style.backgroundColor = '#198754'; // Dark Green for success
            toast.style.color = 'var(--text-color)';
        }

        toast.style.opacity = 1;
        clearTimeout(showToast._t);
        showToast._t = setTimeout(() => { toast.style.opacity = 0; }, 2500);
    }
    
    // Initial state setup (handles back/forward or post-error)
    document.addEventListener('DOMContentLoaded', () => {
        <?php if (!empty($error) && !empty($method) && !empty($amount)): ?>
            const initialMethod = '<?= htmlspecialchars($method) ?>';
            const initialAmount = '<?= htmlspecialchars($amount) ?>';
            const initialOpt = document.querySelector(`.wallet-option[data-method="${initialMethod}"]`);
            if (initialOpt) {
                initialOpt.classList.add('selected');
                document.getElementById('method').value = initialMethod;
                document.getElementById('amount').value = initialAmount;
                
                // Transition to Step 2
                document.getElementById('step1').style.display = 'none';
                document.getElementById('step2').style.display = 'block';
                document.getElementById('step1Circle').classList.remove('active');
                document.getElementById('step2Circle').classList.add('active');
                
                // Update dynamic texts
                document.getElementById('selectedMethodName').textContent = initialMethod;
                document.getElementById('enteredAmountDisplay').textContent = Number(initialAmount).toLocaleString('bn-BD') + ' ৳';
                document.getElementById('currentMethodName').textContent = initialMethod;
                
                // Update phone number display
                const number = numberMap[initialMethod];
                document.getElementById('phoneNumber').textContent = number;
                document.getElementById('phoneNumber').setAttribute('data-number', number);
            }
        <?php endif; ?>
    });
    </script>
</body>
</html>