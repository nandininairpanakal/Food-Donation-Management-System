<?php
require_once(__DIR__ . '/../db_connect.php');
session_start();

// Ensure NGO login
if (!isset($_SESSION['ngo_id'])) {
    header("Location: ../login.php");
    exit();
}

$ngo_id = $_SESSION['ngo_id'];

/* -----------------------
   Get NGO location
----------------------- */
$ngo_stmt = $conn->prepare("SELECT city, state FROM ngos WHERE ngo_id = ?");
$ngo_stmt->bind_param("i", $ngo_id);
$ngo_stmt->execute();
$ngo = $ngo_stmt->get_result()->fetch_assoc();
$ngo_stmt->close();

$ngo_city = $ngo['city'];
$ngo_state = $ngo['state'];

/* -----------------------
   Handle Volunteer Info Update (POST)
----------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_volunteer'])) {
    $volunteer_id = intval($_POST['volunteer_id']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $city = trim($_POST['city']);
    $state = trim($_POST['state']);

    $update = $conn->prepare("
        UPDATE volunteers 
        SET email = ?, phone = ?, city = ?, state = ?
        WHERE volunteer_id = ?
    ");
    $update->bind_param("ssssi", $email, $phone, $city, $state, $volunteer_id);
    $update->execute();
    $update->close();

    $_SESSION['success'] = "Volunteer details updated successfully!";
    header("Location: volunteer.php");
    exit();
}

/* -----------------------
   Fetch nearby volunteers (based on NGO city/state)
----------------------- */
$sql_volunteers = "
    SELECT volunteer_id, full_name, email, phone, city, state, availability 
    FROM volunteers 
    WHERE (city = '$ngo_city' OR state = '$ngo_state')
    ORDER BY is_verified DESC, full_name ASC
";
$result_volunteers = $conn->query($sql_volunteers);
if (!$result_volunteers) {
    die("Volunteer query failed: " . $conn->error);
}

/* -----------------------
   Fetch accepted donations needing a volunteer
----------------------- */
$sql_donations = "
    SELECT donation_id, food_type, pickup_address 
    FROM donations 
    WHERE status = 'accepted' AND (assigned_ngo = '$ngo_id' OR assigned_ngo IS NULL)
