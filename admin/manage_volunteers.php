<?php
session_start();
require_once __DIR__ . '/../db_connect.php';

// ✅ Redirect if not logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}
$admin_name = $_SESSION['admin_name'];

// ✅ Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['verify_id'])) {
        // Verify volunteer
        $vid = intval($_POST['verify_id']);
        $stmt = $conn->prepare("UPDATE volunteers SET is_verified = 1 WHERE volunteer_id = ?");
        $stmt->bind_param("i", $vid);
        $stmt->execute();
    }

    if (isset($_POST['delete_id'])) {
        // Delete volunteer
        $vid = intval($_POST['delete_id']);
        $stmt = $conn->prepare("DELETE FROM volunteers WHERE volunteer_id = ?");
        $stmt->bind_param("i", $vid);
        $stmt->execute();
    }

    if (isset($_POST['edit_id'])) {
        // Edit volunteer details
        $vid     = intval($_POST['edit_id']);
        $name    = trim($_POST['name']);
        $email   = trim($_POST['email']);
        $phone   = trim($_POST['phone']);

        $stmt = $conn->prepare("UPDATE volunteers SET full_name=?, email=?, phone=? WHERE volunteer_id=?");
        $stmt->bind_param("sssi", $name, $email, $phone, $vid);
        $stmt->execute();
    }
}

/// ✅ Fetch volunteers
$sql = "SELECT v.*, u.username AS user_name
        FROM volunteers v
        JOIN users u ON v.user_id = u.user_id
        ORDER BY v.approved_at DESC";
$result = $conn->query($sql);

// ✅ Add this check to find the real error
if ($result === false) {
    die("SQL Error: " . $conn->error);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Volunteers | Food Donation System</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6f9; margin: 0; }
        .container { margin-left: 240px; padding: 20px; }
        h1 { margin-bottom: 20px; }
        table {
            width: 100%; border-collapse: collapse; background: #fff;
            box-shadow: 0 2px 6px rgba(0,0,0,0.1);
        }
        th, td { padding: 12px; border-bottom: 1px solid #ddd; text-align: left; }
        th { background: #388E3C; color: #fff; }
        tr:hover { background: #f1f1f1; }
        button {
            padding: 6px 10px; border: none; border-radius: 4px; cursor: pointer;
            font-size: 14px;
        }
         .sidebar {width:240px;background:#388E3C;color:white;height:100vh;position:fixed;top:0;left:0;display:flex;flex-direction:column;}
    .sidebar h2 {text-align:center;padding:20px 0;border-bottom:1px solid rgba(255,255,255,0.2);}
    .sidebar a {padding:15px 20px;display:block;color:white;text-decoration:none;transition:0.3s;}
    .sidebar a:hover {background:#2E7D32;}
        .verify-btn { background: #388E3C; color: #fff; }
        .edit-btn { background: #0288D1; color: #fff; }
        .delete-btn { background: #C62828; color: #fff; }
        .verify-btn:hover { background: #2E7D32; }
        .edit-btn:hover { background: #0277BD; }
        .delete-btn:hover { background: #B71C1C; }
        .form-inline { display: inline; }
        .edit-form input {
            width: 90%; padding: 4px; margin-bottom: 4px; border: 1px solid #ccc; border-radius: 4px;
        }
    </style>
</head>
<body>

    <?php include 'sidebar.php'; ?>

    <div class="container">
        
        <h1>Manage Volunteers</h1>

        <table>
            <thead>
                <tr>
                    <th>Volunteer Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Status</th>
                    <th>Joined</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result && $result->num_rows > 0): ?>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['full_name']) ?></td>
                            <td><?= htmlspecialchars($row['email']) ?></td>
                            <td><?= htmlspecialchars($row['phone']) ?></td>
                            <td>
                                <?= $row['is_verified'] ? '<span style="color:green;">Verified</span>' : '<span style="color:red;">Pending</span>' ?>
                            </td>
                            <td><?= htmlspecialchars($row['approved_at']) ?></td>
                            <td>
                                <?php if (!$row['is_verified']): ?>
                                    <form class="form-inline" method="POST">
                                        <input type="hidden" name="verify_id" value="<?= $row['volunteer_id'] ?>">
                                        <button type="submit" class="verify-btn">Verify</button>
                                    </form>
                                <?php endif; ?>

                                <button class="edit-btn" onclick="toggleEditForm(<?= $row['volunteer_id'] ?>)">Edit</button>

                                <form class="form-inline" method="POST" onsubmit="return confirm('Are you sure?');">
                                    <input type="hidden" name="delete_id" value="<?= $row['volunteer_id'] ?>">
                                    <button type="submit" class="delete-btn">Delete</button>
                                </form>
                            </td>
                        </tr>

                        <tr id="edit-form-<?= $row['volunteer_id'] ?>" style="display:none; background:#f9f9f9;">
                            <td colspan="6"> <form class="edit-form" method="POST">
                                    <input type="hidden" name="edit_id" value="<?= $row['volunteer_id'] ?>">
                                    <input type="text" name="name" value="<?= htmlspecialchars($row['full_name']) ?>" placeholder="Full Name" required>
                                    <input type="email" name="email" value="<?= htmlspecialchars($row['email']) ?>" placeholder="Email" required>
                                    <input type="text" name="phone" value="<?= htmlspecialchars($row['phone']) ?>" placeholder="Phone" required>
                                    <button type="submit" class="verify-btn">Save</button>
                                    <button type="button" onclick="toggleEditForm(<?= $row['volunteer_id'] ?>)">Cancel</button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="text-align:center;">No volunteers found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <script>
        function toggleEditForm(id) {
            const row = document.getElementById('edit-form-' + id);
            row.style.display = (row.style.display === 'none' || row.style.display === '') ? 'table-row' : 'none';
        }
    </script>
</body>
</html>