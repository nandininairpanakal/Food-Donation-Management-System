<?php
session_start();
// Assuming db_connect.php is located in the parent directory (../db_connect.php)
require_once __DIR__ . '/../db_connect.php';

// Check NGO login
if (!isset($_SESSION['ngo_id'])) {
    // Redirect to the login page (assuming it's relative to the NGO folder's parent)
    header("Location: ../login.php");
    exit();
}

$ngo_user_id = $_SESSION['user_id']; // Use user_id for fetching profile info
$ngo_id = $_SESSION['ngo_id']; // Use ngo_id for assigning donations
$ngo_locality = null;

// =================================================================
// 1. DETERMINE NGO'S LOCALITY FOR FILTERING
// =================================================================

// Get the locality (city) of the logged-in NGO from user_profiles table
$stmt_loc = $conn->prepare("SELECT city FROM user_profiles WHERE user_id = ?");

if ($stmt_loc) {
    $stmt_loc->bind_param("i", $ngo_user_id);
    $stmt_loc->execute();
    $result_loc = $stmt_loc->get_result();

    if ($row_loc = $result_loc->fetch_assoc()) {
        $ngo_locality = $row_loc['city']; 
    }
    $stmt_loc->close();
}

// Handle accept donation action (unchanged)
if (isset($_GET['accept']) && is_numeric($_GET['accept'])) {
    $donation_id = intval($_GET['accept']);

    // Update donation status to 'accepted' and assign it to the current NGO
    $stmt = $conn->prepare("UPDATE donations SET status = 'accepted', assigned_ngo = ? WHERE donation_id = ? AND status = 'pending'");
    
    if ($stmt === false) {
        error_log("NGO_Donation_Accept_Error: " . $conn->error);
        header("Location: view_donations.php?error=2"); 
        exit();
    }

    $stmt->bind_param("ii", $ngo_id, $donation_id);

    if ($stmt->execute()) {
        $stmt->close();
        
        // Log the action (using user_id from session)
        $log_sql = "INSERT INTO donation_logs (donation_id, action, performed_by) VALUES (?, ?, ?)";
        $action = "Donation accepted by NGO ID: $ngo_id";
        $log_stmt = $conn->prepare($log_sql);
        
        if ($log_stmt) {
            $log_stmt->bind_param("isi", $donation_id, $action, $_SESSION['user_id']); 
            $log_stmt->execute();
            $log_stmt->close();
        }

        header("Location: view_donations.php?success=1");
        exit();
    } else {
        $stmt->close();
        header("Location: view_donations.php?error=1");
        exit();
    }
}

// =================================================================
// 2. FETCH DONATIONS WITH LOCALITY FILTER
// =================================================================

// Base SQL query
$base_sql = "
    SELECT d.donation_id, d.food_type, d.quantity, d.expiry_date, d.pickup_address, d.status, u.username AS donor_name
    FROM donations d
    JOIN users u ON d.user_id = u.user_id
    LEFT JOIN user_profiles up ON u.user_id = up.user_id 
    WHERE 1=1 
";
$params = [];
$types = '';

// Condition 1: Show only PENDING donations that match the NGO's locality
if ($ngo_locality) {
    $base_sql .= " AND (d.status = 'pending' AND up.city = ?) ";
    $params[] = $ngo_locality;
    $types .= 's';
} else {
    // If locality is unknown, only show donations already accepted by this NGO
    $base_sql .= " AND d.status = 'pending' "; 
}

// Condition 2: Always show donations accepted by this specific NGO
$base_sql .= " OR (d.assigned_ngo = ? AND d.status IN ('accepted', 'picked_up', 'delivered')) ";
$params[] = $ngo_id;
$types .= 'i';


// Final ordering
$base_sql .= " ORDER BY FIELD(d.status, 'pending', 'accepted', 'picked_up', 'delivered'), d.created_at DESC";


$stmt = $conn->prepare($base_sql);

if ($stmt === false) {
    die("Database Query Error: " . htmlspecialchars($conn->error));
}

