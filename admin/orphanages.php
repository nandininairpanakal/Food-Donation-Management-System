<?php
session_start();
require_once __DIR__ . '/../db_connect.php';

// Redirect if not logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

// 1. [FIX] Calculate unresolved (unread) messages for the sidebar badge
$msg_q = $conn->query("SELECT COUNT(*) AS count FROM messages WHERE status = 'unread'");
$unresolved_issues = $msg_q->fetch_assoc()['count'] ?? 0;

// 2. Fetch orphanages + parent NGO details
$sql = "
    SELECT 
        o.orphanage_id,
        o.organization_name,
        o.contact_person,
        o.phone,
        o.email,
        o.address,
        o.capacity,
        o.notes,
        o.is_verified,
        o.created_at,
        o.ngo_id AS linked_ngo,
        n.organization_name AS ngo_org_name,
        n.city AS ngo_city,
        n.state AS ngo_state
    FROM orphanages o
    LEFT JOIN ngos n ON o.ngo_id = n.ngo_id
    ORDER BY o.orphanage_id DESC
";
$orph = $conn->query($sql);

// 3. Fetch NGO list for dropdown
$ngos = $conn->query("SELECT ngo_id, organization_name FROM ngos ORDER BY organization_name ASC");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin - Orphanage Management</title>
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

        /* Buttons */
        .btn { padding: 6px 12px; text-decoration: none; border-radius: 4px; font-size: 13px; display: inline-block; margin: 2px 0; border: none; cursor: pointer; }
        .verify { background: #28a745; color: white; }
        .unverify { background: #ff9800; color: white; }
        .edit { background: #007bff; color: white; }
        .delete { background: #dc3545; color: white; }
        .assign { background: #6c757d; color: white; }
        
        select { padding: 5px; border-radius: 4px; border: 1px solid #ccc; }
    </style>
</head>
<body>

    <div class="sidebar">
        <h2>🍽️ Food Donation</h2>
        <div class="nav-links">
            <a href="admin_dashboard.php">🏠 Dashboard</a>
            <a href="manage_ngo.php">👥 Manage NGOs</a>
            <a href="manage_donations.php">🍲 Manage Donations</a>
            <a href="manage_volunteers.php">🙋 Volunteers</a>
            <a href="orphanages.php" class="active">🏠 Manage Orphanages</a>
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

    <div class="main-content">
        <h2 class="page-title">Orphanages and Parent NGO Details</h2>

        <table>
            <tr>
                <th>Orphanage Name</th>
                <th>Contact</th>
                <th>Phone/Email</th>
                <th>Address</th>
                <th>Status</th>
                <th>Parent NGO</th>
                <th>Assign NGO</th>
                <th>Actions</th>
            </tr>

            <?php while ($o = $orph->fetch_assoc()) { ?>
                <tr>
                    <td>
                        <strong><?= htmlspecialchars($o['organization_name']) ?></strong><br>
                        <small>Cap: <?= $o['capacity'] ?></small>
                    </td>
                    <td><?= htmlspecialchars($o['contact_person']) ?></td>
                    <td>
                        <?= htmlspecialchars($o['phone']) ?><br>
                        <small><?= htmlspecialchars($o['email']) ?></small>
                    </td>
                    <td><?= htmlspecialchars($o['address']) ?></td>

                    <td>
                        <?php if ($o['is_verified']) { ?>
                            <a class="btn unverify" href="orphanage_verify.php?id=<?= $o['orphanage_id'] ?>&status=0">Unverify</a>
                        <?php } else { ?>
                            <a class="btn verify" href="orphanage_verify.php?id=<?= $o['orphanage_id'] ?>&status=1">Verify</a>
                        <?php } ?>
                    </td>

                    <td>
                        <?= $o['ngo_org_name'] 
                            ? htmlspecialchars($o['ngo_org_name']) . "<br><small>(" . htmlspecialchars($o['ngo_city']) . ")</small>" 
                            : "<i style='color:gray'>Not Assigned</i>" ?>
                    </td>

                    <td>
                        <form action="orphanage_assign_ngo.php" method="POST" style="display:flex; gap:5px;">
                            <input type="hidden" name="orphanage_id" value="<?= $o['orphanage_id'] ?>">

                            <select name="ngo_id" required>
                                <option value="">Select NGO</option>
                                <?php
                                // Reset pointer for NGO list reuse
                                mysqli_data_seek($ngos, 0);
                                while ($n = $ngos->fetch_assoc()) { ?>
                                    <option value="<?= $n['ngo_id'] ?>" <?= ($n['ngo_id'] == $o['linked_ngo']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($n['organization_name']) ?>
                                    </option>
                                <?php } ?>
                            </select>

                            <button class="btn assign" type="submit">Assign</button>
                        </form>
                    </td>

                    <td>
                        <a class="btn edit" href="orphanage_edit.php?id=<?= $o['orphanage_id'] ?>">Edit</a>
                        <a class="btn delete" onclick="return confirm('Delete this orphanage?');" 
                           href="orphanage_delete.php?id=<?= $o['orphanage_id'] ?>">Delete</a>
                    </td>
                </tr>
            <?php } ?>
        </table>
    </div>

</body>
</html>