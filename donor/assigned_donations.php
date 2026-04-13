<?php
session_start();
require_once __DIR__ . '/../db_connect.php';

if (!isset($_SESSION['user_id'])) { header("Location: ../login.php"); exit(); }
$user_id = $_SESSION['user_id'];

// Fetch assignments
$sql = "SELECT d.donation_id, d.food_type, d.pickup_address, v.full_name, v.phone
        FROM donations d
        JOIN assigned_volunteers av ON d.donation_id = av.donation_id
        JOIN volunteers v ON av.volunteer_id = v.volunteer_id
        WHERE d.user_id = ? AND d.status IN ('accepted', 'picked_up', 'delivered')
        ORDER BY d.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Assigned Donations</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Poppins', sans-serif; padding: 20px; background: #fff; }
        h2 { color: #2E7D32; text-align: center; margin-bottom: 30px; }
        
        .volunteer-card {
            background: #f9f9f9;
            border-left: 5px solid #2E7D32;
            padding: 15px;
            margin-bottom: 15px;
            border-radius: 4px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .v-info strong { display: block; font-size: 16px; color: #333; }
        .v-info span { font-size: 13px; color: #666; }
        .contact-btn {
            background: #2E7D32; color: white; padding: 8px 15px; 
            text-decoration: none; border-radius: 5px; font-size: 13px;
        }
    </style>
</head>
<body>
    <h2><i class="fas fa-user-check"></i> Assigned Volunteers</h2>

    <?php if ($result->num_rows > 0): ?>
        <?php while ($row = $result->fetch_assoc()): ?>
            <div class="volunteer-card">
                <div class="v-info">
                    <strong><?= htmlspecialchars($row['full_name']) ?></strong>
                    <span>Assigned to pick up: <?= htmlspecialchars($row['food_type']) ?></span>
                    <br>
                    <span><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($row['pickup_address']) ?></span>
                </div>
                <div>
                    <?php if($row['phone']): ?>
                        <a href="tel:<?= htmlspecialchars($row['phone']) ?>" class="contact-btn">
                            <i class="fas fa-phone"></i> Call
                        </a>
                    <?php else: ?>
                        <span style="color:#999">No Phone</span>
                    <?php endif; ?>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p style="text-align:center">No volunteers assigned yet.</p>
    <?php endif; ?>
</body>
</html>