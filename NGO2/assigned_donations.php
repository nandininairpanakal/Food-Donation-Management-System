<?php
session_start();
require_once('../db_connect.php');

// NGO must be logged in
if (!isset($_SESSION['ngo_id'])) {
    header("Location: ../login.php");
    exit();
}

$ngo_id = intval($_SESSION['ngo_id']);

// FETCH NGO NAME
$stmt_ngo = $conn->prepare("SELECT organization_name FROM ngos WHERE ngo_id=?");
$stmt_ngo->bind_param("i", $ngo_id);
$stmt_ngo->execute();
$ngo_row = $stmt_ngo->get_result()->fetch_assoc();
$ngo_name = $ngo_row ? $ngo_row['organization_name'] : "NGO";


// -------- VOLUNTEER ASSIGNMENT --------
if (isset($_POST['assign_volunteer'])) {

    $donation_id = intval($_POST['donation_id']);
    $volunteer_id = intval($_POST['volunteer_id']);

    if ($volunteer_id == 0) {
        $_SESSION["message"] = "Please select a volunteer.";
        header("Location: assigned_donations.php");
        exit();
    }

    // Insert assigned volunteer
    $stmt = $conn->prepare("INSERT INTO assigned_volunteers (donation_id, volunteer_id) VALUES (?, ?)");
    $stmt->bind_param("ii", $donation_id, $volunteer_id);
    $stmt->execute();

    // Update donation → accepted
    $conn->query("UPDATE donations SET status='accepted' WHERE donation_id=$donation_id");

    $_SESSION["message"] = "Volunteer assigned successfully!";
    header("Location: assigned_donations.php");
    exit();
}


// -------- ASSIGN ORPHANAGE --------
if (isset($_POST['assign_orphanage'])) {

    $donation_id = intval($_POST['donation_id']);
    $orphanage_id = intval($_POST['orphanage_id']);

    if ($orphanage_id == 0) {
        $_SESSION["message"] = "Please select an orphanage.";
        header("Location: assigned_donations.php");
        exit();
    }

    $stmt = $conn->prepare("UPDATE donations SET assigned_orphanage=?, status='delivered' WHERE donation_id=?");
    $stmt->bind_param("ii", $orphanage_id, $donation_id);
    $stmt->execute();

    $_SESSION["message"] = "Donation assigned to orphanage!";
    header("Location: assigned_donations.php");
    exit();
}


