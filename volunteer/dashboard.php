<?php
session_start();
require_once '../db_connect.php';
require_once 'includes/auth_check.php';

// -------------------------------------------
// FIXED SESSION VARIABLES
// Volunteer login stores: user_id & username
// -------------------------------------------
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$volunteer_user_id = $_SESSION['user_id']; // Renamed for clarity, though it's bound below
$volunteer_name = $_SESSION['username'];

// ****************************** FIX START ******************************
// 1. Get the actual volunteer_id from the volunteers table using the user_id.
$stmt = $conn->prepare("SELECT volunteer_id FROM volunteers WHERE user_id = ?");
$stmt->bind_param("i", $volunteer_user_id);
$stmt->execute();
$volunteer_result = $stmt->get_result();
$volunteer_row = $volunteer_result->fetch_assoc();
$volunteer_id = $volunteer_row['volunteer_id'] ?? 0; // Use this ID for task filtering
// Close stmt to reuse $stmt later
$stmt->close(); 
// ******************************* FIX END *******************************

// Fetch total assigned tasks
$sql_total = "SELECT COUNT(*) AS total FROM assigned_volunteers WHERE volunteer_id = ?";
$stmt = $conn->prepare($sql_total);
$stmt->bind_param("i", $volunteer_id); // Now uses the correct volunteer_id
$stmt->execute();
$total_result = $stmt->get_result()->fetch_assoc();
$total_tasks = $total_result['total'] ?? 0;
// ... rest of the code remains the same ...
$stmt->close();

// Fetch pending tasks
$sql_pending = "SELECT COUNT(*) AS pending 
                FROM donations d
                JOIN assigned_volunteers av ON d.donation_id = av.donation_id
                WHERE av.volunteer_id = ? AND d.status = 'pending'";
$stmt = $conn->prepare($sql_pending);
$stmt->bind_param("i", $volunteer_id);
$stmt->execute();
$pending_result = $stmt->get_result()->fetch_assoc();
$pending_tasks = $pending_result['pending'] ?? 0;
$stmt->close();

// Fetch completed tasks
$sql_completed = "SELECT COUNT(*) AS completed 
                  FROM donations d
                  JOIN assigned_volunteers av ON d.donation_id = av.donation_id
                  WHERE av.volunteer_id = ? AND d.status = 'delivered'";
$stmt = $conn->prepare($sql_completed);
$stmt->bind_param("i", $volunteer_id);
$stmt->execute();
$completed_result = $stmt->get_result()->fetch_assoc();
$completed_tasks = $completed_result['completed'] ?? 0;
$stmt->close();

// Fetch recent tasks
$sql_recent = "SELECT d.donation_id, d.food_type, d.quantity, d.pickup_address, d.status, d.created_at
               FROM donations d
               JOIN assigned_volunteers av ON d.donation_id = av.donation_id
               WHERE av.volunteer_id = ?
               ORDER BY d.created_at DESC LIMIT 5";
$stmt = $conn->prepare($sql_recent);
$stmt->bind_param("i", $volunteer_id);
$stmt->execute();
$recent_tasks = $stmt->get_result();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Volunteer Dashboard</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: Arial, sans-serif; background: #f5f5f5; margin:0; padding:0; }

        .sidebar {
            position: fixed; top: 0; left: 0;
            width: 220px; height: 100%;
            background: #2E7D32; color: #fff;
            display: flex; flex-direction: column;
            padding-top: 20px; box-shadow: 2px 0 5px rgba(0,0,0,.1);
        }
        .sidebar .logo { text-align:center; font-size:1.5rem; font-weight:bold; margin-bottom:30px; }
        .sidebar ul { list-style:none; padding:0; margin:0; }
        .sidebar ul li { margin:10px 0; }
        .sidebar ul li a {
            display:flex; align-items:center;
            padding:12px 20px; text-decoration:none; color:#fff;
            border-radius:6px; transition:0.3s;
        }
        .sidebar ul li a:hover { background:#1B5E20; }
        .container { margin-left:240px; padding:20px; }
        h1 { color:#2E7D32; }

        .stats { display:flex; gap:20px; margin-top:20px; }
        .stat-card { flex:1; background:#fff; padding:20px; border-radius:8px; box-shadow:0 2px 6px rgba(0,0,0,.1); text-align:center; }
        table { width:100%; border-collapse:collapse; background:#fff; margin-top:20px; }
        th,td { padding:12px; border-bottom:1px solid #ddd; }
        th { background:#4CAF50; color:#fff; }
        .status { padding:5px 10px; border-radius:4px; }
        .pending { background:#FFC107; }
        .delivered { background:#4CAF50; color:#fff; }
        .accepted { background:#2196F3; color:#fff; }

        .logout a { background:#C62828; padding:12px 20px; display:block; border-radius:6px; }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="logo">Volunteer</div>
    <ul>
        <li><a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
        <li><a href="profile.php"><i class="fas fa-user"></i> Profile</a></li>
        <li><a href="task_details.php"><i class="fas fa-clipboard-list"></i> Task Details</a></li>
        <li><a href="notifications.php"><i class="fas fa-bell"></i> Notifications</a></li>
        <li><a href="messages.php"><i class="fas fa-envelope"></i> Messages</a></li>
    </ul>
    <div class="logout">
        <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
</div>

<div class="container">
    <h1>Welcome, <?php echo htmlspecialchars($volunteer_name); ?> 👋</h1>

    <div class="stats">
        <div class="stat-card"><h3><?= $total_tasks ?></h3><p>Total Tasks</p></div>
        <div class="stat-card"><h3><?= $pending_tasks ?></h3><p>Pending</p></div>
        <div class="stat-card"><h3><?= $completed_tasks ?></h3><p>Completed</p></div>
    </div>

    <h2>Recent Assignments</h2>
    <table>
        <thead>
        <tr>
            <th>Food Type</th>
            <th>Quantity</th>
            <th>Pickup Address</th>
            <th>Status</th>
            <th>Assigned Date</th>
        </tr>
        </thead>
        <tbody>
        <?php if ($recent_tasks->num_rows > 0): ?>
            <?php while ($task = $recent_tasks->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($task['food_type']) ?></td>
                    <td><?= htmlspecialchars($task['quantity']) ?></td>
                    <td><?= htmlspecialchars($task['pickup_address']) ?></td>
                    <td><span class="status <?= $task['status'] ?>"><?= ucfirst($task['status']) ?></span></td>
                    <td><?= date("d M Y", strtotime($task['created_at'])) ?></td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr><td colspan="5">No tasks assigned yet.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

</body>
</html>
