<?php
require_once('../db_connect.php');
session_start();

// Optional: restrict to logged-in admin
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Count unread messages for sidebar badge
$msg_q = $conn->query("SELECT COUNT(*) AS count FROM messages WHERE status = 'unread'");
$unresolved_issues = $msg_q->fetch_assoc()['count'] ?? 0;

// ======== FETCH COUNTS =========

// Total Users by Role
$total_users = $conn->query("SELECT COUNT(*) AS count FROM users")->fetch_assoc()['count'];
$total_ngos = $conn->query("SELECT COUNT(*) AS count FROM users WHERE role='ngo'")->fetch_assoc()['count'];
$total_donors = $conn->query("SELECT COUNT(*) AS count FROM users WHERE role='donor'")->fetch_assoc()['count'];
$total_volunteers = $conn->query("SELECT COUNT(*) AS count FROM users WHERE role='volunteer'")->fetch_assoc()['count'];

// NGOs Verification Status
$verified_ngos = $conn->query("SELECT COUNT(*) AS count FROM ngos WHERE is_verified=1")->fetch_assoc()['count'];
$unverified_ngos = $conn->query("SELECT COUNT(*) AS count FROM ngos WHERE is_verified=0")->fetch_assoc()['count'];

// Volunteers Verification Status
$verified_volunteers = $conn->query("SELECT COUNT(*) AS count FROM volunteers WHERE is_verified=1")->fetch_assoc()['count'];
$unverified_volunteers = $conn->query("SELECT COUNT(*) AS count FROM volunteers WHERE is_verified=0")->fetch_assoc()['count'];

// Donations by Status
$pending = $conn->query("SELECT COUNT(*) AS count FROM donations WHERE status='pending'")->fetch_assoc()['count'];
$accepted = $conn->query("SELECT COUNT(*) AS count FROM donations WHERE status='accepted'")->fetch_assoc()['count'];
$picked_up = $conn->query("SELECT COUNT(*) AS count FROM donations WHERE status='picked_up'")->fetch_assoc()['count'];
$delivered = $conn->query("SELECT COUNT(*) AS count FROM donations WHERE status='delivered'")->fetch_assoc()['count'];

// Total Donation Count
$total_donations = $conn->query("SELECT COUNT(*) AS count FROM donations")->fetch_assoc()['count'];

