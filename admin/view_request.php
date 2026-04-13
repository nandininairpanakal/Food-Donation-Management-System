<?php
session_start();
require_once __DIR__ . '/../db_connect.php';

// ✅ Ensure admin login
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

$admin_name = $_SESSION['admin_name'];

// ✅ Fetch all NGO food requests
$query = "
    SELECT r.*, n.organization_name 
    FROM ngo_requests r
    JOIN ngos n ON r.ngo_id = n.ngo_id
    ORDER BY r.created_at DESC";
$result = $conn->query($query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin | View NGO Requests</title>
<style>
body {
    font-family: 'Segoe UI', sans-serif;
    background: #f4f6f9;
    padding: 30px;
}
h1 {
    text-align: center;
    color: #2E7D32;
    margin-bottom: 25px;
}
table {
    width: 100%;
    border-collapse: collapse;
    background: #fff;
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}
th, td {
    padding: 12px 15px;
    border-bottom: 1px solid #eee;
    text-align: left;
}
th {
    background: #388E3C;
    color: white;
}
.status {
    font-weight: bold;
    padding: 6px 10px;
    border-radius: 6px;
    display: inline-block;
}
.Pending { background: #FFF3CD; color: #856404; }
.Fulfilled { background: #D4EDDA; color: #155724; }
.Cancelled { background: #F8D7DA; color: #721C24; }
.action-btn {
    background:#2E7D32; color:#fff; padding:6px 10px;
    border:none; border-radius:6px; cursor:pointer;
}
.action-btn:hover { background:#1B5E20; }
</style>
</head>
<body>

<h1>🍽️ NGO Food Requests</h1>

<table>
<tr>
    <th>Request ID</th>
    <th>NGO Name</th>
    <th>Title</th>
    <th>Quantity</th>
    <th>Location</th>
    <th>Status</th>
    <th>Created On</th>
    <th>Action</th>
</tr>

<?php if ($result->num_rows > 0): ?>
    <?php while($row = $result->fetch_assoc()): ?>
    <tr>
        <td><?php echo $row['request_id']; ?></td>
        <td><?php echo htmlspecialchars($row['organization_name']); ?></td>
        <td><?php echo htmlspecialchars($row['request_title']); ?></td>
        <td><?php echo htmlspecialchars($row['quantity_needed']); ?></td>
        <td><?php echo htmlspecialchars($row['location']); ?></td>
        <td><span class="status <?php echo $row['status']; ?>"><?php echo $row['status']; ?></span></td>
        <td><?php echo $row['created_at']; ?></td>
        <td>
            <?php if ($row['status'] === 'Pending'): ?>
                <form method="post" action="update_request_status.php" style="display:inline;">
                    <input type="hidden" name="request_id" value="<?php echo $row['request_id']; ?>">
                    <input type="hidden" name="new_status" value="Fulfilled">
                    <button class="action-btn">Mark Fulfilled</button>
                </form>
            <?php else: ?>
                ✅ Completed
            <?php endif; ?>
        </td>
    </tr>
    <?php endwhile; ?>
<?php else: ?>
    <tr><td colspan="8" style="text-align:center;">No requests found</td></tr>
<?php endif; ?>

</table>

</body>
</html>
