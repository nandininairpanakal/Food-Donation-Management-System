<?php
session_start();
require_once __DIR__ . '/../db_connect.php';

// ✅ Check NGO login
if (!isset($_SESSION['ngo_id'])) {
    header("Location: login.php");
    exit();
}

$ngo_id = $_SESSION['ngo_id'];
$ngo_name = $_SESSION['organization_name'];

// ✅ Fetch NGO details
$stmt = $conn->prepare("SELECT n.organization_name, n.city, n.state, 
                               n.is_verified, n.approved_at, 
                               a.admin_name 
                        FROM ngos n 
                        LEFT JOIN admins a ON n.approved_by = a.admin_id
                        WHERE n.ngo_id = ?");
$stmt->bind_param("i", $ngo_id);
$stmt->execute();
$result = $stmt->get_result();
$ngo = $result->fetch_assoc();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>NGO Dashboard | Food Donation System</title>
    <style>
        * { margin:0; padding:0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, sans-serif;
            background: #f4f6f9;
            display: flex;
        }
        .sidebar {
            width: 240px;
            background: #1976D2;
            color: #fff;
            height: 100vh;
            position: fixed;
            top: 0; left: 0;
            display: flex;
            flex-direction: column;
        }
        .sidebar h2 {
            text-align: center;
            padding: 20px 0;
            border-bottom: 1px solid rgba(255,255,255,0.2);
        }
        .sidebar a {
            padding: 15px 20px;
            display: block;
            color: #fff;
            text-decoration: none;
            transition: 0.3s;
        }
        .sidebar a:hover { background: #1565C0; }
        .main-content {
            margin-left: 240px;
            padding: 20px;
            flex: 1;
        }
        header {
            background: #fff;
            padding: 15px 20px;
            border-radius: 8px;
            box-shadow: 0 2px 6px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        header h1 { font-size: 20px; color: #333; }
        header .ngo-info { font-size: 14px; color: #555; }
        .dashboard-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        .card {
            background: #fff;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }
        .card h3 { font-size: 18px; margin-bottom: 10px; color: #444; }
        .status {
            font-weight: bold;
            padding: 6px 10px;
            border-radius: 6px;
            display: inline-block;
        }
        .pending { background: #FFF3CD; color: #856404; }
        .verified { background: #D4EDDA; color: #155724; }
        .logout {
            margin-top: auto;
            padding: 15px 20px;
            background: #C62828;
            text-align: center;
            cursor: pointer;
        }
        .logout a { color: #fff; text-decoration: none; font-weight: bold; }
        .logout:hover { background: #B71C1C; }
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
    <a href="reports.php">📊 Reports</a>

    <div class="logout">
        <a href="ngo_logout.php">🚪 Logout</a>
    </div>
</div>



<!-- MAIN CONTENT -->
<div class="main-content">
    <header>
        <h1>Welcome, <?php echo htmlspecialchars($ngo_name); ?> 👋</h1>
        <div class="ngo-info">NGO Dashboard | Food Donation System</div>
    </header>

    <div class="dashboard-cards">
        <div class="card">
            <h3>Organization</h3>
            <p><?php echo htmlspecialchars($ngo['organization_name']); ?></p>
        </div>

        <div class="card">
            <h3>Verification Status</h3>
            <p>
                <?php 
                if ($ngo['is_verified']) {
                    echo "<span class='status verified'>✅ Verified</span><br>Approved on: " . $ngo['approved_at'];
                } else {
                    echo "<span class='status pending'>⏳ Pending Verification</span>";
                }
                ?>
            </p>
        </div>

        <div class="card">
            <h3>Approved By</h3>
            <p><?php echo ($ngo['is_verified'] && !empty($ngo['admin_name'])) 
                        ? htmlspecialchars($ngo['admin_name']) 
                        : "Not yet approved"; ?></p>
        </div>

        <div class="card">
            <h3>Total Donations</h3>
            <p>(Coming Soon)</p>
        </div>
    </div>
</div>

</body>
</html>
