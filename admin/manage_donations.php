<?php
session_start();
require_once __DIR__ . '/../db_connect.php';

// ✅ Redirect if not logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

$admin_name = $_SESSION['admin_name'] ?? 'Admin';

// ✅ Handle status update
if (isset($_POST['update_status'])) {
    $donation_id = intval($_POST['donation_id']);
    $new_status  = $_POST['status'];

    $stmt = $conn->prepare("UPDATE donations SET status=? WHERE donation_id=?");
    $stmt->bind_param("si", $new_status, $donation_id);
    $stmt->execute();

    $_SESSION['message'] = "Donation #$donation_id status updated to '$new_status'.";
    header("Location: manage_donations.php");
    exit();
}

// ✅ Handle NGO assignment
if (isset($_POST['assign_ngo'])) {
    $donation_id = intval($_POST['donation_id']);
    $ngo_id      = intval($_POST['ngo_id']);

    $stmt = $conn->prepare("UPDATE donations SET assigned_ngo=? WHERE donation_id=?");
    $stmt->bind_param("ii", $ngo_id, $donation_id);
    $stmt->execute();

    $_SESSION['message'] = "Donation #$donation_id assigned to NGO ID $ngo_id.";
    header("Location: manage_donations.php");
    exit();
}

// ✅ Fetch filter
$filter = $_GET['filter'] ?? 'all';
$sql = "SELECT d.*, u.username AS donor_name, n.organization_name AS ngo_name
        FROM donations d
        LEFT JOIN users u ON d.user_id = u.user_id
        LEFT JOIN ngos n ON d.assigned_ngo = n.ngo_id";

if ($filter !== 'all') {
    $stmt = $conn->prepare($sql . " WHERE d.status = ?");
    $stmt->bind_param("s", $filter);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query($sql);
}

