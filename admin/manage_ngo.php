<?php
session_start();
require_once __DIR__ . '/../db_connect.php';

// Only admin can access
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

$admin_id = $_SESSION['admin_id'];
$admin_name = $_SESSION['admin_name'];

// Approve NGO
if (isset($_GET['approve'])) {
    $ngo_id = intval($_GET['approve']);
    $stmt = $conn->prepare("UPDATE ngos 
        SET is_verified = 1, approved_by = ?, approved_at = NOW() 
        WHERE ngo_id = ?");
    $stmt->bind_param("ii", $admin_id, $ngo_id);
    $stmt->execute();
    $stmt->close();
    header("Location: manage_ngo.php?success=1");
    exit();
}

// Re-approve NGO
if (isset($_GET['reapprove'])) {
    $ngo_id = intval($_GET['reapprove']);
    $stmt = $conn->prepare("UPDATE ngos 
        SET is_verified = 1, approved_by = ?, approved_at = NOW() 
        WHERE ngo_id = ?");
    $stmt->bind_param("ii", $admin_id, $ngo_id);
    $stmt->execute();
    $stmt->close();
    header("Location: manage_ngo.php?reapproved=1");
    exit();
}

// Remove NGO
if (isset($_GET['remove'])) {
    $ngo_id = intval($_GET['remove']);
    $stmt = $conn->prepare("SELECT user_id FROM ngos WHERE ngo_id = ?");
    $stmt->bind_param("i", $ngo_id);
    $stmt->execute();
    $stmt->bind_result($user_id);
    $stmt->fetch();
    $stmt->close();

    if ($user_id) {
        $stmt1 = $conn->prepare("UPDATE ngos 
                                 SET is_verified = 0, approved_by = NULL, approved_at = NULL 
                                 WHERE ngo_id = ?");
        $stmt1->bind_param("i", $ngo_id);
        $stmt1->execute();
        $stmt1->close();
        header("Location: manage_ngo.php?removed=1");
        exit();
    }
}

// Fetch all NGOs
$result = $conn->query("
    SELECT n.ngo_id, n.organization_name, u.username, u.email, n.is_verified
    FROM ngos n
    JOIN users u ON n.user_id = u.user_id
    ORDER BY n.is_verified ASC, n.ngo_id DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage NGOs | Food Donation System</title>
    <style>
        body {
            margin: 0;
            font-family: 'Segoe UI', Arial, sans-serif;
            background-color: #f4f6f9;
            display: flex;
        }

        /* Sidebar */
        .sidebar {
            width: 240px;
            background-color: #2E7D32;
            color: white;
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            padding-top: 20px;
            box-shadow: 2px 0 8px rgba(0,0,0,0.1);
        }

        .sidebar h2 {
            text-align: center;
            margin-bottom: 20px;
            color: #fff;
            font-size: 22px;
        }

        .sidebar a {
            display: block;
            padding: 12px 20px;
            color: white;
            text-decoration: none;
            font-size: 15px;
            transition: background 0.3s;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background-color: #1B5E20;
        }

        /* Main content */
        .main {
            margin-left: 240px;
            padding: 20px;
            flex-grow: 1;
        }

        h1 {
            color: #388E3C;
            margin-top: 10px;
        }

        .msg {
            margin: 10px 0;
            font-weight: bold;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
            margin-top: 20px;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        th, td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        th {
            background: #388E3C;
            color: #fff;
            text-transform: uppercase;
            font-size: 14px;
        }

        tr:nth-child(even) { background: #f9f9f9; }

        .btn {
            padding: 6px 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            margin: 2px;
            font-size: 13px;
        }

        .approve { background: #4CAF50; color: white; }
        .remove { background: #F44336; color: white; }
        .reapprove { background: #FF9800; color: white; }
        .approved { color: #388E3C; font-weight: bold; }

        @media screen and (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }
            .main {
                margin-left: 0;
            }
        }
    </style>
    <script>
        function confirmRemove(ngoName) {
            return confirm("⚠️ Are you sure you want to mark NGO '" + ngoName + "' as removed?");
        }
    </script>
</head>
<body>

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
            <a href="admin_messages.php">🔔 Messages </a>
                
        </div>
        <div class="logout">
            <a href="admin_logout.php">🚪 Logout</a>
        </div>
    </div>

    <div class="main">
        <h1>Manage NGOs</h1>

        <?php if (isset($_GET['success'])): ?>
            <p class="msg" style="color: green;">✅ NGO approved successfully!</p>
        <?php elseif (isset($_GET['removed'])): ?>
            <p class="msg" style="color: red;">❌ NGO marked as removed!</p>
        <?php elseif (isset($_GET['reapproved'])): ?>
            <p class="msg" style="color: orange;">🔄 NGO re-approved successfully!</p>
        <?php endif; ?>

        <table>
            <tr>
                <th>Organization</th>
                <th>Username</th>
                <th>Email</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
            <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['organization_name']); ?></td>
                    <td><?php echo htmlspecialchars($row['username']); ?></td>
                    <td><?php echo htmlspecialchars($row['email']); ?></td>
                    <td>
                        <?php echo $row['is_verified'] 
                            ? "<span class='approved'>Verified</span>" 
                            : "<span style='color:gray;'>Not Verified</span>"; ?>
                    </td>
                    <td>
                        <?php if (!$row['is_verified']): ?>
                            <a href="manage_ngo.php?approve=<?php echo $row['ngo_id']; ?>">
                                <button class="btn approve">Approve</button>
                            </a>
                            <a href="manage_ngo.php?remove=<?php echo $row['ngo_id']; ?>" 
                               onclick="return confirmRemove('<?php echo htmlspecialchars($row['organization_name']); ?>');">
                                <button class="btn remove">Remove</button>
                            </a>
                            <a href="manage_ngo.php?reapprove=<?php echo $row['ngo_id']; ?>">
                                <button class="btn reapprove">Re-Approve</button>
                            </a>
                        <?php else: ?>
                            ✅ Approved
                            <a href="manage_ngo.php?remove=<?php echo $row['ngo_id']; ?>" 
                               onclick="return confirmRemove('<?php echo htmlspecialchars($row['organization_name']); ?>');">
                                <button class="btn remove">Remove</button>
                            </a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
        </table>
    </div>

</body>
</html>