// FETCH DONATIONS
$stmt = $conn->prepare("
    SELECT d.*, u.username 
    FROM donations d
    LEFT JOIN users u ON d.user_id = u.user_id
    WHERE d.assigned_ngo = ?
    ORDER BY d.created_at DESC
");
$stmt->bind_param("i", $ngo_id);
$stmt->execute();
$donations = $stmt->get_result();


// GET VOLUNTEERS
$volunteers_all = $conn->query("
    SELECT volunteer_id, full_name, phone, city 
    FROM volunteers 
    WHERE ngo_id = $ngo_id
");

// GET ORPHANAGES
$orphanages_all = $conn->query("
    SELECT orphanage_id, organization_name, address
    FROM orphanages
    WHERE ngo_id = $ngo_id
");


// FUNCTION to get assigned volunteer
function getAssignedVolunteer($conn, $donation_id) {
    $res = $conn->query("
        SELECT v.full_name, v.phone
        FROM assigned_volunteers av
        JOIN volunteers v ON av.volunteer_id = v.volunteer_id
        WHERE av.donation_id = $donation_id
    ");
    return ($res->num_rows ? $res->fetch_assoc() : null);
}

?>
<!DOCTYPE html>
<html>
<head>
<title>Assigned Donations</title>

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

    .container {
        background: white; 
        padding: 20px;
        border-radius: 10px; 
        box-shadow: 0 0 10px rgba(0,0,0,0.1);
    }
    
    h2.page-title { color: #0d6e36; margin-bottom: 20px; }
    
    table { width: 100%; border-collapse: collapse; margin-top: 20px; }
    th { background: #0d6e36; color: white; padding: 12px; text-align: left; }
    td { padding: 10px; border-bottom: 1px solid #ddd; }
    tr:hover { background-color: #f9f9f9; }
    
    select { padding: 7px; width: 100%; margin-bottom: 5px; border: 1px solid #ccc; border-radius: 4px; }
    button {
        padding: 7px 12px; background: #0d6e36; color: white; border: none;
        border-radius: 5px; cursor: pointer; width: 100%;
    }
    button:hover { background: #0a562b; }
    
    .msg {
        background: #d4edda; color: #155724; padding: 12px;
        border-left: 4px solid #28a745; margin-bottom: 20px;
        border-radius: 5px;
    }
</style>

</head>
<body>

<!-- SIDEBAR -->
<div class="sidebar">
    <h2>NGO Panel</h2>
    <a href="ngo_dashboard.php">🏠 Dashboard</a>
    <a href="assigned_donations.php" style="background: #1565C0;">🍲 View Donations</a>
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
    <div class="container">
        <h2 class="page-title">Assigned Donations – <?= htmlspecialchars($ngo_name) ?></h2>

        <?php if (!empty($_SESSION["message"])) { ?>
            <div class="msg"><?= $_SESSION["message"]; unset($_SESSION["message"]); ?></div>
        <?php } ?>

        <table>
        <thead>
        <tr>
            <th>ID</th>
            <th>Donor</th>
            <th>Food</th>
            <th>Qty</th>
            <th>Pickup Address</th>
            <th>Status</th>
            <th>Assign Volunteer</th>
            <th>Assign Orphanage</th>
        </tr>
        </thead>
        <tbody>
        <?php 
        if ($donations->num_rows > 0) {
            while ($d = $donations->fetch_assoc()) { 
                $assigned = getAssignedVolunteer($conn, $d['donation_id']);

                // Reset result pointer BEFORE reading for dropdowns
                $volunteers_all->data_seek(0);
                $orphanages_all->data_seek(0);
        ?>
        <tr>
            <td><?= $d['donation_id'] ?></td>
            <td><?= htmlspecialchars($d['username']) ?></td>
            <td><?= htmlspecialchars($d['food_type']) ?></td>
            <td><?= htmlspecialchars($d['quantity']) ?></td>
            <td><?= htmlspecialchars($d['pickup_address']) ?></td>
            <td>
                <span style="font-weight:bold; color: 
                    <?= $d['status']=='pending' ? '#e67e22' : ($d['status']=='delivered' ? '#27ae60' : '#2980b9') ?>">
                    <?= ucfirst(trim($d['status'])) ?>
                </span>
            </td>

            <!-- ASSIGN VOLUNTEER -->
            <td>
                <?php if (!$assigned && strtolower($d['status'])=="pending") { ?>

                    <form method="POST">
                        <input type="hidden" name="donation_id" value="<?= $d['donation_id'] ?>">
                        <select name="volunteer_id" required>
                            <option value="0">Select Volunteer</option>
                            <?php while ($v = $volunteers_all->fetch_assoc()) { ?>
                                <option value="<?= $v['volunteer_id'] ?>">
                                    <?= htmlspecialchars($v['full_name']) ?> (<?= htmlspecialchars($v['city']) ?>)
                                </option>
                            <?php } ?>
                        </select>
                        <button name="assign_volunteer">Assign</button>
                    </form>

                <?php } else { ?>
                    <strong><?= htmlspecialchars($assigned['full_name'] ?? "N/A") ?></strong><br>
                    <small><?= htmlspecialchars($assigned['phone'] ?? "") ?></small>
                <?php } ?>
            </td>

            <!-- ASSIGN ORPHANAGE -->
            <td>
                <?php if (strtolower(trim($d['status']))=="accepted" || strtolower(trim($d['status']))=="picked_up") { 
                    // Allow assignment if accepted or picked_up 
                ?>

                    <form method="POST">
                        <input type="hidden" name="donation_id" value="<?= $d['donation_id'] ?>">
                        <select name="orphanage_id" required>
                            <option value="0">Select Orphanage</option>
                            <?php while ($o = $orphanages_all->fetch_assoc()) { ?>
                                <option value="<?= $o['orphanage_id'] ?>">
                                    <?= htmlspecialchars($o['organization_name']) ?>
                                </option>
                            <?php } ?>
                        </select>
                        <button name="assign_orphanage">Assign & Deliver</button>
                    </form>

                <?php } elseif ($d['assigned_orphanage']) { 
                    $oid = $d['assigned_orphanage'];
                    $res_o = $conn->query("SELECT organization_name FROM orphanages WHERE orphanage_id=$oid");
                    $o_name = $res_o->fetch_assoc();
                ?>
                    <strong><?= htmlspecialchars($o_name['organization_name']) ?></strong>
                <?php } else { ?>
                    <span style="color:#999">Waiting for pickup...</span>
                <?php } ?>
            </td>
        </tr>
        <?php 
            } 
        } else {
            echo "<tr><td colspan='8' style='text-align:center;'>No donations found assigned to your NGO.</td></tr>";
        }
        ?>
        </tbody>
        </table>
    </div>
</div>

</body>
</html>