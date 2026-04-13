<?php
session_start();
require_once __DIR__ . '/../db_connect.php';

// 1. Check Admin Login
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

$admin_name = $_SESSION['admin_name'] ?? 'Admin';

// 2. Calculate Unread Messages (for Sidebar Badge)
$msg_q = $conn->query("SELECT COUNT(*) AS count FROM messages WHERE status = 'unread'");
$unresolved_issues = $msg_q->fetch_assoc()['count'] ?? 0;

// 3. Fetch Donors Data
// We join users (base info) and user_profiles (address info). 
// REMOVED: donor_profiles join and related fields.
$sql = "
    SELECT 
        u.user_id, 
        u.username, 
        u.email, 
        u.phone, 
        u.created_at,
        up.full_name, 
        up.city, 
        up.state
    FROM users u
    LEFT JOIN user_profiles up ON u.user_id = up.user_id
    WHERE u.role = 'donor'
    ORDER BY u.created_at DESC
";

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>View Donors | Admin</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f4f6f9; margin: 0; display: flex; }
        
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
        h2.page-title { color: #333; border-bottom: 2px solid #2E7D32; padding-bottom: 10px; margin-bottom: 20px; }

        /* Table Styling */
        table { width: 100%; background: #fff; border-collapse: collapse; box-shadow: 0 2px 8px rgba(0,0,0,0.1); border-radius: 8px; overflow: hidden; }
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #2E7D32; color: white; text-transform: uppercase; font-size: 14px; }
        tr:hover { background: #f9f9f9; }
        
        .location { color: #555; font-size: 13px; }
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
            <a href="view_donors.php" class="active">🤝 View Donors</a>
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
        <h2 class="page-title">Registered Donors</h2>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Donor Name</th>
                    <th>Contact Info</th>
                    <th>Location</th>
                    <th>Registered On</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result && $result->num_rows > 0): ?>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td>#<?= $row['user_id'] ?></td>
                            <td>
                                <strong><?= htmlspecialchars($row['full_name'] ?: $row['username']) ?></strong>
                            </td>
                            <td>
                                <?= htmlspecialchars($row['email']) ?><br>
                                <?= htmlspecialchars($row['phone'] ?? 'N/A') ?>
                            </td>
                            <td class="location">
                                <?php if (!empty($row['city']) || !empty($row['state'])): ?>
                                    <i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($row['city'] . ', ' . $row['state']) ?>
                                <?php else: ?>
                                    <span style="color:#999;">Not set</span>
                                <?php endif; ?>
                            </td>
                            <td><?= date("d M Y", strtotime($row['created_at'])) ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" style="text-align:center; padding:20px;">No donors found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

</body>
</html>