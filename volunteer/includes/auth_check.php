<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'volunteer') {
    // Redirect to login if not logged in as volunteer
    header("Location: ../index.php");
    exit();
}