// Latest 5 Donations
$recent_donations = $conn->query("
    SELECT d.donation_id, d.food_type, d.quantity, d.status, u.username AS donor_name, d.created_at
    FROM donations d
    LEFT JOIN users u ON d.user_id = u.user_id
    ORDER BY d.created_at DESC
    LIMIT 5
");

// Assigned Volunteers
$assigned = $conn->query("
    SELECT av.assignment_id, d.food_type, v.full_name AS volunteer_name, d.status, av.assigned_at
    FROM assigned_volunteers av
    JOIN donations d ON av.donation_id = d.donation_id
    JOIN volunteers v ON av.volunteer_id = v.volunteer_id
    ORDER BY av.assigned_at DESC
    LIMIT 5
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Reports</title>
    <link rel="stylesheet" href="../assets/css/admin-style.css">
    <style>
        body { font-family: 'Poppins', sans-serif; background: #f4f6f8; margin: 0; display: flex; }
        
        /* Sidebar Styling */
        .sidebar {
            width: 240px;
            background: linear-gradient(180deg, #2E7D32 0%, #1B5E20 100%);
            color: white;
            height: 100vh;
            position: fixed;
            left: 0; top: 0;
            display: flex;
            flex-direction: column;
            box-shadow: 3px 0 10px rgba(0,0,0,0.1);
            z-index: 1000;
        }
        .sidebar h2 {
            text-align: center;
            padding: 25px 15px;
            border-bottom: 1px solid rgba(255,255,255,0.25);
            font-size: 22px;
            margin: 0;
        }
        .nav-links { flex-grow: 1; padding-top: 20px; }
        .nav-links a {
            display: flex; align-items: center; justify-content: space-between;
            padding: 12px 20px; color: #f1f1f1; text-decoration: none;
            transition: 0.3s; border-left: 4px solid transparent;
        }
        .nav-links a:hover { background: rgba(255,255,255,0.1); border-left: 4px solid #FFEB3B; }
        .nav-links a.active { background: rgba(255,255,255,0.15); border-left: 4px solid #FFD54F; }
        .logout { background: #C62828; text-align: center; }
        .logout a { display: block; padding: 15px; color: white; text-decoration: none; font-weight: bold; }
        .badge { background: #f44336; color: white; font-size: 11px; padding: 2px 6px; border-radius: 10px; }

        /* Main Content */
        .main-content {
            margin-left: 240px;
            padding: 30px;
            width: 100%;
        }

        h1 { text-align: center; margin-bottom: 30px; color: #333; }
        .cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; }
        .card {
            background: white; border-radius: 10px; padding: 20px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1); text-align: center;
        }
        .card h2 { margin: 10px 0; color: #333; font-size: 1.2em; }
        .card p { font-size: 1.5em; color: #007BFF; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; margin-top: 30px; background: #fff; border-radius: 10px; overflow: hidden; }
        th, td { padding: 12px; border-bottom: 1px solid #ddd; text-align: left; }
        th { background: #007BFF; color: white; }
        tr:hover { background: #f1f1f1; }
        .section-title { margin-top: 40px; color: #444; font-size: 22px; border-bottom: 2px solid #007BFF; padding-bottom: 10px; display: inline-block; }
    </style>
</head>
<body>

    <!-- Sidebar -->
    <div class="sidebar">
        <h2>🍽️ Food Donation</h2>
        <div class="nav-links">
            <a href="admin_dashboard.php">🏠 Dashboard</a>
            <a href="manage_ngo.php">👥 Manage NGOs</a>
            <a href="manage_donations.php">🍲 Manage Donations</a>
            <a href="manage_volunteers.php">🙋 Volunteers</a>
            <a href="orphanages.php">🏠 Manage Orphanages</a>
            <a href="view_donors.php">🤝 View Donors</a> 
            <a href="reports.php" class="active">📊 Reports</a>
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
        <h1>📊 Admin Reports Dashboard</h1>

        <div class="cards">
            <div class="card">
                <h2>Total Users</h2><p><?= $total_users ?></p>
            </div>
            <div class="card">
                <h2>Total NGOs</h2><p><?= $total_ngos ?> (<?= $verified_ngos ?> Verified)</p>
            </div>
            <div class="card">
                <h2>Total Donors</h2><p><?= $total_donors ?></p>
            </div>
            <div class="card">
                <h2>Total Volunteers</h2><p><?= $total_volunteers ?> (<?= $verified_volunteers ?> Verified)</p>
            </div>
            <div class="card">
                <h2>Total Donations</h2><p><?= $total_donations ?></p>
            </div>
        </div>

        <h2 class="section-title">Donation Status Summary</h2>
        <div class="cards">
            <div class="card"><h2>Pending</h2><p><?= $pending ?></p></div>
            <div class="card"><h2>Accepted</h2><p><?= $accepted ?></p></div>
            <div class="card"><h2>Picked Up</h2><p><?= $picked_up ?></p></div>
            <div class="card"><h2>Delivered</h2><p><?= $delivered ?></p></div>
        </div>

        <h2 class="section-title">Recent Donations</h2>
        <table>
            <tr>
                <th>ID</th>
                <th>Donor</th>
                <th>Food Type</th>
                <th>Quantity</th>
                <th>Status</th>
                <th>Date</th>
            </tr>
            <?php while ($row = $recent_donations->fetch_assoc()) { ?>
            <tr>
                <td><?= $row['donation_id'] ?></td>
                <td><?= htmlspecialchars($row['donor_name']) ?></td>
                <td><?= htmlspecialchars($row['food_type']) ?></td>
                <td><?= htmlspecialchars($row['quantity']) ?></td>
                <td><?= ucfirst($row['status']) ?></td>
                <td><?= date('Y-m-d', strtotime($row['created_at'])) ?></td>
            </tr>
            <?php } ?>
        </table>

        <h2 class="section-title">Recent Volunteer Assignments</h2>
        <table>
            <tr>
                <th>ID</th>
                <th>Food Type</th>
                <th>Volunteer</th>
                <th>Status</th>
                <th>Assigned Date</th>
            </tr>
            <?php while ($row = $assigned->fetch_assoc()) { ?>
            <tr>
                <td><?= $row['assignment_id'] ?></td>
                <td><?= htmlspecialchars($row['food_type']) ?></td>
                <td><?= htmlspecialchars($row['volunteer_name']) ?></td>
                <td><?= ucfirst($row['status']) ?></td>
                <td><?= date('Y-m-d', strtotime($row['assigned_at'])) ?></td>
            </tr>
            <?php } ?>
        </table>

    </div>
</body>
</html>