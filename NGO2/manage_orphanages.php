<?php
session_start();
require_once('../db_connect.php');

// Ensure NGO login
if (!isset($_SESSION['ngo_id'])) {
    header("Location: ../login.php");
    exit();
}

$ngo_id = $_SESSION['ngo_id'];
$message = "";

// --------------------------------------------
// DELETE orphanage
// --------------------------------------------
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $delete = $conn->query("DELETE FROM orphanages WHERE orphanage_id = $id AND ngo_id = $ngo_id");

    if ($delete) {
        $message = "<div class='alert alert-success'>Orphanage deleted successfully.</div>";
    } else {
        $message = "<div class='alert alert-danger'>Error deleting orphanage.</div>";
    }
}

// --------------------------------------------
// EDIT orphanage (when ?edit=id)
// --------------------------------------------
$edit_mode = false;
$edit_data = [];

if (isset($_GET['edit'])) {
    $edit_mode = true;
    $edit_id = intval($_GET['edit']);

    $sql = "SELECT * FROM orphanages WHERE orphanage_id = $edit_id AND ngo_id = $ngo_id";
    $result = $conn->query($sql);

    if ($result->num_rows == 0) {
        die("Invalid Orphanage!");
    }

    $edit_data = $result->fetch_assoc();

    // UPDATE Form Submit
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $name = $_POST['organization_name'];
        $contact = $_POST['contact_person'];
        $phone = $_POST['phone'];
        $email = $_POST['email'];
        $address = $_POST['address'];
        $capacity = $_POST['capacity'];
        $notes = $_POST['notes'];

        $update = $conn->prepare("UPDATE orphanages 
                                  SET organization_name=?, contact_person=?, phone=?, email=?, address=?, capacity=?, notes=? 
                                  WHERE orphanage_id=? AND ngo_id=?");

        $update->bind_param("sssssisii", $name, $contact, $phone, $email, $address, $capacity, $notes, $edit_id, $ngo_id);

        if ($update->execute()) {
            $message = "<div class='alert alert-success'>Orphanage updated successfully!</div>";
            // Refresh data to show updated values in form
            $refresh_sql = "SELECT * FROM orphanages WHERE orphanage_id = $edit_id AND ngo_id = $ngo_id";
            $refresh_result = $conn->query($refresh_sql);
            $edit_data = $refresh_result->fetch_assoc();
        } else {
            $message = "<div class='alert alert-danger'>Update failed.</div>";
        }
    }
}

// --------------------------------------------
// FETCH orphanages (for listing)
// --------------------------------------------
$sql = "SELECT * FROM orphanages WHERE ngo_id = $ngo_id ORDER BY created_at DESC";
$list_result = $conn->query($sql);

