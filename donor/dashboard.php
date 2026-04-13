<?php
session_start();
require_once __DIR__ . '/../db_connect.php';

// Ensure donor is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'donor') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Donor Dashboard</title>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #2E7D32;
            --primary-dark: #1B5E20;
            --accent-color: #4CAF50;
            --text-light: #f4f6f9;
            --sidebar-width: 260px;
        }

        body {
            margin: 0;
            font-family: 'Poppins', sans-serif;
            background: #f4f6f9;
            display: flex;
            height: 100vh;
            overflow: hidden;
        }

        /* Sidebar Styles */
        .sidebar {
            width: var(--sidebar-width);
            background: linear-gradient(180deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            color: white;
            display: flex;
            flex-direction: column;
            box-shadow: 4px 0 10px rgba(0,0,0,0.1);
            z-index: 10;
        }

        .sidebar h2 {
            text-align: center;
            margin: 0;
            padding: 30px 20px;
            font-size: 22px;
            font-weight: 600;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            letter-spacing: 0.5px;
        }
        
        .sidebar h2 i { margin-right: 10px; color: #A5D6A7; }

        .nav-links {
            flex-grow: 1;
            padding: 20px 0;
            overflow-y: auto;
        }

        .sidebar a {
            display: flex;
            align-items: center;
            padding: 15px 25px;
            text-decoration: none;
            color: rgba(255,255,255,0.9);
            font-size: 15px;
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
            cursor: pointer; /* Ensure it looks clickable */
        }

        .sidebar a:hover {
            background: rgba(255,255,255,0.1);
            color: white;
            border-left: 4px solid var(--accent-color);
            padding-left: 30px;
        }

        .sidebar a i {
            width: 25px;
            margin-right: 15px;
            font-size: 18px;
        }

        .logout {
            padding: 20px;
            border-top: 1px solid rgba(255,255,255,0.1);
        }

        .logout a {
            background: rgba(255,0,0,0.1);
            border-radius: 8px;
            justify-content: center;
            border-left: none;
        }

        .logout a:hover {
            background: rgba(255,0,0,0.3);
            padding-left: 25px;
            border-left: none;
        }

        /* Main Content Area */
        .main-content {
            flex-grow: 1;
            padding: 20px;
            height: 100vh;
            box-sizing: border-box;
            background-color: #f1f4f9;
        }

        iframe {
            width: 100%;
            height: 100%;
            border: none;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            display: block; /* Remove extra space */
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <h2><i class="fas fa-hand-holding-heart"></i> Donor Panel</h2>
        
        <div class="nav-links">
            <!-- 
               IMPORTANT: The paths below assume these files are in the 
               SAME FOLDER as dashboard.php (food2/donor/).
               If they are not, the links will break.
            -->
            <a href="donate.php" target="contentFrame">
                <i class="fas fa-gift"></i> New Donation
            </a>
            
            <a href="my_donations.php" target="contentFrame">
                <i class="fas fa-list-ul"></i> My Donations
            </a>
            
            <a href="assigned_donations.php" target="contentFrame">
                <i class="fas fa-user-check"></i> Assigned Donations
            </a>
            
            <a href="track_donations.php" target="contentFrame">
                <i class="fas fa-truck"></i> Track Status
            </a>
            
            <a href="messages.php" target="contentFrame">
                <i class="fas fa-envelope"></i> Messages
            </a>

            <a href="welcome.php" target="contentFrame">
                <i class="fas fa-home"></i> Dashboard Home
            </a>
            <a href="feedback.php" target="contentFrame">
                <i class="fas fa-comment-dots"></i> Feedback
    </div>

        <div class="logout">
            <a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <iframe name="contentFrame" src="welcome.php"></iframe>
    </div>
</body>
</html>