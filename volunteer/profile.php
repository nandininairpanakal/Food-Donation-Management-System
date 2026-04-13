<?php
session_start();
require_once '../db_connect.php';
require_once 'includes/auth_check.php';

// Ensure volunteer is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$volunteer_user_id = $_SESSION['user_id'];

// Fetch volunteer profile
$sql = "SELECT v.volunteer_id, v.full_name, v.email, v.phone, v.availability
        FROM volunteers v
        WHERE v.user_id = ?";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    die("Prepare failed: " . $conn->error);
}
$stmt->bind_param("i", $volunteer_user_id);
$stmt->execute();
$result = $stmt->get_result();
$volunteer = $result->fetch_assoc();
$stmt->close();

// If no volunteer record exists, create one automatically
if (!$volunteer) {
    $insert_sql = "INSERT INTO volunteers (user_id, full_name, email, availability) 
                   SELECT user_id, username, email, 'Available' FROM users WHERE user_id = ?";
    $stmt = $conn->prepare($insert_sql);
    if (!$stmt) {
        die("Insert prepare failed: " . $conn->error);
    }
    $stmt->bind_param("i", $volunteer_user_id);
    $stmt->execute();
    $stmt->close();

    // Fetch the newly created volunteer record
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $volunteer_user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $volunteer = $result->fetch_assoc();
    $stmt->close();
}

// Handle availability update
$success_msg = '';
$error_msg = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_availability'])) {
    $new_availability = $_POST['availability'];
    $update_sql = "UPDATE volunteers SET availability = ? WHERE user_id = ?";
    $stmt = $conn->prepare($update_sql);
    if (!$stmt) {
        die("Update prepare failed: " . $conn->error);
    }
    $stmt->bind_param("si", $new_availability, $volunteer_user_id);
    if ($stmt->execute()) {
        $success_msg = "Availability updated successfully!";
        $volunteer['availability'] = $new_availability;
    } else {
        $error_msg = "Error updating availability: " . $stmt->error;
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Volunteer Profile</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { font-family: Arial, sans-serif; background: #f5f5f5; margin:0; padding:0; }
        .container { width: 90%; max-width: 700px; margin: 40px auto; }
        .card { border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        .card-header { background-color: #007bff; color: white; font-weight: bold; font-size: 1.2rem; border-top-left-radius: 15px; border-top-right-radius: 15px; }
        .form-control, .btn { border-radius: 8px; }
        .badge-available { background-color: #28a745; }
        .badge-limited { background-color: #ffc107; color: #212529; }
        .badge-unavailable { background-color: #dc3545; }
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
        <li><a href="volunteer_messages.php"><i class="fas fa-envelope"></i> Messages</a></li>
    </ul>
    <div class="logout">
        <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
</div>
<div class="container">
    <div class="card">
        <div class="card-header">
            Volunteer Profile
        </div>
        <div class="card-body">
            <?php if ($success_msg) echo '<div class="alert alert-success">'.$success_msg.'</div>'; ?>
            <?php if ($error_msg) echo '<div class="alert alert-danger">'.$error_msg.'</div>'; ?>

            <p><strong>Full Name:</strong> <?= htmlspecialchars($volunteer['full_name'] ?? 'N/A'); ?></p>
            <p><strong>Email:</strong> <?= htmlspecialchars($volunteer['email'] ?? 'N/A'); ?></p>
            <p><strong>Phone:</strong> <?= htmlspecialchars($volunteer['phone'] ?? 'N/A'); ?></p>
            <p><strong>Availability:</strong> 
                <?php
                    $avail = strtolower($volunteer['availability'] ?? 'unavailable');
                    if ($avail == 'available') echo '<span class="badge badge-available">Available</span>';
                    elseif ($avail == 'limited') echo '<span class="badge badge-limited">Limited</span>';
                    else echo '<span class="badge badge-unavailable">Unavailable</span>';
                ?>
            </p>

            <hr>
            <h5>Update Availability</h5>
            <form method="POST">
                <div class="mb-3">
                    <select name="availability" class="form-control" required>
                        <option value="Available" <?= ($volunteer['availability'] ?? '')=='Available'?'selected':''; ?>>Available</option>
                        <option value="Limited" <?= ($volunteer['availability'] ?? '')=='Limited'?'selected':''; ?>>Limited</option>
                        <option value="Unavailable" <?= ($volunteer['availability'] ?? '')=='Unavailable'?'selected':''; ?>>Unavailable</option>
                    </select>
                </div>
                <button type="submit" name="update_availability" class="btn btn-primary">Update</button>
            </form>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