?>
<!DOCTYPE html>
<html>
<head>
    <title>Manage Orphanages</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">

    <style>
        /* Layout & Sidebar CSS */
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            background: #f4f6f9; 
            margin: 0; 
            display: flex;
        }

        /* Sidebar Styling */
        .sidebar {
            width: 240px;
            background: #1976D2;
            color: #fff;
            height: 100vh;
            position: fixed;
            top: 0; left: 0;
            display: flex;
            flex-direction: column;
            box-shadow: 2px 0 5px rgba(0,0,0,0.1);
            z-index: 1000;
        }
        .sidebar h2 {
            text-align: center;
            padding: 20px 0;
            border-bottom: 1px solid rgba(255,255,255,0.2);
            margin: 0;
            font-size: 20px;
            color: #fff;
        }
        .sidebar a {
            padding: 15px 20px;
            display: block;
            color: #fff;
            text-decoration: none;
            transition: 0.3s;
            font-size: 15px;
        }
        .sidebar a:hover { background: #1565C0; }
        .logout {
            margin-top: auto;
            padding: 15px 20px;
            background: #C62828;
            text-align: center;
        }
        .logout a { font-weight: bold; color: #fff; text-decoration: none; display: block;}
        .logout:hover { background: #B71C1C; }

        /* Main Content Styling */
        .main-content {
            margin-left: 240px;
            padding: 30px;
            width: 100%;
            min-height: 100vh;
        }

        .card { padding: 25px; border-radius: 12px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); border:none; }
        h2.page-title { font-weight: bold; color: #1a237e; margin-bottom: 20px; }
        .status-pending { color: #ff9800; font-weight: bold; }
        .status-verified { color: #2e7d32; font-weight: bold; }
        .status-rejected { color: #c62828; font-weight: bold; }
        .top-btn { float: right; }
    </style>
</head>

<body>

<!-- SIDEBAR -->
<div class="sidebar">
    <h2>NGO Panel</h2>
    <a href="ngo_dashboard.php">🏠 Dashboard</a>
    <a href="assigned_donations.php">🍲 View Donations</a>
    <a href="ngo_manage_volunteers.php">🙋 Manage Volunteers</a>
    <a href="add_orphanages.php">➕ Add Orphanage</a>
    <a href="manage_orphanages.php" style="background: #1565C0;">🏠 Manage Orphanages</a>
    <a href="messages.php">💬 Messages</a>
    <a href="reports.php">📊 Reports</a>
    <div class="logout">
        <a href="ngo_logout.php">🚪 Logout</a>
    </div>
</div>

<!-- MAIN CONTENT -->
<div class="main-content">
    <div class="container-fluid"> <!-- Changed to container-fluid for better width usage -->
        <div class="card">

            <?= $message ?>

            <?php if ($edit_mode) { ?>

                <!-- ------------------------------------- -->
                <!-- EDIT FORM SECTION -->
                <!-- ------------------------------------- -->

                <h2 class="page-title">Edit Orphanage</h2>

                <form method="POST" class="mt-3">

                    <div class="mb-3">
                        <label class="form-label">Orphanage Name</label>
                        <input type="text" class="form-control" name="organization_name" 
                               value="<?= htmlspecialchars($edit_data['organization_name']) ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Contact Person</label>
                        <input type="text" class="form-control" name="contact_person" 
                               value="<?= htmlspecialchars($edit_data['contact_person']) ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Phone</label>
                        <input type="text" class="form-control" name="phone" 
                               value="<?= htmlspecialchars($edit_data['phone']) ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control" name="email" 
                               value="<?= htmlspecialchars($edit_data['email']) ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Address</label>
                        <textarea class="form-control" name="address"><?= htmlspecialchars($edit_data['address']) ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Capacity</label>
                        <input type="number" class="form-control" name="capacity" 
                               value="<?= htmlspecialchars($edit_data['capacity']) ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Notes</label>
                        <textarea class="form-control" name="notes"><?= htmlspecialchars($edit_data['notes']) ?></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary">Save Changes</button>
                    <a href="manage_orphanages.php" class="btn btn-secondary">Back</a>

                </form>

            <?php } else { ?>

                <!-- ------------------------------------- -->
                <!-- VIEW ORPHANAGES SECTION -->
                <!-- ------------------------------------- -->

                <h2 class="page-title">
                    Your Orphanages
                    <a href="add_orphanages.php" class="btn btn-success top-btn">+ Add New</a>
                </h2>

                <table class="table table-bordered table-hover mt-4">
                    <thead class="table-primary">
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            <th>Contact</th>
                            <th>Phone</th>
                            <th>Email</th>
                            <th>Capacity</th>
                            <th>Status</th>
                            <th width="150">Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php
                    if ($list_result->num_rows > 0) {
                        $count = 1;
                        while ($row = $list_result->fetch_assoc()) {
                            echo "<tr>";
                            echo "<td>".$count++."</td>";
                            echo "<td>".htmlspecialchars($row['organization_name'])."</td>";
                            echo "<td>".htmlspecialchars($row['contact_person'])."</td>";
                            echo "<td>".htmlspecialchars($row['phone'])."</td>";
                            echo "<td>".htmlspecialchars($row['email'])."</td>";
                            echo "<td>".htmlspecialchars($row['capacity'])."</td>";

                            if ($row['is_verified'] == 1)
                                echo "<td class='status-verified'>Verified</td>";
                            elseif ($row['is_verified'] == -1)
                                echo "<td class='status-rejected'>Rejected</td>";
                            else
                                echo "<td class='status-pending'>Pending</td>";

                            echo "<td>
                                    <a href='manage_orphanages.php?edit=".$row['orphanage_id']."' class='btn btn-primary btn-sm'>Edit</a>
                                    <a href='manage_orphanages.php?delete=".$row['orphanage_id']."' 
                                       class='btn btn-danger btn-sm'
                                       onclick='return confirm(\"Delete this orphanage?\");'>Delete</a>
                                  </td>";

                            echo "</tr>";
                        }
                    } else {
                        echo "<tr><td colspan='8' class='text-center text-muted'>No orphanages added yet.</td></tr>";
                    }
                    ?>
                    </tbody>
                </table>

            <?php } ?>

        </div>
    </div>
</div>

</body>
</html>