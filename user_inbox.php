<?php
include __DIR__ . '/../db.php';  // DB connection
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch messages for this user
$stmt = $conn->prepare("SELECT * FROM messages WHERE receiver_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$messages = $stmt->get_result();

// Count unread messages for notification
$unread_stmt = $conn->prepare("SELECT COUNT(*) as unread_count FROM messages WHERE receiver_id = ? AND is_read = 0");
$unread_stmt->bind_param("i", $user_id);
$unread_stmt->execute();
$unread_result = $unread_stmt->get_result()->fetch_assoc();
$unread_count = $unread_result['unread_count'];
?>
<!DOCTYPE html>
<html>
<head>
    <title>Inbox</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .toast-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
        }
        .toast:hover {
            cursor: pointer;
        }
    </style>
</head>
<body class="p-4">

<!-- Notification Toast -->
<?php if($unread_count > 0) { ?>
<div class="toast-container">
    <div class="toast align-items-center text-bg-primary border-0" role="alert" aria-live="assertive" aria-atomic="true" onclick="window.location.href='inbox.php'">
        <div class="d-flex">
            <div class="toast-body">
                📬 You have <?php echo $unread_count; ?> new message<?php echo ($unread_count > 1) ? 's' : ''; ?>.
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
    </div>
</div>
<?php } ?>

<div class="container">
    <h3>📬 My Inbox</h3>
    <hr>
    <?php if($messages->num_rows == 0) { ?>
        <div class="alert alert-info">You have no messages.</div>
    <?php } ?>
    
    <?php while ($msg = $messages->fetch_assoc()) { ?>
        <div class="card mb-3 shadow-sm">
            <div class="card-body">
                <strong>Admin:</strong>
                <p><?php echo nl2br(htmlspecialchars($msg['message'])); ?></p>
                
                <!-- Optional attachments -->
                <?php
                $table_check = $conn->query("SHOW TABLES LIKE 'message_attachments'");
                if($table_check && $table_check->num_rows > 0) {
                    $msg_id = $msg['id'];
                    $files = $conn->query("SELECT * FROM message_attachments WHERE message_id = $msg_id");
                    if($files && $files->num_rows > 0) {
                        echo '<div><b>📎 Attachments:</b><br>';
                        while($f = $files->fetch_assoc()) {
                            echo '<a href="admin/uploads/messages/' . $msg_id . '/' . basename($f['stored_path']) . '" class="btn btn-sm btn-outline-secondary mt-1" download>' . htmlspecialchars($f['original_name']) . '</a><br>';
                        }
                        echo '</div>';
                    }
                }
                ?>
                
                <small class="text-muted"><?php echo $msg['created_at']; ?></small>
            </div>
        </div>
    <?php } ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Initialize and show the toast
    document.addEventListener('DOMContentLoaded', () => {
        const toastEl = document.querySelector('.toast');
        if(toastEl) {
            const toast = new bootstrap.Toast(toastEl, { delay: 5000 });
            toast.show();
        }
    });
</script>
</body>
</html>
