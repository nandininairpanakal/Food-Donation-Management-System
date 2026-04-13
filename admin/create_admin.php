<?php
require_once __DIR__ . '/../config.php';

$conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Preset admin credentials
$admin_name = "SuperAdmin";
$email = "admin@fooddonation.com";
$password = "admin1234"; // plain password
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// Insert admin (only run once)
$sql = "INSERT INTO admins (admin_name, email, admin_password) VALUES (?, ?, ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("sss", $admin_name, $email, $hashed_password);

if ($stmt->execute()) {
    echo "✅ Admin created successfully!<br>";
    echo "Login with:<br>Email: $email<br>Password: $password";
} else {
    echo "❌ Error: " . $stmt->error;
}

$stmt->close();
$conn->close();
?>
