<?php
session_start();
require_once '../db.php';

$servername = "localhost";
$username = "aviatora_aviator";
$password = "aviatora_aviator";
$dbname = "aviatora_aviator";

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname;charset=utf8mb4",$username,$password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e){
    die(json_encode(['error'=>'DB connection failed']));
}

$user_id = $_SESSION['user_id'] ?? 1;

// ===== Fetch balance directly from users table =====
$stmt = $pdo->prepare("SELECT balance FROM users WHERE id=?");
$stmt->execute([$user_id]);
$balance = $stmt->fetchColumn();

// যদি users table তেও balance না থাকে, 0 নাও
if($balance === false){
    $balance = 0;
}

// ===== Insert or update aviator table with users table balance =====
$stmt2 = $pdo->prepare("SELECT id FROM aviator WHERE user_id=?");
$stmt2->execute([$user_id]);
$exists = $stmt2->fetchColumn();

if($exists){
    // Update aviator balance from users table
    $stmt3 = $pdo->prepare("UPDATE aviator SET balance=? WHERE user_id=?");
    $stmt3->execute([$balance,$user_id]);
} else {
    // Insert aviator record using users table balance
    $stmt3 = $pdo->prepare("INSERT INTO aviator (user_id,balance,last_bet,last_win,created_at) VALUES (?, ?, 0, 0, NOW())");
    $stmt3->execute([$user_id, $balance]);
}

// Return JSON balance
echo json_encode(['balance'=>number_format($balance,2)]);
