<?php
session_start();
require_once("../db_connect.php");

// 1. Check if the user is logged in and has the volunteer role
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'volunteer') {
    header("Location: ../login.php");
    exit();
}

// 2. Fetch the correct volunteer_id from the database using the user_id
$volunteer_user_id = intval($_SESSION['user_id']);

$stmt_id = $conn->prepare("SELECT volunteer_id FROM volunteers WHERE user_id = ?");
if (!$stmt_id) {
    die("SQL Error (Volunteer Check): " . $conn->error);
}
$stmt_id->bind_param("i", $volunteer_user_id);
$stmt_id->execute();
$volunteer_result = $stmt_id->get_result();

if ($volunteer_result->num_rows === 0) {
    die("Error: Volunteer profile not found. Please contact admin.");
}

$volunteer_row = $volunteer_result->fetch_assoc();
$volunteer_id = $volunteer_row['volunteer_id'];
$stmt_id->close();

// 3. FETCH ASSIGNED DONATIONS
$sql = "
SELECT 
    d.donation_id,
    d.food_type,
    d.quantity,
    d.expiry_date,
    d.pickup_address,
    d.status,
    d.assigned_orphanage,
    d.assigned_ngo,
    org.organization_name AS orphanage_name,
    org.address AS orphanage_address,
    ngo.organization_name AS ngo_name,
    donor.username AS donor_name,
    donor.phone AS donor_phone
FROM assigned_volunteers av
INNER JOIN donations d ON av.donation_id = d.donation_id
LEFT JOIN orphanages org ON d.assigned_orphanage = org.orphanage_id
LEFT JOIN ngos ngo ON d.assigned_ngo = ngo.ngo_id
LEFT JOIN users donor ON d.user_id = donor.user_id
WHERE av.volunteer_id = ?
ORDER BY d.donation_id DESC
";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("SQL Prepare Failed: " . $conn->error);
}

$stmt->bind_param("i", $volunteer_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Volunteer Task Details</title>
<style>
body { font-family: 'Segoe UI', sans-serif; background: #f4f6f9; padding: 20px; }
h2 { color: #2E7D32; margin-bottom: 20px; }
table { width: 100%; border-collapse: collapse; background: #fff; box-shadow: 0 2px 8px rgba(0,0,0,0.1); border-radius: 8px; overflow: hidden; }
table th, table td { padding: 15px; border-bottom: 1px solid #eee; text-align: left; }
table th { background: #2E7D32; color: #fff; text-transform: uppercase; font-size: 14px; }
tr:hover { background: #f9f9f9; }
.status { font-weight: bold; padding: 5px 10px; border-radius: 15px; font-size: 12px; display: inline-block; text-transform: uppercase; }
.pending { background: #FFF3CD; color: #856404; }
.accepted { background: #CCE5FF; color: #004085; }
.picked_up { background: #D1ECF1; color: #0C5460; }
.delivered { background: #D4EDDA; color: #155724; }
.no-records { margin-top: 20px; padding: 20px; background: #fff; border-left: 5px solid #FFC107; border-radius: 5px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); }
.btn-action { padding: 5px 10px; background: #2E7D32; color: white; text-decoration: none; border-radius: 4px; font-size: 12px; }
.btn-action:hover { background: #1B5E20; }
</style>
</head>
<body>

<h2>📦 Assigned Delivery Tasks</h2>

<?php if ($result->num_rows > 0): ?>
<table>
    <thead>
        <tr>
            <th>Donor</th>
            <th>Food Details</th>
            <th>Pickup Address</th>
            <th>Assigned NGO</th>
            <th>Deliver To</th>
            <th>Status</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
    <?php while ($row = $result->fetch_assoc()): ?>
    <tr>
        <td>
            <strong><?= htmlspecialchars($row['donor_name']) ?></strong>
            <?php if (!empty($row['donor_phone'])): ?>
                <br><small>📞 <?= htmlspecialchars($row['donor_phone']) ?></small>
            <?php endif; ?>
        </td>
        <td>
            <strong>Type:</strong> <?= htmlspecialchars($row['food_type']) ?><br>
            <strong>Qty:</strong> <?= htmlspecialchars($row['quantity']) ?><br>
            <small style="color:red;">Exp: <?= htmlspecialchars($row['expiry_date']) ?></small>
        </td>
        <td><?= htmlspecialchars($row['pickup_address']) ?></td>
        <td><?= htmlspecialchars($row['ngo_name'] ?? 'Pending Assignment') ?></td>
        <td>
            <?php if ($row['assigned_orphanage']): ?>
                <strong><?= htmlspecialchars($row['orphanage_name']) ?></strong><br>
                <small><?= htmlspecialchars($row['orphanage_address']) ?></small>
            <?php else: ?>
                <span style="color:gray;">Not assigned yet</span>
            <?php endif; ?>
        </td>
        <td>
            <span class="status <?= strtolower($row['status']) ?>">
                <?= ucfirst(str_replace('_', ' ', $row['status'])) ?>
            </span>
        </td>
        <td>
            <a href="update_status.php?id=<?= $row['donation_id'] ?>" class="btn-action">Update Status</a>
        </td>
    </tr>
    <?php endwhile; ?>
    </tbody>
</table>
<?php else: ?>
<div class="no-records">
    <strong>No tasks assigned yet.</strong>  
    Wait for an NGO to assign you a donation delivery task.
</div>
<?php endif; ?>

</body>
</html>