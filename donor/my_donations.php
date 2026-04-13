<?php
session_start();
require_once __DIR__ . '/../db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'donor') {
    header("Location: ../login.php");
    exit();
}

$donor_id = $_SESSION['user_id'];

$sql = "SELECT donation_id, food_type, quantity, expiry_date, pickup_address, status, created_at 
        FROM donations 
        WHERE user_id = ?
        ORDER BY created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $donor_id);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Donations</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; margin: 0; padding: 20px; background: #fff; }
        h2 { color: #2e7d32; margin-bottom: 20px; text-align: center; }
        
        table { width: 100%; border-collapse: collapse; margin-top: 20px; box-shadow: 0 0 20px rgba(0,0,0,0.05); }
        th, td { padding: 15px; text-align: left; border-bottom: 1px solid #eee; }
        th { background-color: #2e7d32; color: white; font-weight: 500; }
        tr:hover { background-color: #f9f9f9; }
        
        .status { padding: 5px 10px; border-radius: 15px; font-size: 12px; font-weight: 600; text-transform: uppercase; }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-accepted { background: #cce5ff; color: #004085; }
        .status-picked_up { background: #e2e3e5; color: #383d41; }
        .status-delivered { background: #d4edda; color: #155724; }

        .empty { text-align: center; color: #777; margin-top: 50px; }
    </style>
</head>
<body>
    <h2><i class="fas fa-list"></i> My Donation History</h2>
    <?php if ($result->num_rows > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Food</th>
                    <th>Qty</th>
                    <th>Expiry</th>
                    <th>Status</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td>#<?= $row['donation_id'] ?></td>
                        <td><?= htmlspecialchars($row['food_type']) ?></td>
                        <td><?= htmlspecialchars($row['quantity']) ?></td>
                        <td><?= htmlspecialchars($row['expiry_date']) ?></td>
                        <td><span class="status status-<?= strtolower($row['status']) ?>"><?= ucfirst(str_replace('_', ' ', $row['status'])) ?></span></td>
                        <td><?= date("d M Y", strtotime($row['created_at'])) ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="empty">No donations found. Start by making a new donation!</div>
    <?php endif; ?>
</body>
</html>