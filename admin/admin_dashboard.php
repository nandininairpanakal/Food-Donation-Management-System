<?php
session_start();
require_once __DIR__ . '/../db_connect.php';

// Redirect if not logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}
$admin_name = $_SESSION['admin_name'];

// Fetch stats
$total_donations = $conn->query("SELECT COUNT(*) AS total FROM donations")->fetch_assoc()['total'] ?? 0;
$total_ngos = $conn->query("SELECT COUNT(*) AS total FROM ngos")->fetch_assoc()['total'] ?? 0;
$total_volunteers = $conn->query("SELECT COUNT(*) AS total FROM volunteers")->fetch_assoc()['total'] ?? 0;
$pending_requests = $conn->query("SELECT COUNT(*) AS total FROM donations WHERE status='pending'")->fetch_assoc()['total'] ?? 0;
$unresolved_issues = $conn->query("SELECT COUNT(*) AS total FROM messages WHERE status='pending'")->fetch_assoc()['total'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard | Food Donation System</title>
    <style>
        * {
            margin: 0; padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }
        body {
            display: flex;
            background: #f3f6fa;
            color: #333;
        }

        /* Sidebar */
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
        .nav-links {
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            margin-top: 15px;
        }
        .nav-links a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 20px;
            color: #f1f1f1;
            text-decoration: none;
            font-size: 15px;
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
        }
        .nav-links a:hover {
            background: rgba(255, 255, 255, 0.12);
            padding-left: 25px;
            border-left: 4px solid #FFEB3B;
        }
        .nav-links a.active {
            background: rgba(255, 255, 255, 0.15);
            border-left: 4px solid #FFD54F;
        }
        .badge {
            background: #f44336;
            color: white;
            font-size: 11px;
            font-weight: bold;
            padding: 2px 7px;
            border-radius: 50%;
            margin-left: auto;
        }
        .logout {
            text-align: center;
            background: #C62828;
        }
        .logout a {
            display: block;
            padding: 14px;
            color: #fff;
            text-decoration: none;
            font-weight: bold;
            letter-spacing: 0.5px;
        }
        .logout:hover { background: #B71C1C; }

        /* Main Content */
        .main-content {
            margin-left: 240px;
            padding: 25px;
            width: calc(100% - 240px);
            min-height: 100vh;
        }

        header {
            background: #fff;
            padding: 20px 25px;
            border-radius: 12px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.08);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        header h1 {
            font-size: 22px;
            color: #2E7D32;
        }
        header .admin-info {
            font-size: 14px;
            color: #777;
        }

        /* Dashboard Cards */
        .dashboard-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
            gap: 20px;
            margin-top: 35px;
        }
        .card {
            background: #fff;
            border-radius: 12px;
            padding: 25px 20px;
            text-align: center;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            transition: transform 0.25s ease, box-shadow 0.25s ease;
        }
        .card:hover {
            transform: translateY(-6px);
            box-shadow: 0 6px 18px rgba(0,0,0,0.15);
        }
        .card h3 {
            font-size: 17px;
            color: #444;
            margin-bottom: 12px;
        }
        .card p {
            font-size: 24px;
            color: #2E7D32;
            font-weight: bold;
        }

        /* Responsive */
        @media(max-width: 768px) {
            .sidebar { width: 100%; height: auto; position: relative; }
            .main-content { margin-left: 0; width: 100%; }
            .nav-links a { justify-content: center; text-align: center; }
        }
    </style>
</head>
<body>

    <!-- Sidebar -->
    <div class="sidebar">
        <h2>🍽️ Food Donation</h2>
        <div class="nav-links">
            <a href="admin_dashboard.php" class="active">🏠 Dashboard</a>
            <a href="manage_ngo.php">👥 Manage NGOs</a>
            <a href="manage_donations.php">🍲 Manage Donations</a>
            <a href="manage_volunteers.php">🙋 Volunteers</a>
            <a href="orphanages.php">🏠 Manage Orphanages</a>
            <a href="view_donors.php">🤝 View Donors</a>
            <a href="reports.php">📊 Reports</a>
            <a href="admin_messages.php">🔔 Messages 
                <?php if ($unresolved_issues > 0): ?>
                    <span class="badge"><?php echo $unresolved_issues; ?></span>
                <?php endif; ?>
            </a>
        </div>
        <div class="logout">
            <a href="admin_logout.php">🚪 Logout</a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <header>
            <h1>Welcome, <?php echo htmlspecialchars($admin_name); ?> 👋</h1>
            <div class="admin-info">Admin Dashboard | Food Donation System</div>
        </header>

        <div class="dashboard-cards">
            <div class="card">
                <h3>Total Donations</h3>
                <p><?php echo $total_donations; ?></p>
            </div>
            <div class="card">
                <h3>Registered NGOs</h3>
                <p><?php echo $total_ngos; ?></p>
            </div>
            <div class="card">
                <h3>Active Volunteers</h3>
                <p><?php echo $total_volunteers; ?></p>
            </div>
            <div class="card">
                <h3>Pending Requests</h3>
                <p><?php echo $pending_requests; ?></p>
            </div>
        </div>
    </div>

</body>
</html>
