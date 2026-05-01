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
$balance_change = isset($_POST['balance_change']) ? floatval($_POST['balance_change']) : 0;

// 1️⃣ Update aviator table balance
$stmt = $pdo->prepare("SELECT balance FROM aviator WHERE user_id=?");
$stmt->execute([$user_id]);
$currentBalance = $stmt->fetchColumn() ?? 0;
$newBalance = $currentBalance + $balance_change;

$stmt2 = $pdo->prepare("UPDATE aviator SET balance=? WHERE user_id=?");
$stmt2->execute([$newBalance, $user_id]);

// 2️⃣ Update users table main balance
$stmt3 = $pdo->prepare("UPDATE users SET balance=balance + ? WHERE id=?");
$stmt3->execute([$balance_change, $user_id]);

echo json_encode([
    'success'=>true,
    'balance'=>number_format($newBalance,2)
]);
