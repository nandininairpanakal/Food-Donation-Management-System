<?php
session_start();
require_once '../db_connect.php';

// ✅ Check if Admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

$admin_id = $_SESSION['admin_id'];

// ✅ Fetch all users (for recipient dropdown)
$users = $conn->query("SELECT user_id, username, role FROM users");

// ✅ Handle send message
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['message'])) {
    $receiver_name = trim($_POST['receiver_name']);
    $content = trim($_POST['message']);

    // Get receiver_id from username
    $stmt = $conn->prepare("SELECT user_id FROM users WHERE username = ?");
    $stmt->bind_param("s", $receiver_name);
    $stmt->execute();
    $stmt->bind_result($receiver_id);
    $stmt->fetch();
    $stmt->close();

    if (!empty($receiver_id) && !empty($content)) {
        $sql = "INSERT INTO messages (sender_id, receiver_id, content, sender_role) VALUES (?, ?, ?, 'admin')";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iis", $admin_id, $receiver_id, $content);
        $stmt->execute();
        $stmt->close();
        $success_msg = "Message sent successfully to $receiver_name!";
    } else {
        $error_msg = "Invalid user or message.";
    }
}

// ✅ Handle resolving issue
if (isset($_GET['resolve']) && is_numeric($_GET['resolve'])) {
    $msg_id = intval($_GET['resolve']);
    $update = $conn->prepare("UPDATE messages SET status='resolved' WHERE message_id=?");
    $update->bind_param("i", $msg_id);
    $update->execute();
    $update->close();
}

// ✅ Fetch all messages sent to admin
$sql = "SELECT m.*, u.username AS sender_name, u.role AS sender_role
        FROM messages m
        JOIN users u ON m.sender_id = u.user_id
        WHERE m.receiver_id = ? 
        ORDER BY m.sent_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $admin_id);
$stmt->execute();
$messages = $stmt->get_result();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Messages & Issues</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: Arial, sans-serif; background:#f5f5f5; margin:0; padding:0; }
        .sidebar {
            width: 240px;
            background: linear-gradient(180deg, #2E7D32 0%, #1B5E20 100%);
            color: white;
            height: 100vh;
            position: fixed;
            left: 0; top: 0;
            display: flex;
            flex-direction: column;
            align-items: stretch;
            box-shadow: 3px 0 10px rgba(0,0,0,0.1);
        }
        .sidebar h2 {
            text-align: center;
            padding: 25px 15px;
            border-bottom: 1px solid rgba(255,255,255,0.25);
            font-size: 22px;
            letter-spacing: 0.5px;
        }
        .sidebar ul { list-style:none; padding:0; margin:0; flex:1; }
        .sidebar ul li { margin:10px 0; }
        .sidebar ul li a {
            display:flex; align-items:center; color:#fff; text-decoration:none; padding:12px 20px;
            transition:0.3s; border-radius:6px;
        }
        .sidebar ul li a:hover { background:#0D47A1; }
        .sidebar .logout { margin-top:auto; padding:20px; }
        .sidebar .logout a { background:#C62828; color:#fff; padding:12px 20px; border-radius:6px; display:flex; align-items:center; text-decoration:none; }
        .container { margin-left:240px; padding:20px; }
        h1 { color:#1565C0; }
        .msg-form { background:#fff; padding:20px; border-radius:8px; box-shadow:0 2px 6px rgba(0,0,0,.1); margin-bottom:20px; }
        .msg-form input, .msg-form textarea, .msg-form select { width:100%; padding:10px; margin:10px 0; border:1px solid #ccc; border-radius:6px; }
        .btn { background:#1565C0; color:#fff; border:none; padding:10px 15px; border-radius:6px; cursor:pointer; }
        .btn:hover { background:#0D47A1; }
        .messages { background:#fff; padding:20px; border-radius:8px; box-shadow:0 2px 6px rgba(0,0,0,.1); }
        .messages ul { list-style:none; padding:0; }
        .messages li { border-bottom:1px solid #eee; padding:10px 0; }
        .messages li:last-child { border:none; }
        .status-resolved { color:green; font-weight:bold; }
        .action-links a { margin-left:10px; text-decoration:none; color:#1565C0; }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="logo">🍽️ Food Donation</div>
        <ul>
            <li><a href="admin_dashboard.php">🏠 Dashboard</a></li>
            <li><a href="manage_ngo.php">👥 Manage NGOs</a></li>
            <li><a href="manage_donations.php">🍲 Manage Donations</a></li>
            <li><a href="manage_volunteers.php">🙋 Volunteers</a></li>
            <li><a href="orphanages.php">🏠 Manage Orphanages</a></li>
            <li><a href="view_donors.php">🤝 View Donors</a></li>
            <li><a href="reports.php">📊 Reports</a></li>
            <li><a href="admin_messages.php">🔔 Messages</a></li>
        </ul>
        <div class="logout">
            <a href="admin_logout.php">🚪 Logout</a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container">
        <h1>Messages & Issues</h1>

        <?php if(isset($success_msg)) echo "<p style='color:green;'>$success_msg</p>"; ?>
        <?php if(isset($error_msg)) echo "<p style='color:red;'>$error_msg</p>"; ?>

        <!-- Send Message Form -->
        <div class="msg-form">
            <h2>Send a Message</h2>
            <form method="POST">
                <label>Send To (Username):</label>
                <select name="receiver_name" required>
                    <option value="">-- Select User --</option>
                    <?php while($u = $users->fetch_assoc()): ?>
                        <option value="<?php echo htmlspecialchars($u['username']); ?>">
                            <?php echo htmlspecialchars($u['username'] . " (" . ucfirst($u['role']) . ")"); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
                <label>Message:</label>
                <textarea name="message" rows="4" required></textarea>
                <button type="submit" class="btn">Send</button>
            </form>
        </div>

        <!-- Inbox -->
        <div class="messages">
            <h2>Inbox (User Issues)</h2>
            <ul>
                <?php if ($messages && $messages->num_rows > 0): ?>
                    <?php while($m = $messages->fetch_assoc()): ?>
                        <li>
                            <strong><?php echo htmlspecialchars($m['sender_name']); ?> (<?php echo ucfirst($m['sender_role']); ?>):</strong> 
                            <?php echo htmlspecialchars($m['content']); ?>
                            <small>(<?php echo $m['sent_at']; ?>)</small>
                            <?php if ($m['status'] == 'resolved'): ?>
                                <span class="status-resolved">✔ Resolved</span>
                            <?php else: ?>
                                <span class="action-links">
                                    <a href="?resolve=<?php echo $m['message_id']; ?>">Mark as Resolved</a>
                                </span>
                            <?php endif; ?>
                        </li>
                    <?php endwhile; ?>
                <?php else: ?>
                    <li>No messages yet.</li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</body>
</html>