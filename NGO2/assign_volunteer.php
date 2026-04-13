<?php
session_start();
require_once('../db_connect.php');

// NGO Login Check
if (!isset($_SESSION['ngo_id'])) {
    header("Location: ../login.php");
    exit();
}

$ngo_id = $_SESSION['ngo_id'];
$ngo_name = $_SESSION['ngo_name'] ?? "NGO";

// Fetch donations assigned to this NGO but volunteer not assigned
$sql_donations = "
    SELECT d.donation_id, d.food_type, d.quantity, d.pickup_address, d.location, d.status 
    FROM donations d
    LEFT JOIN assigned_volunteers av ON d.donation_id = av.donation_id
    WHERE d.assigned_ngo = $ngo_id 
    AND d.status = 'accepted'
    AND av.volunteer_id IS NULL
";

$result_donations = $conn->query($sql_donations);

// Fetch volunteers near NGO (same city or location)
$sql_volunteers = "
    SELECT v.volunteer_id, v.full_name, v.phone, v.city, v.location 
    FROM volunteers v
    WHERE v.availability = 'Available'
    AND v.is_verified = 1
";

$result_volunteers = $conn->query($sql_volunteers);

// Assign volunteer logic
if (isset($_POST['assign'])) {
    $donation_id = $_POST['donation_id'];
    $volunteer_id = $_POST['volunteer_id'];

    // Insert into assigned_volunteers
    $stmt = $conn->prepare("INSERT INTO assigned_volunteers (donation_id, volunteer_id) VALUES (?, ?)");
    $stmt->bind_param("ii", $donation_id, $volunteer_id);
    $stmt->execute();

    // Update donation status → picked_up
    $conn->query("UPDATE donations SET status = 'picked_up' WHERE donation_id = $donation_id");

    // Log Action
    $log_msg = "Volunteer ID: $volunteer_id assigned by NGO ID: $ngo_id";
    $stmt2 = $conn->prepare("INSERT INTO donation_logs(donation_id, action, performed_by) VALUES (?, ?, ?)");
    $stmt2->bind_param("isi", $donation_id, $log_msg, $ngo_id);
    $stmt2->execute();

    echo "<script>alert('Volunteer Assigned Successfully!'); window.location='ngo_assign_volunteer.php';</script>";
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Assign Volunteer</title>
    <style>
        body { font-family: Arial; background: #f4f4f4; padding: 20px; }
        table { width: 100%; border-collapse: collapse; background: #fff; }
        th, td { padding: 10px; border: 1px solid #ccc; text-align: left; }
        select, button { padding: 8px; }
        h2 { margin-bottom: 15px; }
        .assign-box { background: #fff; padding: 20px; border-radius: 8px; margin-bottom: 20px; }
    </style>
</head>

<body>
    <h2>Assign Nearby Volunteers</h2>

    <?php 
    if ($result_donations->num_rows == 0) {
        echo "<div class='assign-box'><b>No accepted donations waiting for volunteer assignment.</b></div>";
    }

    while ($donation = $result_donations->fetch_assoc()) { ?>
        <div class="assign-box">
            <h3>Donation ID: <?= $donation['donation_id'] ?></h3>
            <p><b>Food:</b> <?= $donation['food_type'] ?> | <b>Qty:</b> <?= $donation['quantity'] ?></p>
            <p><b>Pickup Address:</b> <?= $donation['pickup_address'] ?></p>
            <p><b>Location:</b> <?= $donation['location'] ?></p>

            <form method="POST">
                <input type="hidden" name="donation_id" value="<?= $donation['donation_id'] ?>">

                <label>Select Nearby Volunteer:</label>
                <select name="volunteer_id" required>
                    <option value="">-- Select Volunteer --</option>

                    <?php while ($vol = $result_volunteers->fetch_assoc()) { ?>
                        <?php
                            // simple distance match using city/location
                            $match = false;
                            if (
                                strtolower($vol['city']) == strtolower($donation['location']) ||
                                strtolower($vol['location']) == strtolower($donation['location'])
                            ) {
                                $match = true;
                            }
                        ?>

                        <?php if ($match) { ?>
                            <option value="<?= $vol['volunteer_id'] ?>">
                                <?= $vol['full_name'] ?> (<?= $vol['phone'] ?>) - <?= $vol['city'] ?>
                            </option>
                        <?php } ?>
                    <?php } ?>
                </select>

                <br><br>
                <button type="submit" name="assign">Assign Volunteer</button>
            </form>
        </div>
    <?php } ?>

</body>
</html>
