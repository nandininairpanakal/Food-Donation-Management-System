<?php
session_start();
require_once __DIR__ . '/../db_connect.php';

// Ensure NGO is logged in
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'ngo') {
    header("Location: ../login.php");
    exit();
}

// Use session ngo_id if set, otherwise fall back to user_id (adjust to your login flow)
$ngo_id = isset($_SESSION['ngo_id']) ? intval($_SESSION['ngo_id']) : intval($_SESSION['user_id'] ?? 0);
if ($ngo_id <= 0) {
    header("Location: ../login.php");
    exit();
}

/* -----------------------------
   Fetch Volunteers assigned to this NGO
   ----------------------------- */
$sql = "
    SELECT v.volunteer_id, u.username AS volunteer_name
    FROM volunteers v
    JOIN users u ON v.user_id = u.user_id
    WHERE v.ngo_id = ?
";

$stmt = $conn->prepare($sql);
if ($stmt === false) {
    die("DB prepare error (volunteers): " . htmlspecialchars($conn->error));
}
$stmt->bind_param("i", $ngo_id);
$stmt->execute();

$volArray = [];
$res = $stmt->get_result();
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $volArray[] = $row;
    }
} else {
    // fallback when get_result() is not available
    $stmt->bind_result($v_id, $v_name);
    while ($stmt->fetch()) {
        $volArray[] = ['volunteer_id' => $v_id, 'volunteer_name' => $v_name];
    }
}
$stmt->close();

/* -----------------------------
   Fetch Donation stats for each volunteer
   ----------------------------- */
$stats_sql = "
    SELECT av.volunteer_id, d.status, COUNT(*) AS total
    FROM assigned_volunteers av
    JOIN donations d ON av.donation_id = d.donation_id
    WHERE d.ngo_id = ?
    GROUP BY av.volunteer_id, d.status
";

$stmt2 = $conn->prepare($stats_sql);
if ($stmt2 === false) {
    die("DB prepare error (stats): " . htmlspecialchars($conn->error));
}
$stmt2->bind_param("i", $ngo_id);
$stmt2->execute();

$stats = [];
$res2 = $stmt2->get_result();
if ($res2) {
    while ($row = $res2->fetch_assoc()) {
        $stats[$row['volunteer_id']][$row['status']] = (int)$row['total'];
    }
} else {
    // fallback
    $stmt2->bind_result($s_vid, $s_status, $s_total);
    while ($stmt2->fetch()) {
        $stats[$s_vid][$s_status] = (int)$s_total;
    }
}
$stmt2->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Volunteers & Donations | NGO Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6f9; margin: 0; }
        .container { width: 90%; margin: 30px auto; }
        h2 { color: #1976d2; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; background: #fff; }
        th, td { padding: 12px; border: 1px solid #ddd; text-align: center; }
        th { background: #1976d2; color: #fff; }
        tr:nth-child(even) { background: #f9f9f9; }
        .status { font-weight: bold; text-transform: capitalize; }
        .pending { color: #f57c00; }
        .accepted { color: #0288d1; }
        .picked_up { color: #7b1fa2; }
        .delivered { color: #388e3c; }
        a.vol-link { color: inherit; text-decoration: none; font-weight: 600; }
        a.vol-link:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="container">
        <h2><i class="fas fa-users"></i> Volunteers & Their Donations</h2>
        <table>
            <tr>
                <th>Volunteer</th>
                <th>Pending</th>
                <th>Accepted</th>
                <th>Picked Up</th>
                <th>Delivered</th>
                <th>Total</th>
            </tr>

            <?php if (count($volArray) > 0): ?>
                <?php foreach ($volArray as $vol):
                    $vid = (int)$vol['volunteer_id'];
                    $pending = $stats[$vid]['pending'] ?? 0;
                    $accepted = $stats[$vid]['accepted'] ?? 0;
                    $picked_up = $stats[$vid]['picked_up'] ?? 0;
                    $delivered = $stats[$vid]['delivered'] ?? 0;
                    $total = $pending + $accepted + $picked_up + $delivered;
                ?>
                    <tr>
                        <td>
                            <a class="vol-link" href="volunteer_donations.php?vid=<?= $vid ?>">
                                <?= htmlspecialchars($vol['volunteer_name']) ?>
                            </a>
                        </td>
                        <td class="status pending"><?= $pending ?></td>
                        <td class="status accepted"><?= $accepted ?></td>
                        <td class="status picked_up"><?= $picked_up ?></td>
                        <td class="status delivered"><?= $delivered ?></td>
                        <td><strong><?= $total ?></strong></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="6">No volunteers linked to your NGO yet.</td></tr>
            <?php endif; ?>
        </table>
    </div>
</body>
</html>


