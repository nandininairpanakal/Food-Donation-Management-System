<?php
// Note: This code assumes it is being included by dashboard.php,
// which already has the session and database connection established.
// So, we don't need to re-include db_connect.php or re-start the session.

// Fetch pending donations
$sql = "SELECT * FROM donations WHERE status = 'pending'";
$result = $conn->query($sql);

?>

<div class="row mt-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header card-header-donations">
                <h4 class="mb-0">Pending Donations</h4>
            </div>
            <div class="card-body">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Donation ID</th>
                            <th>Food Type</th>
                            <th>Quantity</th>
                            <th>Expiry Date</th>
                            <th>Pickup Address</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($result->num_rows > 0) {
                            while($row = $result->fetch_assoc()) {
                                echo "<tr>";
                                echo "<td>" . $row['donation_id'] . "</td>";
                                echo "<td>" . $row['food_type'] . "</td>";
                                echo "<td>" . $row['quantity'] . "</td>";
                                echo "<td>" . $row['expiry_date'] . "</td>";
                                echo "<td>" . $row['pickup_address'] . "</td>";
                                echo "<td><button class='btn btn-success accept-btn' data-donation-id='" . $row['donation_id'] . "'>Accept</button></td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='6'>No pending donations found.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
// This JavaScript code is specific to this page and can be included here.
$(document).ready(function() {
    $('.accept-btn').click(function() {
        var donationId = $(this).data('donation-id');
        if (confirm("Are you sure you want to accept this donation?")) {
            $.ajax({
                url: 'accept_donation.php', // Corrected path. It's in the same directory.
                type: 'POST',
                data: { donation_id: donationId },
                success: function(response) {
                    alert(response);
                    location.reload(); // Reload the page to show the updated list
                }
            });
        }
    });
});
</script>