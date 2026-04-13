<?php
session_start();
require_once('../db_connect.php');

// Ensure volunteer is logged in
if (!isset($_SESSION['volunteer_id'])) {
    header("Location: ../login.php");
    exit();
}

// Must receive donation_id
if (!isset($_GET['donation_id'])) {
    echo "<h3>No donation selected!</h3>";
    exit();
}

$donation_id = intval($_GET['donation_id']);

// Fetch donation details
$sql_donation = "SELECT donation_id, food_type, quantity, pickup_address, assigned_ngo 
                 FROM donations WHERE donation_id = $donation_id";

$result_donation = $conn->query($sql_donation);
if ($result_donation->num_rows == 0) {
    echo "<h3>Donation not found!</h3>";
    exit();
}

$donation = $result_donation->fetch_assoc();

// Fetch orphanages under the assigned NGO
$ngo_id = $donation['assigned_ngo'];

$sql_orphan = "SELECT orphanage_id, organization_name, phone, address 
               FROM orphanages WHERE ngo_id = $ngo_id";

$orphan_result = $conn->query($sql_orphan);

?>
<!DOCTYPE html>
<html>
<head>
    <title>Delivery Details</title>
    <style>
        body { font-family: Arial; background:#f2f4f7; padding:20px; }
        .wrap { width:60%; margin:auto; background:white; padding:20px; border-radius:8px;
                box-shadow:0 0 10px rgba(0,0,0,0.1); }
        .box { padding:10px; background:#f9f9f9; border-left:4px solid #007bff; margin-bottom:15px; }
        h2 { color:#333; }
        table { width:100%; border-collapse:collapse; margin-top:15px; }
        table, th, td { border:1px solid #ccc; }
        th, td { padding:10px; text-align:left; }
        th { background:#007bff; color:white; }
    </style>
</head>

<body>
<div class="wrap">

    <h2>Delivery Details</h2>

    <div class="box">
        <strong>Food Type:</strong> <?= $donation['food_type'] ?><br>
        <strong>Quantity:</strong> <?= $donation['quantity'] ?><br>
        <strong>Pickup Address:</strong> <?= $donation['pickup_address'] ?>
    </div>

    <h3>Deliver To One of These Orphanages (Under Assigned NGO)</h3>

    <?php if ($orphan_result->num_rows == 0) { ?>
        <p><b>No orphanages registered under this NGO.</b></p>
    <?php } else { ?>
        <table>
            <tr>
                <th>Orphanage Name</th>
                <th>Address</th>
                <th>Phone</th>
            </tr>

            <?php while ($orphan = $orphan_result->fetch_assoc()) { ?>
                <tr>
                    <td><?= $orphan['organization_name'] ?></td>
                    <td><?= $orphan['address'] ?></td>
                    <td><?= $orphan['phone'] ?></td>
                </tr>
            <?php } ?>
        </table>
    <?php } ?>

    <br>
    <a href="assigned_task.php">
        <button style="padding:10px 20px; background:#007bff; color:white; border:none; border-radius:5px;">
            Back
        </button>
    </a>

</div>
</body>
</html>
