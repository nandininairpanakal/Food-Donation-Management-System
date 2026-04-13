<?php
session_start();
require_once __DIR__ . '/../db_connect.php'; // ✅ include your DB connection

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'donor') {
    header("Location: ../login.php");
    exit();
}

$donor_name = $_SESSION['username'] ?? 'Donor';
$donor_id   = $_SESSION['user_id'];

// ✅ Fetch total donations
$stmt = $conn->prepare("SELECT COUNT(*) AS total FROM donations WHERE user_id = ?");
$stmt->bind_param("i", $donor_id);
$stmt->execute();
$total_donations = $stmt->get_result()->fetch_assoc()['total'] ?? 0;

// ✅ Fetch pending pickups
$stmt = $conn->prepare("SELECT COUNT(*) AS pending FROM donations 
                        WHERE user_id = ? AND status IN ('pending','accepted')");
$stmt->bind_param("i", $donor_id);
$stmt->execute();
$pending_pickups = $stmt->get_result()->fetch_assoc()['pending'] ?? 0;

// ✅ Fetch delivered donations (families helped)
$stmt = $conn->prepare("SELECT COUNT(*) AS delivered FROM donations 
                        WHERE user_id = ? AND status = 'delivered'");
$stmt->bind_param("i", $donor_id);
$stmt->execute();
$families_helped = $stmt->get_result()->fetch_assoc()['delivered'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Welcome</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 20px; background: #f4f6f9; }
        h1 { color: #2e7d32; margin-bottom: 10px; }
        p { color: #555; }

        .card {
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            margin-top: 20px;
        }

        .stats {
            display: flex;
            gap: 20px;
            margin-top: 20px;
            flex-wrap: wrap;
        }
        .stat-box {
            flex: 1;
            min-width: 150px;
            background: #e8f5e9;
            padding: 20px;
            text-align: center;
            border-radius: 8px;
        }
        .stat-box h2 {
            color: #2e7d32;
            margin: 0;
            font-size: 32px;
        }
        .stat-box p {
            margin: 5px 0 0;
            color: #555;
        }

        .donate-btn {
            display: inline-block;
            margin-top: 15px;
            background: #2e7d32;
            color: white;
            text-decoration: none;
            padding: 10px 20px;
            border-radius: 5px;
        }
        .donate-btn:hover { background: #1b5e20; }
    </style>
</head>
<body>

    <h1>Welcome, <?php echo htmlspecialchars($donor_name); ?>!</h1>
    <p>We’re so glad to have you here. Use the sidebar to donate food or track your contributions.</p>

    <div class="stats">
        <div class="stat-box">
            <h2><?php echo $total_donations; ?></h2>
            <p>Total Donations</p>
        </div>
        <div class="stat-box">
            <h2><?php echo $pending_pickups; ?></h2>
            <p>Pending Pickups</p>
        </div>
        <div class="stat-box">
            <h2><?php echo $families_helped; ?></h2>
            <p>Families Helped</p>
        </div>
    </div>

    <div class="card">
        <h2>Ready to Make a Difference?</h2>
        <p>Start a new donation to provide food to those in need.</p>
        <a href="donate.php" target="_parent" class="donate-btn">Donate Now</a>
    </div>

</body>
</html>
