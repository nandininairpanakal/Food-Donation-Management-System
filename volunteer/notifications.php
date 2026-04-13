<?php
session_start();
require_once '../db_connect.php';
require_once 'includes/auth_check.php';

$volunteer_id = $_SESSION['user_id'];
$sql = "SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $volunteer_id);
$stmt->execute();
$result = $stmt->get_result();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Notifications</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { font-family: Arial, sans-serif; background: #f5f5f5; margin:0; padding:0; }

        /* Sidebar Styling */
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: 220px;
            height: 100%;
            background: #2E7D32;
            color: #fff;
            display: flex;
            flex-direction: column;
            padding-top: 20px;
            box-shadow: 2px 0 5px rgba(0,0,0,.1);
            z-index: 1000;
        }
        .sidebar .logo {
            text-align: center;
            font-size: 1.5rem;
            font-weight: bold;
            margin-bottom: 30px;
        }
        .sidebar ul {
            list-style: none;
            padding: 0;
            margin: 0;
            flex: 1;
        }
        .sidebar ul li {
            margin: 10px 0;
        }
        .sidebar ul li a {
            display: flex;
            align-items: center;
            text-decoration: none;
            color: #fff;
            padding: 12px 20px;
            border-radius: 6px;
            transition: 0.3s;
        }
        .sidebar ul li a i {
            margin-right: 12px;
        }
        .sidebar ul li a:hover {
            background: #1B5E20;
        }
        .sidebar .logout {
            margin-top: auto;
            padding: 20px;
        }
        .sidebar .logout a {
            display: flex;
            align-items: center;
            text-decoration: none;
            color: #fff;
            padding: 12px 20px;
            border-radius: 6px;
            background: #C62828; /* Red logout button */
            transition: 0.3s;
        }
        .sidebar .logout a i {
            margin-right: 12px;
        }
        .sidebar .logout a:hover {
            background: #B71C1C;
        }

        /* Main Content Styling */
        .container {
            margin-left: 240px; /* Leave space for sidebar */
            padding: 20px;
            min-height: 100vh;
        }
        h2 { color: #2E7D32; margin-bottom: 20px; }

        /* Notification List Styling */
        .notification-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .notification-list li {
            background: #fff;
            padding: 15px 20px;
            margin-bottom: 10px;
            border-radius: 8px;
            box-shadow: 0 2px 6px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: 0.3s;
        }
        .notification-list li:hover {
            background: #e8f5e9;
        }
        .notification-list li small {
            color: #888;
            font-size: 0.85rem;
        }

        .no-notifications {
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 6px rgba(0,0,0,0.1);
            color: #555;
            text-align: center;
        }

        @media (max-width: 768px) {
            .sidebar { width: 60px; }
            .container { margin-left: 70px; }
            .sidebar .logo { font-size: 1rem; }
            .sidebar ul li a { padding: 10px; font-size: 0.9rem; }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="logo">Volunteer</div>
        <ul>
            <li><a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
            <li><a href="profile.php"><i class="fas fa-user"></i> Profile</a></li>
            <li><a href="tasks.php"><i class="fas fa-clipboard-list"></i> Task Details</a></li>
            <li><a href="notifications.php"><i class="fas fa-bell"></i> Notifications</a></li>
            <li><a href="messages.php"><i class="fas fa-envelope"></i> Messages</a></li>
        </ul>
        <div class="logout">
            <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container">
        <h2>Notifications</h2>

        <?php if($result && $result->num_rows > 0): ?>
            <ul class="notification-list">
                <?php while($n = $result->fetch_assoc()): ?>
                    <li>
                        <span><?php echo htmlspecialchars($n['message']); ?></span>
                        <small><?php echo date("d M Y H:i", strtotime($n['created_at'])); ?></small>
                    </li>
                <?php endwhile; ?>
            </ul>
        <?php else: ?>
            <div class="no-notifications">
                No notifications yet.
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
