<?php
session_start();
require_once '../db_connect.php';

// 1. Check if user is logged in as Volunteer
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'volunteer') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// 2. Get the actual Volunteer ID from the database (Fix for ID mismatch)
$stmt = $conn->prepare("SELECT volunteer_id FROM volunteers WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result();

if($res->num_rows === 0) {
    die("Error: Volunteer profile not found.");
}

$volunteer_id = $res->fetch_assoc()['volunteer_id'];
$stmt->close();

// 3. Fetch Assigned Tasks
$sql = "SELECT d.donation_id, d.food_type, d.quantity, d.pickup_address, d.status, a.assigned_at
        FROM assigned_volunteers a
        JOIN donations d ON a.donation_id = d.donation_id
        WHERE a.volunteer_id = ?
        ORDER BY a.assigned_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $volunteer_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Assigned Tasks</title>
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
        .sidebar h2 {
            text-align: center;
            padding: 20px 0;
            border-bottom: 1px solid rgba(255,255,255,0.2);
            margin: 0;
            font-size: 20px;
        }
        .sidebar ul { list-style:none; padding:0; margin:0; }
        .sidebar ul li { margin:0; }
        .sidebar ul li a {
            display: flex;
            align-items: center;
            padding: 15px 20px;
            color: #fff;
            text-decoration: none;
            transition: 0.3s;
            border-left: 4px solid transparent;
        }
        .sidebar ul li a:hover { background: #1B5E20; border-left: 4px solid #4CAF50; }
        .sidebar ul li a i { margin-right: 10px; width: 20px; text-align: center; }
        
        .logout {
            margin-top: auto;
            padding: 15px 20px;
            background: #C62828;
            text-align: center;
        }
        .logout a { color: #fff; text-decoration: none; font-weight: bold; display: block; }
        .logout:hover { background: #B71C1C; }

        /* Main Content */
        .main-content {
            margin-left: 240px;
            padding: 30px;
            width: 100%;
        }

        h2.page-title { color: #2E7D32; margin-bottom: 20px; border-bottom: 2px solid #2E7D32; padding-bottom: 10px; display: inline-block; }

        /* Table Styles */
        table { width: 100%; border-collapse: collapse; background: #fff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        th, td { padding: 15px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #2E7D32; color: white; font-weight: 600; }
        tr:hover { background-color: #f9f9f9; }

        .status { padding: 5px 10px; border-radius: 15px; font-size: 12px; font-weight: bold; text-transform: uppercase; }
        .status-pending { background: #FFF3CD; color: #856404; }
        .status-accepted { background: #CCE5FF; color: #004085; }
        .status-picked_up { background: #D1ECF1; color: #0C5460; }
        .status-delivered { background: #D4EDDA; color: #155724; }

        .btn-view {
            background: #2E7D32; color: white; padding: 8px 12px; 
            text-decoration: none; border-radius: 4px; font-size: 13px;
        }
        .btn-view:hover { background: #1B5E20; }
        
        .empty-state {
            text-align: center;
            padding: 40px;
            color: #666;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }
    </style>
</head>
<body>

    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <h2>Volunteer Panel</h2>
        </div>
        <ul class="sidebar-menu">
            <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="profile.php"><i class="fas fa-user"></i> Profile</a></li>
            <li><a href="assigned_tasks.php" style="background: #1B5E20; border-left: 4px solid #4CAF50;"><i class="fas fa-tasks"></i> Assigned Tasks</a></li>
            <!-- <li><a href="task_details.php"><i class="fas fa-clipboard-list"></i> Task Details</a></li> -->
            <li><a href="notifications.php"><i class="fas fa-bell"></i> Notifications</a></li>
            <li><a href="messages.php"><i class="fas fa-envelope"></i> Messages</a></li>
            <li><a href="feedback.php"><i class="fas fa-comment"></i> Feedback</a></li>
        </ul>
        <div class="logout">
            <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <h2 class="page-title">📦 Your Assigned Tasks</h2>

        <?php if($result->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Food Type</th>
                        <th>Quantity</th>
                        <th>Pickup Address</th>
                        <th>Assigned Date</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php while($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td>#<?php echo $row['donation_id']; ?></td>
                        <td><?php echo htmlspecialchars($row['food_type']); ?></td>
                        <td><?php echo htmlspecialchars($row['quantity']); ?></td>
                        <td><?php echo htmlspecialchars($row['pickup_address']); ?></td>
                        <td><?php echo date("d M Y", strtotime($row['assigned_at'])); ?></td>
                        <td>
                            <span class="status status-<?= strtolower($row['status']); ?>">
                                <?= ucfirst(str_replace('_', ' ', $row['status'])); ?>
                            </span>
                        </td>
                        <td>
                            <a href="task_details.php?id=<?php echo $row['donation_id']; ?>" class="btn-view">
                                View Details
                            </a>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="empty-state">
                <h3>No tasks assigned yet.</h3>
                <p>When an NGO assigns you a donation pickup, it will appear here.</p>
            </div>
        <?php endif; ?>
    </div>

</body>
</html>