<?php
session_start();
require_once __DIR__ . '/../db_connect.php';

// Ensure NGO login
if (!isset($_SESSION['ngo_id'])) {
    header("Location: ../login.php");
    exit();
}

$ngo_id = $_SESSION['ngo_id'];

/* -----------------------
   Get NGO details
----------------------- */
$ngo_stmt = $conn->prepare("SELECT organization_name, city, state FROM ngos WHERE ngo_id = ?");
$ngo_stmt->bind_param("i", $ngo_id);
$ngo_stmt->execute();
$ngo = $ngo_stmt->get_result()->fetch_assoc();
$ngo_stmt->close();

$ngo_city = $ngo['city'];
$ngo_state = $ngo['state'];

/* -----------------------
   Approve volunteer
----------------------- */
if (isset($_GET['approve'])) {
    $volunteer_id = intval($_GET['approve']);
    $stmt = $conn->prepare("UPDATE volunteers 
                            SET is_verified = 1, rejected = 0, approved_by = ?, approved_at = NOW(), ngo_id = ? 
                            WHERE volunteer_id = ?");
    $stmt->bind_param("iii", $ngo_id, $ngo_id, $volunteer_id);
    $stmt->execute();
    $stmt->close();

    $_SESSION['success'] = "Volunteer approved successfully!";
    header("Location: ngo_manage_volunteers.php");
    exit();
}

/* -----------------------
   Reject volunteer
----------------------- */
if (isset($_GET['reject'])) {
    $volunteer_id = intval($_GET['reject']);
    $stmt = $conn->prepare("UPDATE volunteers 
                            SET is_verified = 0, rejected = 1, approved_by = ?, approved_at = NOW(), ngo_id = ? 
                            WHERE volunteer_id = ?");
    $stmt->bind_param("iii", $ngo_id, $ngo_id, $volunteer_id);
    $stmt->execute();
    $stmt->close();

    $_SESSION['success'] = "Volunteer rejected successfully!";
    header("Location: ngo_manage_volunteers.php");
    exit();
}

/* -----------------------
   Fetch volunteers in NGO's city/state
----------------------- */
$stmt = $conn->prepare("
    SELECT v.volunteer_id, v.full_name, v.email, v.phone, 
           v.city, v.state, v.is_verified, v.approved_at, v.rejected
    FROM volunteers v
    WHERE (v.city = ? OR v.state = ?)
    ORDER BY v.is_verified DESC, v.full_name ASC
");
$stmt->bind_param("ss", $ngo_city, $ngo_state);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Volunteers | NGO Panel</title>
    <style>
        /* Layout & Sidebar CSS */
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            background: #f4f6f9; 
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
        .logout a { font-weight: bold; }
        .logout:hover { background: #B71C1C; }

        /* Main Content Styling */
        .main-content {
            margin-left: 240px;
            padding: 30px;
            width: 100%;
        }

        h1 { margin-bottom: 10px; color: #333; }
        h3 { color: #555; margin-top: 0; }
        
        /* Table Styling */
        table { 
            width: 100%; 
            border-collapse: collapse; 
            background: #fff; 
            margin-top: 15px; 
            border-radius: 8px; 
            overflow: hidden; 
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        th, td { padding: 12px; border: 1px solid #ddd; text-align: left; }
        th { background: #1976D2; color: #fff; }
        tr:hover { background: #f1f1f1; }

        /* Status & Buttons */
        .btn { padding: 6px 12px; border: none; border-radius: 4px; cursor: pointer; text-decoration: none; display: inline-block; margin-right: 5px; font-size: 0.9em; }
        .approve { background: #4CAF50; color: white; }
        .reject { background: #f44336; color: white; }
        .approved { color: green; font-weight: bold; }
        .pending { color: orange; font-weight: bold; }
        .rejected { color: red; font-weight: bold; }
        .success { background: #DFF2BF; color: #4F8A10; padding: 10px; margin-bottom: 20px; border-radius: 5px; }
        .location { font-size: 14px; color: #555; margin-bottom: 15px; display: inline-block; }
    </style>
</head>
<body>

    <!-- SIDEBAR -->
    <div class="sidebar">
        <h2>NGO Panel</h2>
        <a href="ngo_dashboard.php">🏠 Dashboard</a>
        <a href="assigned_donations.php">🍲 View Donations</a>
        <a href="ngo_manage_volunteers.php" style="background: #1565C0;">🙋 Manage Volunteers</a>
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
        <h1>Manage Volunteers</h1>
        <h3>Your NGO Location: <span class="location"><?php echo htmlspecialchars($ngo_city . ', ' . $ngo_state); ?></span></h3>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php endif; ?>

        <table>
            <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>City</th>
                <th>State</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
            <?php if ($result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($row['email']); ?></td>
                        <td><?php echo htmlspecialchars($row['phone']); ?></td>
                        <td><?php echo htmlspecialchars($row['city']); ?></td>
                        <td><?php echo htmlspecialchars($row['state']); ?></td>
                        <td>
                            <?php 
                                if ($row['is_verified'] && !$row['rejected']) {
                                    echo "<span class='approved'>Approved ✔️ (" . htmlspecialchars(date('Y-m-d', strtotime($row['approved_at']))) . ")</span>";
                                } elseif ($row['rejected']) {
                                    echo "<span class='rejected'>Rejected ❌</span>";
                                } else {
                                    echo "<span class='pending'>Pending ⏳</span>";
                                }
                            ?>
                        </td>
                        <td>
                            <?php if ($row['is_verified'] && !$row['rejected']): ?>
                                <a href="?reject=<?php echo $row['volunteer_id']; ?>" class="btn reject"
                                   onclick="return confirm('Are you sure you want to reject this volunteer?');">Reject</a>

                            <?php elseif ($row['rejected']): ?>
                                <a href="?approve=<?php echo $row['volunteer_id']; ?>" class="btn approve"
                                   onclick="return confirm('Are you sure you want to approve this volunteer again?');">Re-Approve</a>

                            <?php else: ?>
                                <a href="?approve=<?php echo $row['volunteer_id']; ?>" class="btn approve">Approve</a>
                                <a href="?reject=<?php echo $row['volunteer_id']; ?>" class="btn reject"
                                   onclick="return confirm('Are you sure you want to reject this volunteer?');">Reject</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="7" style="text-align:center;">No volunteers found in your area.</td></tr>
            <?php endif; ?>
        </table>
    </div>

</body>
</html>