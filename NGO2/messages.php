<?php
session_start();
require_once '../db_connect.php';

// 1. Check if user is logged in as NGO
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'ngo') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id']; // The NGO's User ID from the users table
$success_msg = "";
$error_msg = "";

// 2. Handle Sending a Reply
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['send_message'])) {
    $receiver_id = intval($_POST['receiver_id']);
    $content = trim($_POST['content']);

    if (!empty($receiver_id) && !empty($content)) {
        // Insert reply into messages table
        $stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, content, sender_role) VALUES (?, ?, ?, 'ngo')");
        if ($stmt) {
            $stmt->bind_param("iis", $user_id, $receiver_id, $content);
            if ($stmt->execute()) {
                $success_msg = "Message sent successfully!";
            } else {
                $error_msg = "Failed to send message.";
            }
            $stmt->close();
        } else {
            $error_msg = "Database error: " . $conn->error;
        }
    } else {
        $error_msg = "Message cannot be empty.";
    }
}

// 3. Fetch Messages (Inbox)
// We join with the users table to get the sender's name. 
// NOTE: If the Admin sent the message, sender_id might correspond to an Admin ID. 
// If Admin is not in the 'users' table, the JOIN might miss the name, so we use a LEFT JOIN.
$sql = "
    SELECT m.*, u.username AS sender_name, u.role AS sender_user_role
    FROM messages m
    LEFT JOIN users u ON m.sender_id = u.user_id
    WHERE m.receiver_id = ?
    ORDER BY m.sent_at DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>NGO Messages</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f4f6f9; margin: 0; display: flex; }
        
        /* Simple Sidebar (Matches Dashboard) */
        .sidebar { width: 240px; background: #1976D2; color: #fff; height: 100vh; position: fixed; padding-top: 20px; }
        .sidebar h2 { text-align: center; margin-bottom: 20px; font-size: 22px; border-bottom: 1px solid rgba(255,255,255,0.2); padding-bottom: 10px; }
        .sidebar a { display: block; padding: 12px 20px; color: #fff; text-decoration: none; font-size: 16px; transition: 0.3s; }
        .sidebar a:hover { background: #1565C0; }
        
        /* Main Content */
        .main-content { margin-left: 240px; padding: 30px; width: 100%; }
        h1 { color: #333; margin-bottom: 20px; }

        /* Message Card Styles */
        .message-card { background: #fff; border-radius: 8px; padding: 20px; margin-bottom: 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.08); border-left: 5px solid #1976D2; }
        .meta { font-size: 0.9rem; color: #666; margin-bottom: 10px; display: flex; justify-content: space-between; }
        .sender { font-weight: bold; color: #1976D2; }
        .content { font-size: 1rem; color: #333; line-height: 1.5; margin-bottom: 15px; }
        
        /* Form Styles */
        .reply-box { margin-top: 15px; padding-top: 15px; border-top: 1px solid #eee; display: none; } /* Hidden by default */
        textarea { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 5px; margin-bottom: 10px; font-family: inherit; }
        .btn { padding: 8px 15px; border: none; border-radius: 5px; cursor: pointer; font-size: 14px; }
        .btn-reply { background: #1976D2; color: white; }
        .btn-send { background: #2E7D32; color: white; }
        .btn:hover { opacity: 0.9; }

        .alert { padding: 15px; margin-bottom: 20px; border-radius: 5px; }
        .alert-success { background: #d4edda; color: #155724; }
        .alert-error { background: #f8d7da; color: #721c24; }
    </style>
</head>
<body>

    <!-- Sidebar -->
    <div class="sidebar">
        <h2>NGO Panel</h2>
        <a href="ngo_dashboard.php">🏠 Dashboard</a>
        <a href="assigned_donations.php">🍲 View Donations</a>
        <a href="ngo_manage_volunteers.php">🙋 Manage Volunteers</a>
        <a href="messages.php" style="background: #1565C0;">💬 Messages</a>
        <a href="reports.php">📊 Reports</a>
        <a href="ngo_logout.php">🚪 Logout</a>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <h1>💬 Messages Inbox</h1>

        <?php if ($success_msg): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success_msg) ?></div>
        <?php endif; ?>
        <?php if ($error_msg): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error_msg) ?></div>
        <?php endif; ?>

        <?php if ($result && $result->num_rows > 0): ?>
            <?php while ($row = $result->fetch_assoc()): ?>
                <div class="message-card">
                    <div class="meta">
                        <span class="sender">
                            <i class="fas fa-user-circle"></i> 
                            <?= htmlspecialchars($row['sender_name'] ?? 'Admin/System') ?> 
                            (<?= ucfirst($row['sender_role']) ?>)
                        </span>
                        <span><?= date('M d, Y h:i A', strtotime($row['sent_at'])) ?></span>
                    </div>
                    <div class="content">
                        <?= nl2br(htmlspecialchars($row['content'])) ?>
                    </div>
                    
                    <!-- Reply Button -->
                    <button class="btn btn-reply" onclick="toggleReply(<?= $row['message_id'] ?>)">
                        <i class="fas fa-reply"></i> Reply
                    </button>

                    <!-- Reply Form -->
                    <div class="reply-box" id="reply-form-<?= $row['message_id'] ?>">
                        <form method="POST" action="">
                            <input type="hidden" name="receiver_id" value="<?= $row['sender_id'] ?>">
                            <textarea name="content" rows="3" placeholder="Write your reply here..." required></textarea>
                            <button type="submit" name="send_message" class="btn btn-send">Send Reply</button>
                        </form>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p>No messages found.</p>
        <?php endif; ?>
    </div>

    <script>
        function toggleReply(id) {
            var form = document.getElementById('reply-form-' + id);
            if (form.style.display === 'block') {
                form.style.display = 'none';
            } else {
                form.style.display = 'block';
            }
        }
    </script>
</body>
</html>