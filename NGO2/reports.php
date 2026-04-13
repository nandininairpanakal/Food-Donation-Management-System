<?php
session_start();
require_once('../db_connect.php');

if (!isset($_SESSION['ngo_id'])) {
    header("Location: ../login.php");
    exit();
}

$ngo_id = $_SESSION['ngo_id'];
$error = "";

// -----------------------------
// FETCH TOTAL DONATIONS
// -----------------------------
$q1 = $conn->query("SELECT COUNT(*) AS total FROM donations WHERE assigned_ngo=$ngo_id");
if (!$q1) { die("Donations Query Failed: " . $conn->error); }
$total_donations = $q1->fetch_assoc()['total'];

// -----------------------------
// FETCH COMPLETED DONATIONS
// -----------------------------
$q2 = $conn->query("SELECT COUNT(*) AS total FROM donations 
                    WHERE assigned_ngo=$ngo_id AND status='delivered'");
$completed = $q2->fetch_assoc()['total'];

// -----------------------------
// FETCH PENDING DONATIONS
// -----------------------------
$q3 = $conn->query("SELECT COUNT(*) AS total FROM donations 
                    WHERE assigned_ngo=$ngo_id AND status='pending'");
$pending = $q3->fetch_assoc()['total'];

// -----------------------------
// FETCH ACCEPTED BUT NOT DELIVERED
// -----------------------------
$q4 = $conn->query("SELECT COUNT(*) AS total FROM donations 
                    WHERE assigned_ngo=$ngo_id AND status='accepted'");
$accepted = $q4->fetch_assoc()['total'];

// -----------------------------
// FETCH PICKED-UP DONATIONS
// -----------------------------
$q5 = $conn->query("SELECT COUNT(*) AS total FROM donations 
                    WHERE assigned_ngo=$ngo_id AND status='picked_up'");
$picked = $q5->fetch_assoc()['total'];

?>
<!DOCTYPE html>
<html>
<head>
    <title>NGO Reports</title>
    <link rel="stylesheet" 
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">

    <style>
        /* Layout & Sidebar CSS */
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            background: #e8f0ff; 
            margin: 0; 
            display: flex;
        }

        /* Sidebar Styling */
        .sidebar {
            width: 240px;
            background: #1976D2;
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
            color: #fff;
        }
        .sidebar a {
            padding: 15px 20px;
            display: block;
            color: #fff;
            text-decoration: none;
            transition: 0.3s;
            font-size: 15px;
        }
        .sidebar a:hover { background: #1565C0; }
        .logout {
            margin-top: auto;
            padding: 15px 20px;
            background: #C62828;
            text-align: center;
        }
        .logout a { font-weight: bold; color: #fff; text-decoration: none; display: block; }
        .logout:hover { background: #B71C1C; }

        /* Main Content Styling */
        .main-content {
            margin-left: 240px;
            padding: 30px;
            width: 100%;
            min-height: 100vh;
        }

        .card {
            padding: 20px; 
            border-radius: 15px; 
            text-align: center;
            background: white;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        h2.page-title { font-weight: bold; color: #1a237e; margin-bottom: 20px; }
        .stat-box {
            padding: 20px;
            border-radius: 15px;
            color: white;
            margin-bottom: 20px;
            font-size: 20px;
        }
        .bg1 { background: #3949ab; }
        .bg2 { background: #00897b; }
        .bg3 { background: #ef6c00; }
        .bg4 { background: #6a1b9a; }
        .bg5 { background: #0277bd; }
    </style>
</head>

<body>

<!-- SIDEBAR -->
<div class="sidebar">
    <h2>NGO Panel</h2>
    <a href="ngo_dashboard.php">🏠 Dashboard</a>
    <a href="assigned_donations.php">🍲 View Donations</a>
    <a href="ngo_manage_volunteers.php">🙋 Manage Volunteers</a>
    <a href="add_orphanages.php">➕ Add Orphanage</a>
    <a href="manage_orphanages.php">🏠 Manage Orphanages</a>
    <a href="messages.php">💬 Messages</a>
    <a href="reports.php" style="background: #1565C0;">📊 Reports</a>
    <div class="logout">
        <a href="ngo_logout.php">🚪 Logout</a>
    </div>
</div>

<!-- MAIN CONTENT -->
<div class="main-content">
    <div class="container" style="max-width: 900px;">
        <h2 class="page-title mb-4">NGO Reports & Statistics</h2>

        <div class="row">

            <div class="col-md-6">
                <div class="stat-box bg1">
                    Total Donations: <b><?= $total_donations ?></b>
                </div>
            </div>

            <div class="col-md-6">
                <div class="stat-box bg2">
                    Completed Deliveries: <b><?= $completed ?></b>
                </div>
            </div>

            <div class="col-md-6">
                <div class="stat-box bg3">
                    Pending Donations: <b><?= $pending ?></b>
                </div>
            </div>

            <div class="col-md-6">
                <div class="stat-box bg4">
                    Accepted Donations: <b><?= $accepted ?></b>
                </div>
            </div>

            <div class="col-md-6">
                <div class="stat-box bg5">
                    Picked-Up Donations: <b><?= $picked ?></b>
                </div>
            </div>

        </div>
    </div>
</div>

</body>
</html>