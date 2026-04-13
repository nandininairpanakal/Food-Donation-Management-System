<?php
session_start();
require_once __DIR__ . '/../db_connect.php';

if (!isset($_SESSION['user_id'])) { header("Location: ../login.php"); exit(); }
$user_id = $_SESSION['user_id'];

// Fetch donations
$sql = "SELECT d.donation_id, d.food_type, d.status, d.created_at,
        u_vol.username AS volunteer_name
        FROM donations d 
        LEFT JOIN assigned_volunteers av ON d.donation_id = av.donation_id
        LEFT JOIN volunteers v ON av.volunteer_id = v.volunteer_id
        LEFT JOIN users u_vol ON v.user_id = u_vol.user_id
        WHERE d.user_id = ? 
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
    <title>Track Donations</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Poppins', sans-serif; padding: 20px; background: #fff; }
        h2 { color: #2E7D32; text-align: center; margin-bottom: 30px; }

        .tracking-card {
            border: 1px solid #eee;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .info h4 { margin: 0 0 5px 0; color: #333; }
        .info p { margin: 0; font-size: 13px; color: #666; }

        .steps { display: flex; align-items: center; }
        .step { text-align: center; position: relative; margin: 0 15px; opacity: 0.4; }
        .step.active { opacity: 1; color: #2E7D32; font-weight: bold; }
        .step i { font-size: 24px; display: block; margin-bottom: 5px; }
        .step span { font-size: 12px; }
        
        .arrow { font-size: 20px; color: #ccc; margin-top: -20px; }
    </style>
</head>
<body>
    <h2><i class="fas fa-map-marked-alt"></i> Track Your Donations</h2>

    <?php if ($result->num_rows > 0): ?>
        <?php while ($row = $result->fetch_assoc()): ?>
            <?php 
                $s = strtolower($row['status']); 
                $is_acc = ($s == 'accepted' || $s == 'picked_up' || $s == 'delivered');
                $is_pick = ($s == 'picked_up' || $s == 'delivered');
                $is_del = ($s == 'delivered');
            ?>
            <div class="tracking-card">
                <div class="info">
                    <h4><?= htmlspecialchars($row['food_type']) ?></h4>
                    <p><i class="far fa-clock"></i> <?= date("d M Y", strtotime($row['created_at'])) ?></p>
                    <?php if($row['volunteer_name']): ?>
                        <p style="color: #2E7D32; margin-top: 5px;"><i class="fas fa-user"></i> Volunteer: <?= htmlspecialchars($row['volunteer_name']) ?></p>
                    <?php endif; ?>
                </div>
                
                <div class="steps">
                    <div class="step active">
                        <i class="fas fa-check-circle"></i>
                        <span>Pending</span>
                    </div>
                    <div class="arrow"><i class="fas fa-chevron-right"></i></div>
                    
                    <div class="step <?= $is_acc ? 'active' : '' ?>">
                        <i class="fas fa-hands-helping"></i>
                        <span>Accepted</span>
                    </div>
                    <div class="arrow"><i class="fas fa-chevron-right"></i></div>

                    <div class="step <?= $is_pick ? 'active' : '' ?>">
                        <i class="fas fa-truck"></i>
                        <span>Picked Up</span>
                    </div>
                    <div class="arrow"><i class="fas fa-chevron-right"></i></div>

                    <div class="step <?= $is_del ? 'active' : '' ?>">
                        <i class="fas fa-home"></i>
                        <span>Delivered</span>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p style="text-align:center">No tracking info available.</p>
    <?php endif; ?>
</body>
</html>