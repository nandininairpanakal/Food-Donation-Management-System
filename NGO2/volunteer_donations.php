<?php
session_start();
require_once __DIR__ . '/../db_connect.php';

// Ensure NGO is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'ngo') {
    header("Location: ../login.php");
    exit();
}

$ngo_id = $_SESSION['ngo_id'];
$volunteer_id = isset($_GET['vid']) ? intval($_GET['vid']) : 0;

if ($volunteer_id <= 0) {
    die("Invalid volunteer ID.");
}

// Fetch volunteer username
$stmt = $conn->prepare("
    SELECT u.username 
    FROM volunteers v
    JOIN users u ON v.user_id = u.user_id
    WHERE v.volunteer_id = ? AND v.ngo_id = ?
");
if (!$stmt) {
    die("Prepare failed: " . $conn->error);
}
$stmt->bind_param("ii", $volunteer_id, $ngo_id);
$stmt->execute();
$res = $stmt->get_result();
$volunteer = $res->fetch_assoc();

if (!$volunteer) {
    die("Volunteer not found or not assigned to your NGO.");
}

// Fetch all donations assigned to this volunteer
$sql = "
    SELECT d.donation_id, d.food_type, d.quantity, d.status, u.username AS donor_name
    FROM assigned_volunteers av
    JOIN donations d ON av.donation_id = d.donation_id
    JOIN users u ON d.user_id = u.user_id
    WHERE av.volunteer_id = ? AND av.ngo_id = ?
    ORDER BY d.donation_id DESC
";
$stmt2 = $conn->prepare($sql);
if (!$stmt2) {
    die("Prepare failed: " . $conn->error);
}
$stmt2->bind_param("ii", $volunteer_id, $ngo_id);
$stmt2->execute();
$donations = $stmt2->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Donations for <?= htmlspecialchars($volunteer['username']) ?></title>
    <style>
        body { font-family: Arial, sans-serif; background: #f9fafb; }
        .container { width: 90%; margin: 30px auto; }
        h2 { color: #1976d2; }
        table { width: 100%; border-collapse: collapse; background: #fff; }
        th, td { padding: 10px; border: 1px solid #ddd; text-align: center; }
        th { background: #1976d2; color: white; }
        .status { font-weight: bold; text-transform: capitalize; }
        .pending { color: #f57c00; }
        .accepted { color: #0288d1; }
        .picked_up { color: #7b1fa2; }
        .delivered { color: #388e3c; }
        a { text-decoration: none; color: #1976d2; }
        .back-btn { display: inline-block; margin-bottom: 15px; padding: 8px 15px; background: #ffc107; color: #fff; border-radius: 4px; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Donations handled by <?= htmlspecialchars($volunteer['username']) ?></h2>
        <a href="view_volunteers.php" class="back-btn">← Back to Volunteers</a>
        <table>
            <tr>
                <th>ID</th>
                <th>Food Type</th>
                <th>Quantity</th>
                <th>Donor</th>
                <th>Status</th>
            </tr>
            <?php if ($donations && $donations->num_rows > 0): ?>
                <?php while ($row = $donations->fetch_assoc()): ?>
                    <tr>
                        <td><?= $row['donation_id'] ?></td>
                        <td><?= htmlspecialchars($row['food_type']) ?></td>
                        <td><?= htmlspecialchars($row['quantity']) ?></td>
                        <td><?= htmlspecialchars($row['donor_name']) ?></td>
                        <td class="status <?= $row['status'] ?>"><?= ucfirst($row['status']) ?></td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="5">No donations assigned to this volunteer yet.</td></tr>
            <?php endif; ?>
        </table>
    </div>
</body>
</html>


