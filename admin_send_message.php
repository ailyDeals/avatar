<?php
include __DIR__ . '/../../db.php';  // ২ ধাপ উপরে
session_start();

// POST handle
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $receiver_id = $_POST['receiver_id'];
    $message = $_POST['message'];

    $stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, message) VALUES (?, ?, ?)");
    $admin_id = 0; // admin optional
    $stmt->bind_param("iis", $admin_id, $receiver_id, $message);
    $stmt->execute();

    echo "Message sent successfully!";
}
?> <!-- PHP block closed -->

<!-- এখন HTML শুরু -->
<!DOCTYPE html>
<html>
<head>
    <title>Send Message</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="p-4">
<div class="container">
    <h3>📨 Send Message</h3>
    <form method="post">
        <div class="mb-3">
            <label>User ID:</label>
            <input type="number" name="receiver_id" class="form-control" required>
        </div>
        <div class="mb-3">
            <label>Message:</label>
            <textarea name="message" class="form-control" rows="4" required></textarea>
        </div>
        <button type="submit" class="btn btn-primary">Send</button>
    </form>
</div>
</body>
</html>
