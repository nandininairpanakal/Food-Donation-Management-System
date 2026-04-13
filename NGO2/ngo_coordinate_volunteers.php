<?php
session_start();
require_once __DIR__ . '/../db_connect.php';

// Ensure NGO is logged in
if (!isset($_SESSION['ngo_id'])) {
    header("Location: ../login.php");
    exit();
}

$ngo_id = $_SESSION['ngo_id'];
$selected_donation_id = isset($_GET['donation_id']) ? intval($_GET['donation_id']) : 0;

/* -------------------------------------------------------
   1. Fetch all donations that still need volunteers
------------------------------------------------------- */
$sql_donations = "SELECT donation_id, food_type, quantity, pickup_address, locality, status 
                  FROM donations 
                  WHERE status = 'pending'
                  ORDER BY created_at DESC";
$donations = $conn->query($sql_donations);

/* -------------------------------------------------------
   2. Fetch volunteers filtered by donation locality
------------------------------------------------------- */
$volunteers = [];
$donation_locality = '';

if ($selected_donation_id > 0) {
    // Get the locality of selected donation
    $stmt_loc = $conn->prepare("SELECT locality FROM donations WHERE donation_id = ?");
    $stmt_loc->bind_param("i", $selected_donation_id);
    $stmt_loc->execute();
    $res_loc = $stmt_loc->get_result()->fetch_assoc();
    $donation_locality = $res_loc['locality'] ?? '';
    $stmt_loc->close();

    if (!empty($donation_locality)) {
        $sql_volunteers = "SELECT volunteer_id, full_name, phone, locality
                           FROM volunteers 
                           WHERE availability = 'available' AND locality = ?";
        $stmt_vol = $conn->prepare($sql_volunteers);
        $stmt_vol->bind_param("s", $donation_locality);
        $stmt_vol->execute();
        $volunteers = $stmt_vol->get_result();
        $stmt_vol->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Coordinate Volunteers</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: Arial, sans-serif; background:#f5f5f5; margin:0; padding:0; }
        .container { max-width:1000px; margin:50px auto; background:#fff; padding:20px; border-radius:8px; box-shadow:0 2px 8px rgba(0,0,0,.1); }

        h1 { text-align:center; color:#2E7D32; }

        table { width:100%; border-collapse:collapse; margin-top:20px; }
        th, td { padding:12px; border-bottom:1px solid #ddd; text-align:left; }
        th { background:#4CAF50; color:#fff; }

        form { margin-top:20px; }
        select, button { padding:10px; margin:5px 0; border-radius:6px; border:1px solid #ccc; width:100%; }
        button { background:#2E7D32; color:#fff; cursor:pointer; font-weight:bold; }
        button:hover { background:#1B5E20; }

        .status { padding:5px 10px; border-radius:4px; font-size:0.9rem; }
        .pending { background:#FFC107; color:#000; }
    </style>
</head>
<body>
<div class="container">
    <h1>Coordinate Volunteers</h1>

    <!-- Show Success / Error Messages -->
    <?php if (isset($_SESSION['success'])): ?>
        <p style="color:green;"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></p>
    <?php endif; ?>
    <?php if (isset($_SESSION['error'])): ?>
        <p style="color:red;"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></p>
    <?php endif; ?>

    <!-- Step 1: Choose Donation -->
    <h3>Select a Donation</h3>
    <form method="GET" action="">
        <select name="donation_id" onchange="this.form.submit()">
            <option value="">-- Choose a Donation --</option>
            <?php if ($donations && $donations->num_rows > 0): ?>
                <?php while($donation = $donations->fetch_assoc()): ?>
                    <option value="<?php echo $donation['donation_id']; ?>" 
                        <?php if ($selected_donation_id == $donation['donation_id']) echo 'selected'; ?>>
                        <?php echo "ID #{$donation['donation_id']} - {$donation['food_type']} ({$donation['locality']})"; ?>
                    </option>
                <?php endwhile; ?>
            <?php else: ?>
                <option disabled>No pending donations available</option>
            <?php endif; ?>
        </select>
    </form>

    <?php if ($selected_donation_id > 0): ?>
        <h3>Volunteers in <?php echo htmlspecialchars($donation_locality); ?></h3>
        <?php if ($volunteers && $volunteers->num_rows > 0): ?>
            <form method="POST" action="assign_volunteer.php">
                <input type="hidden" name="donation_id" value="<?php echo $selected_donation_id; ?>">
                <select name="volunteer_id" required>
                    <option value="">-- Choose Volunteer --</option>
                    <?php while($vol = $volunteers->fetch_assoc()): ?>
                        <option value="<?php echo $vol['volunteer_id']; ?>">
                            <?php echo "{$vol['full_name']} - {$vol['phone']} ({$vol['locality']})"; ?>
                        </option>
                    <?php endwhile; ?>
                </select>
                <button type="submit">Assign Volunteer</button>
            </form>
        <?php else: ?>
            <p style="color:red;">No available volunteers in this locality.</p>
        <?php endif; ?>
    <?php endif; ?>
</div>
</body>
</html>
