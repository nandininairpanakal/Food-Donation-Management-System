<?php
session_start();
require_once '../db_connect.php';
require_once 'includes/auth_check.php'; // Ensure user is logged in as volunteer

// 1. Get Volunteer ID & Donation ID
$volunteer_user_id = $_SESSION['user_id'];

// Get actual volunteer_id (Fix for ID mismatch)
$stmt_v = $conn->prepare("SELECT volunteer_id FROM volunteers WHERE user_id = ?");
$stmt_v->bind_param("i", $volunteer_user_id);
$stmt_v->execute();
$res_v = $stmt_v->get_result();
$volunteer_id = ($res_v->num_rows > 0) ? $res_v->fetch_assoc()['volunteer_id'] : 0;
$stmt_v->close();

$donation_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// 2. Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $status = $_POST['status'];

    // Validate status
    $allowed_statuses = ['accepted', 'picked_up', 'delivered'];
    if (!in_array($status, $allowed_statuses)) {
        $error = "Invalid status selected.";
    } else {
        // Update donation status only if assigned to this volunteer
        $sql = "UPDATE donations d
                JOIN assigned_volunteers a ON d.donation_id = a.donation_id
                SET d.status = ?
                WHERE d.donation_id = ? AND a.volunteer_id = ?";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sii", $status, $donation_id, $volunteer_id);
        
        if ($stmt->execute() && $stmt->affected_rows > 0) {
            // Log the action
            $log_sql = "INSERT INTO donation_logs (donation_id, action, performed_by) VALUES (?, ?, ?)";
            $action = "Status updated to " . ucfirst(str_replace('_', ' ', $status));
            // Note: performed_by logs user_id usually, check your convention
            $log_stmt = $conn->prepare($log_sql);
            $log_stmt->bind_param("isi", $donation_id, $action, $volunteer_user_id);
            $log_stmt->execute();
            $log_stmt->close();

            // Redirect with success message
            header("Location: assigned_tasks.php?msg=status_updated");
            exit();
        } else {
            $error = "Failed to update status. Ensure the task is assigned to you.";
        }
        $stmt->close();
    }
}

// 3. Fetch Current Status (Optional, for pre-selecting)
$current_status = '';
$sql_get = "SELECT d.status FROM donations d 
            JOIN assigned_volunteers a ON d.donation_id = a.donation_id
            WHERE d.donation_id = ? AND a.volunteer_id = ?";
$stmt_get = $conn->prepare($sql_get);
$stmt_get->bind_param("ii", $donation_id, $volunteer_id);
$stmt_get->execute();
$res_get = $stmt_get->get_result();
if ($row = $res_get->fetch_assoc()) {
    $current_status = $row['status'];
} else {
    // Redirect if donation not found or not assigned
    header("Location: assigned_tasks.php"); 
    exit();
}
$stmt_get->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Update Status</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Segoe UI', Tahoma, sans-serif; background: #f4f6f9; margin: 0; display: flex; }

        /* Sidebar Styling (Consistent with other pages) */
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
        .sidebar ul li { margin:0; }
        .sidebar ul li a {
            display: flex; align-items: center; padding: 15px 20px; color: #fff; text-decoration: none; transition: 0.3s; border-left: 4px solid transparent;
        }
        .sidebar ul li a:hover { background: #1B5E20; border-left: 4px solid #4CAF50; }
        .sidebar ul li a i { margin-right: 10px; width: 20px; text-align: center; }
        .logout { margin-top: auto; padding: 15px 20px; background: #C62828; text-align: center; }
        .logout a { color: #fff; text-decoration: none; font-weight: bold; display: block; }
        .logout:hover { background: #B71C1C; }

        /* Main Content */
        .main-content { margin-left: 240px; padding: 40px; width: 100%; display: flex; justify-content: center; align-items: flex-start; min-height: 100vh; }

        /* Form Card */
        .card {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 500px;
        }
        
        h2.title { text-align: center; color: #2E7D32; margin-bottom: 25px; font-size: 24px; border-bottom: 2px solid #eee; padding-bottom: 15px; }

        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; font-weight: 600; color: #555; }
        
        select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 16px;
            background-color: #fff;
            transition: border-color 0.3s;
        }
        select:focus { border-color: #2E7D32; outline: none; }

        .btn {
            width: 100%;
            padding: 12px;
            background: #2E7D32;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: background 0.3s;
        }
        .btn:hover { background: #1B5E20; }
        
        .btn-cancel {
            display: block; text-align: center; margin-top: 15px; color: #777; text-decoration: none; font-size: 14px;
        }
        .btn-cancel:hover { color: #333; }

        .alert { padding: 12px; border-radius: 6px; margin-bottom: 20px; text-align: center; font-size: 14px; }
        .alert-error { background: #FFEBEE; color: #C62828; border: 1px solid #FFCDD2; }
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
        <div class="card">
            <h2 class="title"><i class="fas fa-edit"></i> Update Task Status</h2>
            
            <?php if(isset($error)): ?>
                <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label for="status">Select New Status:</label>
                    <select name="status" id="status" required>
                        <option value="accepted" <?= ($current_status == 'accepted') ? 'selected' : '' ?>>Accepted (I will pick this up)</option>
                        <option value="picked_up" <?= ($current_status == 'picked_up') ? 'selected' : '' ?>>Picked Up (Food collected)</option>
                        <option value="delivered" <?= ($current_status == 'delivered') ? 'selected' : '' ?>>Delivered (Task Completed)</option>
                    </select>
                </div>

                <button type="submit" class="btn">Update Status</button>
                <a href="assigned_tasks.php" class="btn-cancel">Cancel & Go Back</a>
            </form>
        </div>
    </div>

</body>
</html>