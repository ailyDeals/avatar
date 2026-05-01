<?php
session_start();
include "db.php"; // Database connection

if(!isset($_SESSION['user_id'])){
    die("❌ Please login as user.");
}

$user_id = intval($_SESSION['user_id']);

// =====================
// Fetch / Send Messages AJAX
// =====================
if($_SERVER['REQUEST_METHOD']=='POST'){

    // Fetch messages
    if(isset($_POST['fetch_msg'])){
        $res = $conn->query("SELECT * FROM messages WHERE 
            (sender_role='admin' AND receiver_id=$user_id) OR 
            (sender_role='user' AND sender_id=$user_id) 
            ORDER BY created_at ASC");

        $msgs = [];
        while($row = $res->fetch_assoc()){
            $msgs[] = $row;
        }
        header('Content-Type: application/json');
        echo json_encode($msgs);
        exit;
    }

    // Send message
    if(isset($_POST['send_msg'], $_POST['message'])){
        $msg = $conn->real_escape_string($_POST['message']);
        $conn->query("INSERT INTO messages (sender_id, sender_role, receiver_id, message) VALUES ($user_id,'user',0,'$msg')");
        exit;
    }
}

?>

<!DOCTYPE html>
<html>
<head>
<title>User Messenger</title>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<style>
.messenger-box { max-height:400px; overflow-y:auto; background:#fff; padding:10px; border:1px solid #ddd; border-radius:8px; }
.messenger-message { padding:5px 10px; margin-bottom:5px; border-radius:5px; }
.messenger-message.admin { background:#ffe082; text-align:left; }
.messenger-message.user { background:#90caf9; text-align:right; }
</style>
</head>
<body>
<h3>Messenger</h3>
<div id="messenger_box" class="messenger-box"></div>

<div>
<input type="text" id="msg_input" placeholder="Type message...">
<button id="send_msg_btn">Send</button>
</div>

<script>
function loadMessages(){
    $.post('user_messenger.php', {fetch_msg:1}, function(data){
        let html = '';
        data.forEach(m=>{
            let cls = m.sender_role;
            let bg = cls=='admin'?'#ffe082':'#90caf9';
            let align = cls=='admin'?'left':'right';
            html += `<div class="messenger-message ${cls}" style="background:${bg}; text-align:${align}; padding:5px 10px; margin-bottom:5px; border-radius:5px;">
                        ${m.message}<br><small>${m.created_at}</small>
                     </div>`;
        });
        $('#messenger_box').html(html);
        $('#messenger_box').scrollTop($('#messenger_box')[0].scrollHeight);
    },'json');
}

// Send message
$('#send_msg_btn').click(function(){
    let msg = $('#msg_input').val().trim();
    if(!msg) return;
    $.post('user_messenger.php', {send_msg:1, message: msg}, function(){
        $('#msg_input').val('');
        loadMessages();
    });
});

// Auto-refresh messages every 2 seconds
setInterval(loadMessages, 2000);
loadMessages();
</script>
</body>
</html>