";
$result_donations = $conn->query($sql_donations);
if (!$result_donations) {
    die("Donations query failed: " . $conn->error);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Volunteers | NGO Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f4f6f9; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .card { border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        .card-header { background-color: #1976D2; color: white; font-weight: bold; font-size: 1.2rem; border-top-left-radius: 15px; border-top-right-radius: 15px; }
        table th { background-color: #e9ecef; }
        table tr:hover { background-color: #f1f1f1; }
        .btn-primary { background-color: #1976D2; border: none; }
        .btn-primary:hover { background-color: #0d47a1; }
        .success { background:#DFF2BF; color:#4F8A10; padding:10px; margin-bottom:20px; border-radius:5px; }
        .form-label { font-weight: 500; }
    </style>
</head>
<body>

<div class="container mt-5">
    <div class="row">
        <div class="col-12">
            <?php if (isset($_SESSION['success'])): ?>
                <div class="success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
            <?php endif; ?>

            <!-- Nearby Volunteers -->
            <div class="card mb-4">
                <div class="card-header">
                    Nearby Volunteers (Location: <?php echo htmlspecialchars("$ngo_city, $ngo_state"); ?>)
                </div>
                <div class="card-body">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>City</th>
                                <th>State</th>
                                <th>Availability</th>
                                <th>Edit</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if ($result_volunteers->num_rows > 0) {
                                while ($row = $result_volunteers->fetch_assoc()) {
                                    echo "<tr>";
                                    echo "<td>" . htmlspecialchars($row['full_name']) . "</td>";
                                    echo "<td>" . htmlspecialchars($row['email']) . "</td>";
                                    echo "<td>" . htmlspecialchars($row['phone']) . "</td>";
                                    echo "<td>" . htmlspecialchars($row['city']) . "</td>";
                                    echo "<td>" . htmlspecialchars($row['state']) . "</td>";
                                    echo "<td>" . htmlspecialchars($row['availability']) . "</td>";
                                    echo "<td>
                                            <button class='btn btn-sm btn-primary' data-bs-toggle='modal' data-bs-target='#updateVolunteerModal' 
                                                data-id='{$row['volunteer_id']}'
                                                data-name='{$row['full_name']}'
                                                data-email='{$row['email']}'
                                                data-phone='{$row['phone']}'
                                                data-city='{$row['city']}'
                                                data-state='{$row['state']}'>
                                                Edit
                                            </button>
                                          </td>";
                                    echo "</tr>";
                                }
                            } else {
                                echo "<tr><td colspan='7'>No volunteers found nearby.</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Update Volunteer Modal -->
            <div class="modal fade" id="updateVolunteerModal" tabindex="-1" aria-labelledby="updateVolunteerLabel" aria-hidden="true">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <form method="POST" action="">
                            <div class="modal-header bg-primary text-white">
                                <h5 class="modal-title" id="updateVolunteerLabel">Update Volunteer Details</h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <input type="hidden" name="volunteer_id" id="volunteer_id">
                                <div class="mb-3">
                                    <label class="form-label">Full Name</label>
                                    <input type="text" id="volunteer_name" class="form-control" disabled>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Email</label>
                                    <input type="email" name="email" id="volunteer_email" class="form-control" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Phone</label>
                                    <input type="text" name="phone" id="volunteer_phone" class="form-control" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">City</label>
                                    <input type="text" name="city" id="volunteer_city" class="form-control" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">State</label>
                                    <input type="text" name="state" id="volunteer_state" class="form-control" required>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="submit" name="update_volunteer" class="btn btn-primary">Save Changes</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Assign Volunteer Section -->
            <div class="card mt-4">
                <div class="card-header bg-success text-white">Assign Volunteer to Donation</div>
                <div class="card-body">
                    <form action="../api/assign_volunteer.php" method="POST">
                        <div class="mb-3">
                            <label for="donation_select" class="form-label">Select Donation:</label>
                            <select class="form-select" id="donation_select" name="donation_id" required>
                                <?php
                                if ($result_donations->num_rows > 0) {
                                    while ($row = $result_donations->fetch_assoc()) {
                                        echo "<option value='" . $row['donation_id'] . "'>" . htmlspecialchars($row['food_type']) . " — " . htmlspecialchars($row['pickup_address']) . "</option>";
                                    }
                                } else {
                                    echo "<option disabled>No accepted donations available.</option>";
                                }
                                ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="volunteer_select" class="form-label">Select Volunteer:</label>
                            <select class="form-select" id="volunteer_select" name="volunteer_id" required>
                                <?php
                                $result_volunteers->data_seek(0);
                                while ($row = $result_volunteers->fetch_assoc()) {
                                    echo "<option value='" . $row['volunteer_id'] . "'>" . htmlspecialchars($row['full_name']) . " (" . htmlspecialchars($row['city']) . ")</option>";
                                }
                                ?>
                            </select>
                        </div>

                        <button type="submit" class="btn btn-success mt-2">Assign Volunteer</button>
                    </form>
                </div>
            </div>

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Pass volunteer data to modal for editing
    const updateVolunteerModal = document.getElementById('updateVolunteerModal');
    updateVolunteerModal.addEventListener('show.bs.modal', event => {
        const button = event.relatedTarget;
        document.getElementById('volunteer_id').value = button.getAttribute('data-id');
        document.getElementById('volunteer_name').value = button.getAttribute('data-name');
        document.getElementById('volunteer_email').value = button.getAttribute('data-email');
        document.getElementById('volunteer_phone').value = button.getAttribute('data-phone');
        document.getElementById('volunteer_city').value = button.getAttribute('data-city');
        document.getElementById('volunteer_state').value = button.getAttribute('data-state');
    });
</script>
</body>
</html>
