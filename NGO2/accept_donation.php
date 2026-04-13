<?php
require_once('db_connect.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['donation_id'])) {
    $donationId = $_POST['donation_id'];

    // Update the donation status to 'accepted'
    $stmt = $conn->prepare("UPDATE donations SET status = 'accepted' WHERE donation_id = ?");
    $stmt->bind_param("i", $donationId);

    if ($stmt->execute()) {
        // Insert a log entry
        $logAction = "Donation accepted";
        $logStmt = $conn->prepare("INSERT INTO donation_logs (donation_id, action, performed_by) VALUES (?, ?, ?)");
        $performedBy = 1; // Replace with a dynamic NGO user ID from the session
        $logStmt->bind_param("isi", $donationId, $logAction, $performedBy);
        $logStmt->execute();

        echo "Donation accepted successfully.";
    } else {
        echo "Error accepting donation: " . $conn->error;
    }

    $stmt->close();
    $conn->close();
}
?>