<?php
session_start();
// Database configuration
$servername = "localhost";
$username = "aviatora_aviator";
$password = "aviatora_aviator";
$dbname = "aviatora_aviator";

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("PDO Connection Failed: " . $e->getMessage());
}

$user_id = $_SESSION['user_id'] ?? 1;

// 1. Get Game Balance
$stmt = $pdo->prepare("SELECT balance FROM aviator WHERE user_id = ?");
$stmt->execute([$user_id]);
$gameBalance = $stmt->fetchColumn();

// 2. If no game balance, fetch main user balance and initialize
if($gameBalance === false){
    $stmt2 = $pdo->prepare("SELECT balance FROM users WHERE id = ?");
    $stmt2->execute([$user_id]);
    $userBalance = $stmt2->fetchColumn() ?? 0;
    
    $stmt3 = $pdo->prepare("INSERT INTO aviator (user_id, balance, last_bet, last_win, created_at) VALUES (?, ?, 0, 0, NOW())");
    $stmt3->execute([$user_id, $userBalance]);
    $gameBalance = $userBalance;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Aviator Pro - Real Logic & Dynamic UI</title>
<style>
    :root { --bg: #000; --panel: #1b1d20; --green: #24b661; --orange: #d35400; --text: #ffffff; --muted: #92a0b3; --accent-red: #e11d48; }
    * { box-sizing: border-box; color: var(--text); -webkit-tap-highlight-color: transparent; margin: 0; padding: 0; }
    body { background: var(--bg); font-family: 'Inter', sans-serif; overflow: hidden; display: flex; justify-content: center; height: 100vh; }
    .main-wrap { width: 100%; max-width: 450px; display: flex; flex-direction: column; background: #000; position: relative; height: 100%; }
    .top-header { display: flex; justify-content: space-between; align-items: center; padding: 12px 15px; background: #141518; border-bottom: 1px solid #222; }
    .brand-logo { color: var(--accent-red); font-weight: 900; font-size: 20px; font-style: italic; }
    .header-right { display: flex; align-items: center; gap: 12px; }
    .balance-box { font-weight: 700; font-size: 15px; }
    #userBalance { color: var(--green); }
    .board { flex: 0 0 35%; background-color: #000; position: relative; display: flex; justify-content: center; align-items: center; overflow: hidden; background-position: center; background-repeat: no-repeat; background-size: contain; }
    #multiplier { font-size: 55px; font-weight: 900; font-style: italic; z-index: 10; text-shadow: 2px 2px 15px rgba(0,0,0,1); }
    .predictor-box { padding: 10px 15px; background: rgba(255,255,255,0.03); margin: 10px 12px 0; border-radius: 12px; border: 1px solid #2a2c30; display: flex; justify-content: space-between; align-items: center; }
    #signal { color: #ffc107; font-weight: 900; font-size: 18px; }
    .controls { padding: 12px; }
    .panel { background: var(--panel); border-radius: 16px; padding: 15px; border: 1px solid #2a2c30; }
    .bet-row { display: flex; gap: 12px; align-items: center; }
    .amt-box { display: flex; justify-content: space-between; align-items: center; background: #000; border-radius: 50px; padding: 8px 15px; margin-bottom: 8px; font-weight: 800; border: 1px solid #333; }
    .bet-btn { width: 140px; height: 85px; background: var(--green); border: none; border-radius: 16px; font-weight: 900; font-size: 18px; cursor: pointer; color: #000; }
    .bet-btn.withdraw-mode { background: var(--orange); color: #fff; }
    .history-area { flex-grow: 1; background: #080a0c; border-radius: 20px 20px 0 0; overflow-y: scroll; padding: 12px; border-top: 1px solid #1a1c20; }
    .history-area::-webkit-scrollbar { display: none; } 
    .h-row { display: flex; align-items: center; justify-content: space-between; padding: 8px 12px; background: #111317; border-radius: 8px; margin-bottom: 5px; font-size: 11px; border: 1px solid #1c1e22; }
    .win-status { color: var(--green); font-weight: bold; }
    .live-status { position: absolute; bottom: 8px; right: 8px; font-size: 10px; color: #ffc107; background: rgba(0,0,0,0.6); padding: 3px 10px; border-radius: 20px; border: 1px solid #ffc107; z-index: 15; }
</style>
</head>
<body>

<div class="main-wrap">
    <header class="top-header">
        <div class="brand-logo">Aviator</div>
        <div class="header-right">
            <div class="balance-box">
                <span id="userBalance"><?php echo number_format($gameBalance, 2); ?></span>
                <span style="color:#888; font-size:12px;">BDT</span>
            </div>
        </div>
    </header>

    <div class="board" id="board">
        <div id="multiplier"></div>
        <div class="live-status">● <span id="live-count">1,423</span> Online</div>
    </div>

    <div class="predictor-box" id="predictor-container">
        <div id="lock-layer" style="display: flex; align-items: center; gap: 8px; width: 100%;">
            <span style="font-size: 10px; color: var(--muted); font-weight:900;">📡 PREDICTOR LOCKED:</span>
            <input type="text" id="passCode" placeholder="Enter Code" style="background: #000; border: 1px solid #444; color: #fff; font-size: 11px; padding: 4px 8px; border-radius: 4px; outline: none; width: 80px;">
            <button onclick="unlockSignal()" style="background: var(--green); color: #000; border: none; font-size: 10px; font-weight: 900; padding: 4px 8px; border-radius: 4px; cursor: pointer;">ACTIVE</button>
        </div>
        
        <div id="signal-layer" style="display: none; justify-content: space-between; align-items: center; width: 100%;">
            <span style="font-size: 11px; color: var(--muted); font-weight:900;">📡 PREDICTOR SIGNAL</span>
            <span id="signal" style="color: #ffc107; font-weight: 900; font-size: 18px;">ANALYZING...</span>
        </div>
    </div>

    <div class="controls">
        <div class="panel">
            <div class="bet-row">
                <div style="flex: 1;">
                    <div class="amt-box">
                        <button onclick="adj(-1)" style="background:none; border:none; font-size:20px; color:#fff; width:30px;">-</button>
                        <span id="amtA">100.00</span>
                        <button onclick="adj(1)" style="background:none; border:none; font-size:20px; color:#fff; width:30px;">+</button>
                    </div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 6px;">
                        <button style="background:#2c2e33; border:none; padding:7px; border-radius:8px;" onclick="set(100)">100</button>
                        <button style="background:#2c2e33; border:none; padding:7px; border-radius:8px;" onclick="set(1000)">1000</button>
                        <button style="background:#2c2e33; border:none; padding:7px; border-radius:8px;" onclick="set(5000)">5000</button>
                        <button style="background:#2c2e33; border:none; padding:7px; border-radius:8px;" onclick="set(10000)">10k</button>
                    </div>
                </div>
                <button class="bet-btn" id="betABtn">BET 100.00</button>
            </div>
        </div>
    </div>

    <div class="history-area">
        <div id="history-rows"></div>
    </div>
</div>

<script>
// --- AUDIO CONFIG ---
const betAudio = new Audio('fly_sound.mp3');     
const flightAudio = new Audio('crash_sound.mp3'); 
flightAudio.loop = true;

let isUnlocked = false;
const SECRET_CODE = "AG1111"; 

function unlockSignal() {
    let input = document.getElementById('passCode').value;
    if(input === SECRET_CODE) {
        isUnlocked = true;
        document.getElementById('lock-layer').style.display = 'none';
        document.getElementById('signal-layer').style.display = 'flex';
        alert("Predictor Activated Successfully!");
    } else {
        alert("Invalid Activation Code!");
    }
}

let balance = <?php echo (float)$gameBalance; ?>;
let pendingBets = {A: 0};
let hasCashed = {A: false};
let running = false;
let startTime = 0;
const ROUND_DURATION = 14130; 
let targetCrash = 2.00;
let userCount = 1423;

const multEl = document.getElementById('multiplier');
const board = document.getElementById('board');
const liveCountEl = document.getElementById('live-count');
const historyRows = document.getElementById('history-rows');
const balanceEl = document.getElementById('userBalance');

function renderBalance(){ balanceEl.textContent = balance.toLocaleString(undefined, {minimumFractionDigits: 2}); }

function generateHugeHistory(){
    historyRows.innerHTML = "";
    for(let i=0; i < 100; i++){
        let div = document.createElement('div');
        div.className = "h-row";
        div.id = "h-user-" + i;
        let stake = (Math.random() * 1000 + 50).toFixed(0);
        let avatar = `https://i.pravatar.cc/100?u=${Math.random()}`;
        let pName = "******_" + Math.floor(Math.random()*999);
        div.innerHTML = `
            <div style="display:flex;align-items:center;gap:6px;">
                <img src="${avatar}" width="16" style="border-radius:50%">
                <span>${pName}</span>
            </div>
            <div id="h-status-${i}">${stake} BDT</div>
        `;
        historyRows.appendChild(div);
    }
}

function updateDynamicUsers() {
    userCount += Math.floor(Math.random() * 15) - 5;
    if (userCount < 1000) userCount = 1100;
    liveCountEl.innerText = userCount.toLocaleString();
}
setInterval(updateDynamicUsers, 2000);

// --- FIXED START ROUND (FORCE GIF RESET) ---
function startRound() {
    running = true; 
    startTime = Date.now();
    
    // Adding timestamp forcing the browser to reload the GIF from start
    board.style.backgroundImage = 'url("Aviator.gif?t=' + Date.now() + '")'; 
    
    betAudio.pause(); 
    betAudio.currentTime = 0;
    flightAudio.play().catch(e => {});
    
    if(pendingBets.A > 0){
        document.getElementById('betABtn').classList.add('withdraw-mode');
        document.getElementById('betABtn').innerText = "CASH OUT";
    }
    requestAnimationFrame(step);
}

function step() {
    if (!running) return;
    let elapsed = Date.now() - startTime;
    let progress = Math.min(elapsed / ROUND_DURATION, 1);
    let current = 1 + (targetCrash - 1) * progress;
    
    multEl.textContent = current.toFixed(2) + "x";
    multEl.style.color = "#fff";

    if(Math.random() > 0.92){ 
        let r = Math.floor(Math.random() * 100); 
        let s = document.getElementById("h-status-" + r);
        if(s && !s.classList.contains("win-status")){ 
            s.classList.add("win-status"); 
            let betAmt = parseFloat(s.innerText);
            let winAmt = (betAmt * current).toFixed(0);
            s.innerHTML = `${current.toFixed(2)}x (${winAmt} BDT)`; 
        }
    }

    if (progress >= 1) {
        running = false;
        multEl.style.color = "#ff0000";
        board.style.backgroundImage = "none";
        
        flightAudio.pause(); 
        flightAudio.currentTime = 0;
        
        setTimeout(startCountdown, 2500);
    } else {
        requestAnimationFrame(step);
    }
}

// --- FIXED COUNTDOWN (FORCE GIF RESET) ---
function startCountdown() {
    // Adding timestamp forcing the browser to reload the Sequence GIF from start
    board.style.backgroundImage = 'url("Sequence 01.gif?t=' + Date.now() + '")'; 
    
    multEl.textContent = "";
    multEl.style.color = "#fff";
    
    betAudio.play().catch(e => {});

    targetCrash = (1.1 + Math.random() * 4).toFixed(2);
    if(isUnlocked) {
        document.getElementById('signal').textContent = targetCrash + "x";
    } else {
        document.getElementById('signal').textContent = "LOCKED";
    }
    
    generateHugeHistory();
    pendingBets.A = 0;
    hasCashed.A = false;
    let betBtn = document.getElementById('betABtn');
    betBtn.classList.remove('withdraw-mode');
    betBtn.innerText = "BET " + document.getElementById('amtA').innerText;
    
    setTimeout(startRound, 5000);
}

function updateDatabase(amount) {
    fetch('update_aviator_balance.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'balance_change=' + encodeURIComponent(amount)
    })
    .then(res => res.json())
    .then(data => {
        if(data.success) {
            balance = parseFloat(data.balance.replace(/,/g, ''));
            renderBalance();
        }
    });
}

document.getElementById('betABtn').addEventListener('click', function() {
    let currentAmt = parseFloat(document.getElementById('amtA').innerText);
    if(running && pendingBets.A > 0 && !hasCashed.A){
        let currentMult = parseFloat(multEl.textContent);
        let winAmt = pendingBets.A * currentMult;
        hasCashed.A = true;
        this.innerText = "WIN " + winAmt.toFixed(0);
        updateDatabase(winAmt); 
    } 
    else if(!running && pendingBets.A === 0){
        if(balance >= currentAmt) {
            pendingBets.A = currentAmt;
            this.innerText = "WAITING...";
            updateDatabase(-currentAmt); 
        } else {
            alert("Balance Low! Please recharge.");
        }
    }
});

function adj(v) { 
    let el = document.getElementById('amtA');
    let val = Math.max(1, parseFloat(el.innerText) + v);
    el.innerText = val.toFixed(2);
    if(!running) document.getElementById('betABtn').innerText = "BET " + val.toFixed(2);
}
function set(v) {
    document.getElementById('amtA').innerText = v.toFixed(2);
    if(!running) document.getElementById('betABtn').innerText = "BET " + v.toFixed(2);
}

// Initial Call
startCountdown();
</script>
</body>
</html>