// Bind parameters dynamically with reference fix
if (!empty($params)) {
    // FIX: Create an array of references for parameters
    $references = [];
    foreach ($params as $key => $value) {
        $references[$key] = &$params[$key];
    }
    
    // Prepend the types string to the references array
    array_unshift($references, $types);

    // Call bind_param with the array of references
    call_user_func_array([$stmt, 'bind_param'], $references);
}


$stmt->execute();
$donations = $stmt->get_result();
$stmt->close();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>View Donations | NGO Panel</title>
    <style>
        /* ... (CSS styles remain the same) ... */
        body { font-family: Arial, sans-serif; background: #f4f6f9; margin: 0; padding: 20px; }
        h1 { color: #333; }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            background: #fff;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th { background: #1976D2; color: #fff; }
        tr:hover { background: #f1f1f1; }
        .btn {
            padding: 6px 12px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            font-size: 14px;
        }
        .btn-accept { background: #2e7d32; color: #fff; }
        .btn-accept:hover { background: #1b5e20; }
        .status { font-weight: bold; padding: 5px 10px; border-radius: 5px; }
        .pending { background: #FFF3CD; color: #856404; }
        .accepted { background: #D4EDDA; color: #155724; }
        .picked_up { background: #CCE5FF; color: #004085; }
        .delivered { background: #D1ECF1; color: #0C5460; }
        .msg { padding: 10px; margin: 10px 0; border-radius: 6px; }
        .success { background: #D4EDDA; color: #155724; }
        .error { background: #F8D7DA; color: #721C24; }
    </style>
</head>
<body>
    <h1>Available Donations (Filter: <?= htmlspecialchars($ngo_locality ?: 'No Locality Set') ?>)</h1>

    <?php if (isset($_GET['success'])): ?>
        <div class="msg success">Donation accepted successfully ✅. It is now ready to be assigned to a volunteer.</div>
    <?php endif; ?>
    
    <?php if (isset($_GET['error'])): ?>
        <?php 
            $error_message = ($_GET['error'] == '1') 
                ? "Failed to accept donation due to a database execution error ❌." 
                : "Failed to process request due to a server-side error ❌. (Check server logs for details)";
        ?>
        <div class="msg error"><?= $error_message ?></div>
    <?php endif; ?>

    <?php if (!$ngo_locality): ?>
        <div class="msg error">⚠️ **Locality not set!** Please update your NGO profile with a city to see nearest pending donations.</div>
    <?php endif; ?>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Food Type</th>
                <th>Quantity</th>
                <th>Expiry Date</th>
                <th>Pickup Address</th>
                <th>Donor</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
        <?php if ($donations->num_rows > 0): $count = 1; ?>
            <?php while($row = $donations->fetch_assoc()): ?>
                <tr>
                    <td><?= $count++ ?></td>
                    <td><?= htmlspecialchars($row['food_type']) ?></td>
                    <td><?= htmlspecialchars($row['quantity']) ?></td>
                    <td><?= htmlspecialchars($row['expiry_date']) ?></td>
                    <td><?= htmlspecialchars($row['pickup_address']) ?></td>
                    <td><?= htmlspecialchars($row['donor_name']) ?></td>
                    <td>
                        <span class="status <?= $row['status'] ?>">
                            <?= ucfirst(str_replace('_', ' ', $row['status'])) ?>
                        </span>
                    </td>
                    <td>
                        <?php if ($row['status'] == 'pending'): ?>
                            <a href="view_donations.php?accept=<?= $row['donation_id'] ?>" class="btn btn-accept">Accept</a>
                        <?php elseif ($row['status'] == 'accepted'): ?>
                            <a href="volunteer.php?donation_id=<?= $row['donation_id'] ?>" class="btn" style="background: #007bff; color: #fff;">Assign Volunteer</a>
                        <?php else: ?>
                            <span>—</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr><td colspan="8" style="text-align:center;">
                <?php if ($ngo_locality): ?>
                    No pending donations found in **<?= htmlspecialchars($ngo_locality) ?>** or no active accepted donations.
                <?php else: ?>
                    No available or active donations found. (Locality not set.)
                <?php endif; ?>
            </td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</body>
</html>