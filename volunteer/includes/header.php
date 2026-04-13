<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Volunteer Dashboard</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include 'sidebar.php'; ?>
    <div class="main-content">
        <header>
            <h1>Welcome, <?php echo $_SESSION['username'] ?? 'Volunteer'; ?></h1>
            <nav>
                <a href="assigned_tasks.php">Tasks</a> |
                <a href="notifications.php">Notifications</a> |
                <a href="messages.php">Messages</a> |
                <a href="feedback.php">Feedback</a> |
                <a href="logout.php">Logout</a>
            </nav>
        </header>
        <section class="content">
