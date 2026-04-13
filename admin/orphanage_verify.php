<?php
session_start();
require_once __DIR__ . '/../db_connect.php';

// 1. Check if Admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

// 2. Validate GET parameters
if (isset($_GET['id']) && isset($_GET['status'])) {
    $orphanage_id = intval($_GET['id']);
    $new_status = intval($_GET['status']); // 1 for verify, 0 for unverify

    // 3. Update the verification status
    $stmt = $conn->prepare("UPDATE orphanages SET is_verified = ? WHERE orphanage_id = ?");
    
    if ($stmt) {
        $stmt->bind_param("ii", $new_status, $orphanage_id);
        
        if ($stmt->execute()) {
            // Success: Redirect back to orphanages list
            $msg = ($new_status == 1) ? "Orphanage verified successfully." : "Orphanage verification removed.";
            // Optional: You could store $msg in session to display it
        } else {
            // Error handling (optional logging)
            echo "Error updating record: " . $conn->error;
        }
        $stmt->close();
    }
}

// 4. Redirect back to the management page
header("Location: orphanages.php");
exit();
?>