// Fetch NGOs based on location
$ngos_city = $conn->prepare("SELECT ngo_id, organization_name, city, state 
                             FROM ngos 
                             WHERE city = ? AND is_verified = 1");
$ngos_state = $conn->prepare("SELECT ngo_id, organization_name, city, state 
                              FROM ngos 
                              WHERE state = ? AND city != ? AND is_verified = 1");
$ngos_other = $conn->query("SELECT ngo_id, organization_name, city, state 
                            FROM ngos WHERE is_verified = 1");
                        
 ?>                       

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Donations | Admin</title>
<style>
    * {margin:0;padding:0;box-sizing:border-box;}
    body {font-family: 'Segoe UI', Tahoma, sans-serif;background:#f4f6f9;display:flex;}
    .sidebar {width:240px;background:#388E3C;color:white;height:100vh;position:fixed;top:0;left:0;display:flex;flex-direction:column;}
    .sidebar h2 {text-align:center;padding:20px 0;border-bottom:1px solid rgba(255,255,255,0.2);}
    .sidebar a {padding:15px 20px;display:block;color:white;text-decoration:none;transition:0.3s;}
    .sidebar a:hover {background:#2E7D32;}
    .logout {margin-top:auto;padding:15px 20px;background:#C62828;text-align:center;}
    .logout a {color:white;text-decoration:none;font-weight:bold;}
    .logout:hover {background:#B71C1C;}
    .main-content {margin-left:240px;padding:20px;flex:1;}
    header {background:white;padding:15px 20px;border-radius:8px;box-shadow:0 2px 6px rgba(0,0,0,0.1);display:flex;justify-content:space-between;align-items:center;}
    header h1 {font-size:20px;color:#333;}
    table {width:100%;border-collapse:collapse;margin-top:20px;background:white;border-radius:8px;overflow:hidden;box-shadow:0 2px 6px rgba(0,0,0,0.1);}
    table th, table td {padding:12px 15px;text-align:left;border-bottom:1px solid #eee;font-size:14px;}
    table th {background:#388E3C;color:white;}
    table tr:hover {background:#f9f9f9;}
    select, button {padding:5px 10px;font-size:14px;border-radius:4px;border:1px solid #ccc;}
    button {background:#388E3C;color:white;border:none;cursor:pointer;}
    button:hover {background:#2E7D32;}
    .filter-bar {margin-top:20px;}
    .filter-bar a {padding:8px 15px;margin-right:10px;border-radius:4px;background:#eee;text-decoration:none;color:#333;}
    .filter-bar a.active {background:#388E3C;color:white;}
    .message {background:#d4edda;color:#155724;padding:10px 15px;border:1px solid #c3e6cb;border-radius:4px;margin-top:15px;}
</style>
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

<div class="main-content">
    <header>
        <h1>Manage Donations</h1>
        <div>Welcome, <?php echo htmlspecialchars($admin_name); ?></div>
    </header>

    <?php if(isset($_SESSION['message'])): ?>
        <div class="message"><?php echo htmlspecialchars($_SESSION['message']); unset($_SESSION['message']); ?></div>
    <?php endif; ?>

    <div class="filter-bar">
        <a href="manage_donations.php?filter=all" class="<?php echo ($filter==='all')?'active':''; ?>">All</a>
        <a href="manage_donations.php?filter=pending" class="<?php echo ($filter==='pending')?'active':''; ?>">Pending</a>
        <a href="manage_donations.php?filter=accepted" class="<?php echo ($filter==='accepted')?'active':''; ?>">Accepted</a>
        <a href="manage_donations.php?filter=picked_up" class="<?php echo ($filter==='picked_up')?'active':''; ?>">Picked Up</a>
        <a href="manage_donations.php?filter=delivered" class="<?php echo ($filter==='delivered')?'active':''; ?>">Delivered</a>
    </div>

    <table>
        <thead>
            <tr>
                <th>Donor</th>
                <th>Food Type</th>
                <th>Quantity</th>
                <th>Pickup Address</th>
                <th>Status</th>
                <th>Assigned NGO</th>
                <th>Expiry</th>
                <th>Created</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if($result && $result->num_rows > 0): ?>
                <?php while($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['donor_name']); ?></td>
                    <td><?php echo htmlspecialchars($row['food_type']); ?></td>
                    <td><?php echo htmlspecialchars($row['quantity']); ?></td>
                    <td><?php echo htmlspecialchars($row['pickup_address']); ?></td>
                    <td>
                        <form method="post" style="display:inline;">
                            <input type="hidden" name="donation_id" value="<?php echo $row['donation_id']; ?>">
                            <select name="status">
                                <?php 
                                $statuses = ['pending','accepted','picked_up','delivered'];
                                foreach($statuses as $status) {
                                    $selected = ($row['status'] == $status) ? 'selected' : '';
                                    echo "<option value='$status' $selected>".ucfirst($status)."</option>";
                                }
                                ?>
                            </select>
                            <button type="submit" name="update_status">Update</button>
                        </form>
                    </td>
                    <td>
                        <form method="post" style="display:inline;">
                            <input type="hidden" name="donation_id" value="<?php echo $row['donation_id']; ?>">
                            <select name="ngo_id" required>
    <option value="">-- Select Nearby NGO --</option>

    <?php
    $city = $row['locality'] ?? ''; // Safe access
    $state = $row['location'] ?? ''; // Safe access

    // Same city
    $stmt1 = $conn->prepare("SELECT ngo_id, organization_name FROM ngos 
                             WHERE city = ? AND is_verified = 1");
    $stmt1->bind_param("s", $city);
    $stmt1->execute();
    $city_ngos = $stmt1->get_result();

    if ($city_ngos->num_rows > 0) {
        echo "<optgroup label='Same City (Nearest)'>";
        while ($ngo = $city_ngos->fetch_assoc()) {
            $selected = ($row['assigned_ngo'] == $ngo['ngo_id']) ? 'selected' : '';
            echo "<option value='{$ngo['ngo_id']}' $selected>{$ngo['organization_name']}</option>";
        }
        echo "</optgroup>";
    }

    // Same state
    $stmt2 = $conn->prepare("SELECT ngo_id, organization_name FROM ngos 
                             WHERE state = ? AND city != ? AND is_verified = 1");
    $stmt2->bind_param("ss", $state, $city);
    $stmt2->execute();
    $state_ngos = $stmt2->get_result();

    if ($state_ngos->num_rows > 0) {
        echo "<optgroup label='Same State'>";
        while ($ngo = $state_ngos->fetch_assoc()) {
            $selected = ($row['assigned_ngo'] == $ngo['ngo_id']) ? 'selected' : '';
            echo "<option value='{$ngo['ngo_id']}' $selected>{$ngo['organization_name']}</option>";
        }
        echo "</optgroup>";
    }

    // All others
    $others = $conn->query("SELECT ngo_id, organization_name, city, state 
                            FROM ngos WHERE is_verified = 1");
    if ($others->num_rows > 0) {
        echo "<optgroup label='Other NGOs'>";
        while ($ngo = $others->fetch_assoc()) {
            $selected = ($row['assigned_ngo'] == $ngo['ngo_id']) ? 'selected' : '';
            echo "<option value='{$ngo['ngo_id']}' $selected>{$ngo['organization_name']} ({$ngo['city']})</option>";
        }
        echo "</optgroup>";
    }
    ?>
</select>

                            <button type="submit" name="assign_ngo">Assign</button>
                        </form>
                    </td>
                    <td><?php echo htmlspecialchars($row['expiry_date']); ?></td>
                    <td><?php echo htmlspecialchars($row['created_at']); ?></td>
                    <td>—</td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="9" style="text-align:center;">No donations found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

</body>
</html>