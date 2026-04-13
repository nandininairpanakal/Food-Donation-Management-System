<?php
session_start();
require_once __DIR__ . '/../db_connect.php';

// 1. Check if Admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

$success_msg = "";
$error_msg = "";
$orphanage = [];

// 2. Get Orphanage ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: orphanages.php");
    exit();
}

$orphanage_id = intval($_GET['id']);

// 3. Handle Update Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {
    $org_name = trim($_POST['organization_name']);
    $contact  = trim($_POST['contact_person']);
    $phone    = trim($_POST['phone']);
    $email    = trim($_POST['email']);
    $address  = trim($_POST['address']);
    $capacity = intval($_POST['capacity']);
    $notes    = trim($_POST['notes']);

    // Prepare Update
    $stmt = $conn->prepare("UPDATE orphanages SET organization_name=?, contact_person=?, phone=?, email=?, address=?, capacity=?, notes=? WHERE orphanage_id=?");
    
    if ($stmt) {
        $stmt->bind_param("sssssisi", $org_name, $contact, $phone, $email, $address, $capacity, $notes, $orphanage_id);
        
        if ($stmt->execute()) {
            $success_msg = "Orphanage updated successfully!";
        } else {
            $error_msg = "Error updating record: " . $conn->error;
        }
        $stmt->close();
    } else {
        $error_msg = "Database preparation error: " . $conn->error;
    }
}

// 4. Fetch Existing Data
$stmt_fetch = $conn->prepare("SELECT * FROM orphanages WHERE orphanage_id = ?");
$stmt_fetch->bind_param("i", $orphanage_id);
$stmt_fetch->execute();
$result = $stmt_fetch->get_result();

if ($result->num_rows === 0) {
    echo "Orphanage not found.";
    exit();
}

$orphanage = $result->fetch_assoc();
$stmt_fetch->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Orphanage</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f4f6f9; padding: 20px; }
        .container { max-width: 600px; margin: 0 auto; background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h2 { text-align: center; color: #333; margin-bottom: 20px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; font-weight: bold; margin-bottom: 5px; color: #555; }
        input, textarea { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 5px; font-size: 14px; box-sizing: border-box; }
        .btn-submit { width: 100%; background: #2E7D32; color: #fff; padding: 12px; border: none; border-radius: 5px; font-size: 16px; cursor: pointer; font-weight: bold; }
        .btn-submit:hover { background: #1B5E20; }
        .btn-back { display: inline-block; margin-bottom: 15px; color: #2E7D32; text-decoration: none; font-weight: bold; }
        .alert { padding: 10px; margin-bottom: 15px; border-radius: 5px; text-align: center; }
        .alert-success { background: #d4edda; color: #155724; }
        .alert-error { background: #f8d7da; color: #721c24; }
    </style>
</head>
<body>

<div class="container">
    <a href="orphanages.php" class="btn-back">← Back to List</a>
    <h2>Edit Orphanage</h2>

    <?php if ($success_msg): ?>
        <div class="alert alert-success"><?= $success_msg ?></div>
    <?php endif; ?>
    
    <?php if ($error_msg): ?>
        <div class="alert alert-error"><?= $error_msg ?></div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="form-group">
            <label>Orphanage Name</label>
            <input type="text" name="organization_name" value="<?= htmlspecialchars($orphanage['organization_name']) ?>" required>
        </div>

        <div class="form-group">
            <label>Contact Person</label>
            <input type="text" name="contact_person" value="<?= htmlspecialchars($orphanage['contact_person']) ?>" required>
        </div>

        <div class="form-group">
            <label>Phone</label>
            <input type="text" name="phone" value="<?= htmlspecialchars($orphanage['phone']) ?>" required>
        </div>

        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" value="<?= htmlspecialchars($orphanage['email']) ?>">
        </div>

        <div class="form-group">
            <label>Address</label>
            <textarea name="address" rows="3" required><?= htmlspecialchars($orphanage['address']) ?></textarea>
        </div>

        <div class="form-group">
            <label>Capacity</label>
            <input type="number" name="capacity" value="<?= htmlspecialchars($orphanage['capacity']) ?>">
        </div>

        <div class="form-group">
            <label>Notes (Optional)</label>
            <textarea name="notes" rows="2"><?= htmlspecialchars($orphanage['notes']) ?></textarea>
        </div>

        <button type="submit" name="update" class="btn-submit">Update Orphanage</button>
    </form>
</div>

</body>
</html>