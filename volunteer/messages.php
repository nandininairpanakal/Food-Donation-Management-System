<?php
session_start();
require_once '../db_connect.php';

// 1. Check if user is logged in as Volunteer
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'volunteer') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id']; // The logged-in volunteer's user_id
$volunteer_id = 0;
$assigned_ngo_id = 0;

// 2. Get Volunteer Details (ID and Assigned NGO)
$stmt = $conn->prepare("SELECT volunteer_id, ngo_id FROM volunteers WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result();
if ($row = $res->fetch_assoc()) {
    $volunteer_id = $row['volunteer_id'];
    $assigned_ngo_id = $row['ngo_id']; // This links the volunteer to their NGO
}
$stmt->close();

// 3. Handle Sending Messages
$msg_success = "";
$msg_error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $receiver_id = intval($_POST['receiver_id']);
    $content = trim($_POST['content']);

    if ($receiver_id > 0 && !empty($content)) {
        $stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, content, sender_role) VALUES (?, ?, ?, 'volunteer')");
        $stmt->bind_param("iis", $user_id, $receiver_id, $content);
        
        if ($stmt->execute()) {
            $msg_success = "Message sent successfully!";
        } else {
            $msg_error = "Error sending message.";
        }
        $stmt->close();
    } else {
        $msg_error = "Please select a recipient and write a message.";
    }
}

// 4. Fetch Recipient Options

// A. Admins
$admins = $conn->query("SELECT user_id, username FROM users WHERE role = 'admin'");

