<?php
session_start();
require_once('../db_connect.php');

// Check NGO login
if (!isset($_SESSION['ngo_id'])) {
    header("Location: ../login.php");
    exit();
}

$ngo_id = $_SESSION['ngo_id'];
$message = "";

// Form submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = $_POST['organization_name'];
    $contact_person = $_POST['contact_person'];
    $phone = $_POST['phone'];
    $email = $_POST['email'];
    $address = $_POST['address'];
    $capacity = $_POST['capacity'];
    $notes = $_POST['notes'];

    $created_by_admin = 0;

    $sql = "INSERT INTO orphanages 
            (ngo_id, organization_name, contact_person, phone, email, address, capacity, notes, created_by_admin)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("isssssisi", $ngo_id, $name, $contact_person, $phone, $email, $address, $capacity, $notes, $created_by_admin);

    if ($stmt->execute()) {
        $message = "<div class='alert alert-success text-center'>Orphanage added successfully!</div>";
    } else {
        $message = "<div class='alert alert-danger text-center'>Error: " . $stmt->error . "</div>";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Orphanage</title>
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

        .card {
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            padding: 20px;
            background: white;
        }
        h2.page-title {
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 20px;
        }
        .btn-primary {
            background: #0066cc;
            border: none;
            border-radius: 8px;
        }
        .btn-primary:hover {
            background: #004999;
        }
        .btn-secondary {
            border-radius: 8px;
        }
        label {
            font-weight: 600;
        }
    </style>
</head>

<body>

<!-- SIDEBAR -->
<div class="sidebar">
    <h2>NGO Panel</h2>
    <a href="ngo_dashboard.php">🏠 Dashboard</a>
    <a href="assigned_donations.php">🍲 View Donations</a>
    <a href="ngo_manage_volunteers.php">🙋 Manage Volunteers</a>
    <a href="add_orphanages.php" style="background: #1565C0;">➕ Add Orphanage</a>
    <a href="manage_orphanages.php">🏠 Manage Orphanages</a>
    <a href="messages.php">💬 Messages</a>
    <a href="reports.php">📊 Reports</a>
    <div class="logout">
        <a href="ngo_logout.php">🚪 Logout</a>
    </div>
</div>

<!-- MAIN CONTENT -->
<div class="main-content">
    <div class="container" style="max-width: 700px;">
        <div class="card">
            <h2 class="page-title text-center">Add New Orphanage</h2>

            <?= $message ?>

            <form method="POST">

                <div class="mb-3">
                    <label class="form-label">Orphanage Name</label>
                    <input type="text" class="form-control" name="organization_name" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Contact Person</label>
                    <input type="text" class="form-control" name="contact_person" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Phone</label>
                    <input type="text" class="form-control" name="phone" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Email (optional)</label>
                    <input type="email" class="form-control" name="email">
                </div>

                <div class="mb-3">
                    <label class="form-label">Address</label>
                    <textarea class="form-control" name="address" required rows="3"></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label">Capacity</label>
                    <input type="number" class="form-control" name="capacity">
                </div>

                <div class="mb-3">
                    <label class="form-label">Notes (Optional)</label>
                    <textarea class="form-control" name="notes" rows="3"></textarea>
                </div>

                <div class="d-flex justify-content-between">
                    <a href="ngo_dashboard.php" class="btn btn-secondary">Back</a>
                    <button type="submit" class="btn btn-primary">Add Orphanage</button>
                </div>

            </form>
        </div>
    </div>
</div>

</body>
</html>