// B. The Assigned NGO
$my_ngo = null;
if ($assigned_ngo_id) {
    // Join NGOs table with Users table to get the NGO's user_id for messaging
    $stmt_ngo = $conn->prepare("SELECT u.user_id, n.organization_name 
                                FROM ngos n 
                                JOIN users u ON n.user_id = u.user_id 
                                WHERE n.ngo_id = ?");
    $stmt_ngo->bind_param("i", $assigned_ngo_id);
    $stmt_ngo->execute();
    $my_ngo = $stmt_ngo->get_result()->fetch_assoc();
    $stmt_ngo->close();
}

// C. Donors (Only those linked to tasks assigned to this volunteer)
$donors = [];
$sql_donors = "SELECT DISTINCT u.user_id, u.username 
               FROM donations d
               JOIN assigned_volunteers av ON d.donation_id = av.donation_id
               JOIN users u ON d.user_id = u.user_id
               WHERE av.volunteer_id = ?";
$stmt_d = $conn->prepare($sql_donors);
$stmt_d->bind_param("i", $volunteer_id);
$stmt_d->execute();
$res_d = $stmt_d->get_result();
while ($row_d = $res_d->fetch_assoc()) {
    $donors[] = $row_d;
}
$stmt_d->close();


// 5. Fetch Inbox Messages
$sql_inbox = "SELECT m.*, u.username AS sender_name, u.role AS sender_role
              FROM messages m
              JOIN users u ON m.sender_id = u.user_id
              WHERE m.receiver_id = ?
              ORDER BY m.sent_at DESC";
$stmt_inbox = $conn->prepare($sql_inbox);
$stmt_inbox->bind_param("i", $user_id);
$stmt_inbox->execute();
$inbox = $stmt_inbox->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Volunteer Messages</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Segoe UI', Tahoma, sans-serif; background: #f4f6f9; margin: 0; display: flex; }

        /* Sidebar Styling */
        .sidebar {
            width: 240px;
            background: #2E7D32;
            color: #fff;
            height: 100vh;
            position: fixed;
            top: 0; left: 0;
            display: flex;
            flex-direction: column;
            box-shadow: 2px 0 5px rgba(0,0,0,0.1);
            z-index: 1000;
        }
        .sidebar h2 { text-align: center; padding: 20px 0; border-bottom: 1px solid rgba(255,255,255,0.2); margin: 0; font-size: 20px; }
        .sidebar ul { list-style:none; padding:0; margin:0; }
        .sidebar ul li a {
            display: flex; align-items: center; padding: 15px 20px; color: #fff; text-decoration: none; transition: 0.3s; border-left: 4px solid transparent;
        }
        .sidebar ul li a:hover { background: #1B5E20; border-left: 4px solid #4CAF50; }
        .sidebar ul li a i { margin-right: 10px; width: 20px; text-align: center; }
        .logout { margin-top: auto; padding: 15px 20px; background: #C62828; text-align: center; }
        .logout a { color: #fff; text-decoration: none; font-weight: bold; display: block; }

        /* Main Content */
        .main-content { margin-left: 240px; padding: 30px; width: 100%; }
        h2.page-title { color: #2E7D32; border-bottom: 2px solid #2E7D32; padding-bottom: 10px; margin-bottom: 20px; }

        /* Form Styles */
        .message-form-card { background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); margin-bottom: 30px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; font-weight: 600; margin-bottom: 5px; color: #555; }
        select, textarea { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; }
        .btn-send { background: #2E7D32; color: white; border: none; padding: 10px 20px; border-radius: 4px; cursor: pointer; font-size: 16px; }
        .btn-send:hover { background: #1B5E20; }

        /* Inbox Styles */
        .message-list { list-style: none; padding: 0; }
        .message-item { background: #fff; border-radius: 8px; padding: 15px; margin-bottom: 15px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); border-left: 5px solid #ccc; }
        .message-item.unread { border-left-color: #d32f2f; background: #fff5f5; }
        .meta { display: flex; justify-content: space-between; color: #777; font-size: 0.9rem; margin-bottom: 8px; }
        .sender-name { font-weight: bold; color: #2E7D32; }
        .msg-content { font-size: 1rem; color: #333; }

        .alert { padding: 10px; margin-bottom: 15px; border-radius: 5px; }
        .alert-success { background: #d4edda; color: #155724; }
        .alert-danger { background: #f8d7da; color: #721c24; }
    </style>
</head>
<body>

    <div class="sidebar">
        <div class="sidebar-header">
            <h2>Volunteer Panel</h2>
        </div>
        <ul class="sidebar-menu">
            <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="profile.php"><i class="fas fa-user"></i> Profile</a></li>
            <li><a href="assigned_tasks.php"><i class="fas fa-tasks"></i> Assigned Tasks</a></li>
            <li><a href="notifications.php"><i class="fas fa-bell"></i> Notifications</a></li>
            <li><a href="messages.php" style="background: #1B5E20; border-left: 4px solid #4CAF50;"><i class="fas fa-envelope"></i> Messages</a></li>
            <li><a href="feedback.php"><i class="fas fa-comment"></i> Feedback</a></li>
        </ul>
        <div class="logout">
            <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>

    <div class="main-content">
        <h2 class="page-title">📨 Messages</h2>

        <?php if ($msg_success): ?>
            <div class="alert alert-success"><?= htmlspecialchars($msg_success) ?></div>
        <?php endif; ?>
        <?php if ($msg_error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($msg_error) ?></div>
        <?php endif; ?>

        <div class="message-form-card">
            <h3>Compose Message</h3>
            <form method="POST">
                <div class="form-group">
                    <label>To:</label>
                    <select name="receiver_id" required>
                        <option value="">-- Select Recipient --</option>
                        
                        <optgroup label="Admins">
                            <?php while($admin = $admins->fetch_assoc()): ?>
                                <option value="<?= $admin['user_id'] ?>">Admin: <?= htmlspecialchars($admin['username']) ?></option>
                            <?php endwhile; ?>
                        </optgroup>

                        <optgroup label="My NGO">
                            <?php if ($my_ngo): ?>
                                <option value="<?= $my_ngo['user_id'] ?>">NGO: <?= htmlspecialchars($my_ngo['organization_name']) ?></option>
                            <?php else: ?>
                                <option disabled>No NGO Assigned</option>
                            <?php endif; ?>
                        </optgroup>

                        <optgroup label="My Task Donors">
                            <?php if (!empty($donors)): ?>
                                <?php foreach($donors as $donor): ?>
                                    <option value="<?= $donor['user_id'] ?>">Donor: <?= htmlspecialchars($donor['username']) ?></option>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <option disabled>No active donors linked</option>
                            <?php endif; ?>
                        </optgroup>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Message:</label>
                    <textarea name="content" rows="4" placeholder="Type your message here..." required></textarea>
                </div>

                <button type="submit" name="send_message" class="btn-send">Send Message</button>
            </form>
        </div>

        <h3>📥 Inbox</h3>
        <?php if ($inbox->num_rows > 0): ?>
            <ul class="message-list">
                <?php while($msg = $inbox->fetch_assoc()): ?>
                    <li class="message-item">
                        <div class="meta">
                            <span class="sender-name">
                                <i class="fas fa-user-circle"></i> 
                                <?= htmlspecialchars($msg['sender_name']) ?> 
                                (<?= ucfirst($msg['sender_role']) ?>)
                            </span>
                            <span><?= date("M d, Y h:i A", strtotime($msg['sent_at'])) ?></span>
                        </div>
                        <div class="msg-content">
                            <?= nl2br(htmlspecialchars($msg['content'])) ?>
                        </div>
                    </li>
                <?php endwhile; ?>
            </ul>
        <?php else: ?>
            <p class="text-muted">No messages received yet.</p>
        <?php endif; ?>

    </div>

</body>
</html>